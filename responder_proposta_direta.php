<?php
session_start();
require_once 'conexao.php';

// Protege a página: apenas PRESTADORES logados
if (!isset($_SESSION['prestador_id'])) {
    header("Location: login.php");
    exit;
}

$prestador_id = $_SESSION['prestador_id'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $proposta_id = intval($_POST['proposta_id'] ?? 0);
    $acao = $_POST['acao'] ?? ''; // 'aceitar' ou 'rejeitar'

    if ($proposta_id <= 0 || !in_array($acao, ['aceitar', 'rejeitar'])) {
        $_SESSION['msg_erro_proposta'] = "Ação inválida.";
        header("Location: minhas_propostas_prestador.php");
        exit;
    }

    // Verificar se a proposta pertence ao prestador e está pendente de aceite
    $stmt = $pdo->prepare("SELECT p.id, p.demanda_id, p.status, d.quantidade_confirmada, d.quantidade_necessaria
                           FROM propostas p
                           JOIN demandas d ON p.demanda_id = d.id
                           WHERE p.id = :proposta_id AND p.prestador_id = :prestador_id");
    $stmt->execute([':proposta_id' => $proposta_id, ':prestador_id' => $prestador_id]);
    $proposta = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$proposta) {
        $_SESSION['msg_erro_proposta'] = "Proposta não encontrada ou não pertence a você.";
        header("Location: minhas_propostas_prestador.php");
        exit;
    }

    if ($proposta['status'] !== 'pendente_aceite_prestador') {
        $_SESSION['msg_erro_proposta'] = "Esta proposta não está mais aguardando seu aceite (Status: " . htmlspecialchars($proposta['status']) . ").";
        header("Location: minhas_propostas_prestador.php");
        exit;
    }

    $demanda_id = $proposta['demanda_id'];

    try {
        $pdo->beginTransaction();

        if ($acao === 'aceitar') {
            // --- VALIDAÇÃO EXTRA: Verificar se a demanda já foi preenchida enquanto estava pendente ---
            // Recarrega dados da demanda DENTRO da transação para garantir consistência
            $stmt_check_dem = $pdo->prepare("SELECT quantidade_confirmada, quantidade_necessaria, status FROM demandas WHERE id = ? FOR UPDATE");
            $stmt_check_dem->execute([$demanda_id]);
            $demanda_atual = $stmt_check_dem->fetch(PDO::FETCH_ASSOC);

            if (!$demanda_atual || $demanda_atual['quantidade_confirmada'] >= $demanda_atual['quantidade_necessaria']) {
                 $_SESSION['msg_erro_proposta'] = "Não foi possível aceitar: a quantidade necessária para esta demanda já foi preenchida ou a demanda foi cancelada.";
                 $pdo->rollBack(); // Desfaz antes de redirecionar
                 header("Location: minhas_propostas_prestador.php");
                 exit;
            }
            // --- FIM VALIDAÇÃO EXTRA ---


            // Muda status da proposta para pendente de aprovação do admin
            $stmt_prop = $pdo->prepare("UPDATE propostas SET status = 'pendente_aprovacao_admin' WHERE id = ?");
            $stmt_prop->execute([$proposta_id]);

            // Muda status da demanda para pendente de aprovação do admin (se ainda não estiver)
            // Isso sinaliza ao admin que há algo para aprovar nesta demanda
            if ($demanda_atual['status'] !== 'pendente_aprovacao_admin' && $demanda_atual['status'] !== 'parcialmente_agendada' && $demanda_atual['status'] !== 'agendada') {
                 $stmt_dem = $pdo->prepare("UPDATE demandas SET status = 'pendente_aprovacao_admin' WHERE id = ?");
                 $stmt_dem->execute([$demanda_id]);
            }

            $_SESSION['msg_sucesso_proposta'] = "Solicitação de contratação aceita! Agora aguarda aprovação do administrador.";

        } elseif ($acao === 'rejeitar') {
            // Muda status da proposta para rejeitada pelo prestador
            $stmt_prop = $pdo->prepare("UPDATE propostas SET status = 'rejeitada_prestador' WHERE id = ?");
            $stmt_prop->execute([$proposta_id]);

            // Muda status da demanda para rejeitada pelo prestador SOMENTE SE esta era a ÚNICA proposta
            // ou se a demanda ainda estava esperando aceite (e não parcialmente agendada)
             $stmt_check_dem_rej = $pdo->prepare("SELECT status, quantidade_confirmada, (SELECT COUNT(*) FROM propostas WHERE demanda_id = ? AND status = 'pendente_aceite_prestador') as outras_pend_prestador FROM demandas WHERE id = ?");
             $stmt_check_dem_rej->execute([$demanda_id, $demanda_id]);
             $demanda_rej_info = $stmt_check_dem_rej->fetch(PDO::FETCH_ASSOC);

            if ($demanda_rej_info && $demanda_rej_info['status'] === 'pendente_aceite_prestador' && $demanda_rej_info['outras_pend_prestador'] == 0 && $demanda_rej_info['quantidade_confirmada'] == 0) {
                 $stmt_dem = $pdo->prepare("UPDATE demandas SET status = 'rejeitada_prestador' WHERE id = ?");
                 $stmt_dem->execute([$demanda_id]);
                 $_SESSION['msg_sucesso_proposta'] = "Solicitação de contratação rejeitada. A demanda foi marcada como rejeitada.";
            } else {
                 $_SESSION['msg_sucesso_proposta'] = "Solicitação de contratação rejeitada.";
                 // Não muda o status da demanda se já tem outros confirmados ou outras solicitações pendentes
            }
        }

        $pdo->commit();

    } catch (PDOException $e) {
        $pdo->rollBack();
        error_log("Erro ao responder proposta direta: " . $e->getMessage());
        $_SESSION['msg_erro_proposta'] = "Erro no banco de dados ao processar sua resposta. Tente novamente.";
    }

    header("Location: minhas_propostas_prestador.php");
    exit;

} else {
    // Se não for POST, redireciona
    header("Location: minhas_propostas_prestador.php");
    exit;
}
?>