<?php
ob_start(); // Inicia o buffer de saída para evitar erros de "headers already sent"
require_once 'header_prestador.php'; // Inclui o cabeçalho padrão
// A conexão e verificação de sessão já estão no header

$prestador_id = $_SESSION['prestador_id'];
$demanda_id = isset($_GET['demanda_id']) ? intval($_GET['demanda_id']) : 0;

// Função auxiliar para exibir erro e sair
function exibirErroEnvio($mensagem) {
    echo "<div class='container-fluid'><div class='alert alert-danger'>$mensagem <a href='buscar_servicos_prestador.php' class='alert-link'>Voltar para busca</a>.</div></div>";
    include 'footer_prestador.php'; // Inclui o rodapé
    exit;
}

// Busca dados da demanda E do serviço associado
$stmt_demanda = $pdo->prepare("SELECT d.*, s.nome as nome_servico, s.precisa_cnh, e.nome_fantasia, s.valor_hora
                       FROM demandas d
                       JOIN servicos s ON s.id = d.servico_id
                       JOIN empresas e ON e.id = d.empresa_id
                       WHERE d.id = ? AND d.status IN ('aberta', 'parcialmente_agendada')");
$stmt_demanda->execute([$demanda_id]);
$demanda = $stmt_demanda->fetch(PDO::FETCH_ASSOC);

if (!$demanda) {
    exibirErroEnvio("Demanda inválida ou indisponível.");
}

// **NOVO: Verifica se a demanda já ocorreu**
if (strtotime($demanda['data'] . ' ' . $demanda['hora_inicio']) < time()) {
    exibirErroEnvio("Esta demanda já ocorreu e não aceita mais propostas.");
}


// Verifica se o prestador já enviou proposta para esta demanda
$stmt_proposta_existente = $pdo->prepare("SELECT id FROM propostas WHERE demanda_id = ? AND prestador_id = ?");
$stmt_proposta_existente->execute([$demanda_id, $prestador_id]);
if ($stmt_proposta_existente->fetch()) {
    exibirErroEnvio("Você já enviou uma proposta para esta demanda. <a href='minhas_propostas_prestador.php' class='alert-link'>Ver minhas propostas</a>.");
}

// --- VALIDAÇÕES ADICIONADAS ---
// 1. Verifica se o prestador tem o serviço cadastrado em suas atividades
$stmt_servico_prestador = $pdo->prepare("SELECT 1 FROM user_servicos WHERE prestador_id = ? AND servico_id = ?");
$stmt_servico_prestador->execute([$prestador_id, $demanda['servico_id']]);
if ($stmt_servico_prestador->rowCount() === 0) {
    exibirErroEnvio("Você não pode enviar proposta para esta demanda pois não possui a atividade '" . htmlspecialchars($demanda['nome_servico']) . "' cadastrada em seu perfil. <a href='minhas_atividades.php' class='alert-link'>Gerenciar atividades</a>.");
}

// 2. Verifica CNH se o serviço exigir
$stmt_cnh_prestador = $pdo->prepare("SELECT possui_cnh, numero_cnh FROM prestadores WHERE id = ?");
$stmt_cnh_prestador->execute([$prestador_id]);
$dados_cnh_prestador = $stmt_cnh_prestador->fetch(PDO::FETCH_ASSOC);

if ($demanda['precisa_cnh'] && !$dados_cnh_prestador['possui_cnh']) {
    exibirErroEnvio("Este serviço exige CNH e você não informou possuir uma em seu <a href='perfil_prestador.php' class='alert-link'>perfil</a>.");
}
// --- FIM VALIDAÇÕES --

// --- CALCULAR VALOR DO PRESTADOR ANTES DE TUDO ---
// Buscar valor de repasse para o prestador
$stmt_repasse = $pdo->prepare("SELECT valor_repasse FROM user_servicos WHERE prestador_id = ? AND servico_id = ?");
$stmt_repasse->execute([$prestador_id, $demanda['servico_id']]);
$valor_repasse_hora = $stmt_repasse->fetchColumn();

// Função para calcular o valor total que o prestador receberá
function calcularValorRecebimentoPrestador($valor_hora_repasse, $hora_inicio, $hora_fim) {
    if (!$valor_hora_repasse || !$hora_inicio || !$hora_fim) return 0;
    try {
        $inicio = new DateTime($hora_inicio);
        $fim = new DateTime($hora_fim);
        $diff = $fim->diff($inicio);
        $horas = $diff->h + ($diff->days * 24);
        if ($diff->i > 0) { // Adiciona fração de hora para minutos
            $horas += $diff->i / 60.0;
        }
        return floatval($valor_hora_repasse) * $horas;
    } catch (Exception $e) {
        return 0;
    }
}
$valor_a_receber_prestador = calcularValorRecebimentoPrestador($valor_repasse_hora, $demanda['hora_inicio'], $demanda['hora_fim']);
// --- FIM DO CÁLCULO --

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $mensagem = trim($_POST['mensagem']);
    
    // --- REPETIR VALIDAÇÕES AQUI por segurança ---
    $stmt_servico_prestador_post = $pdo->prepare("SELECT 1 FROM user_servicos WHERE prestador_id = ? AND servico_id = ?");
    $stmt_servico_prestador_post->execute([$prestador_id, $demanda['servico_id']]);
    if ($stmt_servico_prestador_post->rowCount() === 0) {
         $_SESSION['erro_proposta_submit'] = "Erro: Você não tem a atividade necessária para esta proposta.";
         header("Location: buscar_servicos_prestador.php");
         exit;
    }

    $stmt_cnh_prestador_post = $pdo->prepare("SELECT possui_cnh FROM prestadores WHERE id = ?");
    $stmt_cnh_prestador_post->execute([$prestador_id]);
    $prestador_possui_cnh_post = $stmt_cnh_prestador_post->fetchColumn();

    if ($demanda['precisa_cnh'] && !$prestador_possui_cnh_post) {
        $_SESSION['erro_proposta_submit'] = "Erro: Serviço exige CNH e você não possui.";
        header("Location: buscar_servicos_prestador.php");
        exit;
    }
    // --- FIM REPETIÇÃO VALIDAÇÕES ---

    if ($mensagem) {
        try {
            $stmt = $pdo->prepare("INSERT INTO propostas (demanda_id, prestador_id, mensagem, valor_total, status, enviado_em)
                                   VALUES (?, ?, ?, ?, 'pendente', NOW())");
            // Salva o valor que o prestador vai receber
            $stmt->execute([$demanda_id, $prestador_id, $mensagem, $valor_a_receber_prestador]);

            $_SESSION['mensagem_sucesso'] = "Proposta enviada com sucesso!";
            header("Location: minhas_propostas_prestador.php");
            exit;
        } catch (PDOException $e) {
             error_log("Erro ao enviar proposta: " . $e->getMessage());
             $_SESSION['erro_proposta_submit'] = "Ocorreu um erro no banco de dados ao enviar a proposta.";
             header("Location: buscar_servicos_prestador.php");
            exit;
        }
    } else {
         $erro_msg_local = "A mensagem para a empresa é obrigatória.";
    }
}

?>

<!-- Page Heading -->
<h1 class="h3 mb-4 text-gray-800">Enviar Proposta</h1>

<?php if (isset($erro_msg_local)): ?>
    <div class="alert alert-danger"><?= htmlspecialchars($erro_msg_local) ?></div>
<?php endif; ?>


<div class="row">
    <div class="col-lg-8">
        <div class="card shadow mb-4">
            <div class="card-header py-3">
                <h6 class="m-0 font-weight-bold text-primary">
                    Detalhes da Demanda
                    <?php if ($demanda['precisa_cnh']): ?>
                         <span class="badge bg-info text-dark ms-2 float-end" title="Este serviço requer CNH"><i class="fas fa-id-card"></i> Requer CNH</span>
                     <?php endif; ?>
                 </h6>
            </div>
            <div class="card-body">
                <h5 class="card-title"><?= htmlspecialchars($demanda['nome_servico']) ?> - <?= htmlspecialchars($demanda['nome_fantasia']) ?></h5>
                <p class="mb-2">
                    <strong><i class="fas fa-calendar-alt"></i> Data:</strong> <?= date('d/m/Y', strtotime($demanda['data'])) ?><br>
                    <strong><i class="fas fa-clock"></i> Horário:</strong> <?= substr($demanda['hora_inicio'], 0, 5) ?> - <?= substr($demanda['hora_fim'], 0, 5) ?><br>
                    <strong><i class="fas fa-map-marker-alt"></i> Local:</strong> <?= htmlspecialchars($demanda['local']) ?><br>
                    <strong><i class="fas fa-users"></i> Vagas:</strong> <?= $demanda['quantidade_confirmada'] ?>/<?= $demanda['quantidade_necessaria'] ?> (Confirmadas/Necessárias) <br>
                    <strong class="text-success"><i class="fas fa-hand-holding-usd"></i> Seu Recebimento:</strong> R$ <?= number_format($valor_a_receber_prestador, 2, ',', '.') ?>
                </p>
                <p class="mb-0"><strong><i class="fas fa-info-circle"></i> Descrição:</strong></p>
                <div class="bg-light p-2 border rounded mb-3" style="max-height: 150px; overflow-y: auto;">
                    <?= nl2br(htmlspecialchars($demanda['descricao'])) ?>
                </div>

            </div>
        </div>
    </div>

    <div class="col-lg-4">
        <div class="card shadow mb-4">
            <div class="card-header py-3">
                 <h6 class="m-0 font-weight-bold text-success">Sua Proposta</h6>
            </div>
             <div class="card-body">
                <form method="POST">
                    <div class="mb-3">
                      <label class="form-label">Mensagem para a empresa <span class="text-danger">*</span></label>
                      <textarea name="mensagem" class="form-control" rows="6" placeholder="Apresente-se brevemente, confirme sua disponibilidade e interesse..." required></textarea>
                      <small class="form-text text-muted">Esta mensagem será vista pela empresa junto com seu perfil.</small>
                    </div>
                    <div class="mb-3">
                      <label class="form-label">Valor a Receber (Confirmar)</label>
                      <input type="text" class="form-control bg-light" value="R$ <?= number_format($valor_a_receber_prestador, 2, ',', '.') ?>" readonly disabled>
                       <small class="form-text text-muted">Este é o valor que você receberá pelo serviço.</small>
                    </div>
                    <button type="submit" class="btn btn-success w-100"><i class="fas fa-paper-plane"></i> Enviar Proposta Agora</button>
                    <a href="buscar_servicos_prestador.php" class="btn btn-secondary w-100 mt-2">Cancelar</a>
                </form>
            </div>
        </div>
    </div>
</div>


<?php 
include 'footer_prestador.php'; // Inclui o rodapé padrão 
ob_end_flush(); // Envia o buffer de saída
?>