<?php
session_start();
require_once 'conexao.php';

if (!isset($_SESSION['empresa_id'])) {
    header("Location: login.php");
    exit;
}

$empresa_id = $_SESSION['empresa_id'];
$demanda_id = isset($_GET['id']) ? intval($_GET['id']) : 0;

if ($demanda_id <= 0) {
    $_SESSION['msg_contratacao'] = "ID de demanda inválido.";
    $_SESSION['msg_contratacao_tipo'] = "danger";
    header("Location: minhas_demandas_empresa.php");
    exit;
}

try {
    $pdo->beginTransaction();

    // Verifica se a demanda pertence à empresa e se pode ser cancelada
    $stmt_check = $pdo->prepare("SELECT id, status FROM demandas WHERE id = ? AND empresa_id = ? FOR UPDATE");
    $stmt_check->execute([$demanda_id, $empresa_id]);
    $demanda = $stmt_check->fetch();

    if (!$demanda) {
        throw new Exception("Demanda não encontrada ou você não tem permissão para cancelá-la.");
    }

    // Regra: Não pode cancelar se já estiver 'concluida'
    if (in_array($demanda['status'], ['concluida'])) {
        throw new Exception("Não é possível cancelar uma demanda que já foi concluída.");
    }
    
    // Se a demanda já foi cancelada, não faz nada
    if ($demanda['status'] === 'cancelada') {
         throw new Exception("Esta demanda já está cancelada.");
    }

    // 1. Deleta quaisquer agendamentos já confirmados para esta demanda
    $stmt_delete_agendamentos = $pdo->prepare("DELETE FROM agendamentos WHERE demanda_id = ?");
    $stmt_delete_agendamentos->execute([$demanda_id]);

    // 2. Atualiza o status da demanda para 'cancelada' e zera a quantidade confirmada
    $stmt_update_demanda = $pdo->prepare("UPDATE demandas SET status = 'cancelada', quantidade_confirmada = 0 WHERE id = ?");
    $stmt_update_demanda->execute([$demanda_id]);

    // 3. Rejeita/Cancela todas as propostas associadas que não estejam finalizadas (rejeitadas)
    $stmt_update_propostas = $pdo->prepare("UPDATE propostas SET status = 'rejeitada' WHERE demanda_id = ? AND status NOT IN ('rejeitada', 'rejeitada_admin', 'rejeitada_prestador')");
    $stmt_update_propostas->execute([$demanda_id]);
    
    $pdo->commit();

    $_SESSION['msg_contratacao'] = "Demanda #$demanda_id, propostas e agendamentos associados foram cancelados com sucesso.";
    $_SESSION['msg_contratacao_tipo'] = "success";

} catch (Exception $e) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    $_SESSION['msg_contratacao'] = "Erro ao cancelar demanda: " . $e->getMessage();
    $_SESSION['msg_contratacao_tipo'] = "danger";
}

header("Location: minhas_demandas_empresa.php");
exit;
?>