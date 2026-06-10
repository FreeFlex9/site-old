<?php
ob_start();
require_once 'header_prestador.php';
require_once 'autonomia_exclusao.php';

ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

$prestador_id = $_SESSION['prestador_id'];

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['adicionar_atividade'])) {
    $servico_id = intval($_POST['servico_id']);
    $aceita = isset($_POST['aceita_termo']) ? 1 : 0;

    if ($servico_id && $aceita) {
        $check = $pdo->prepare("SELECT 1 FROM user_servicos WHERE prestador_id = ? AND servico_id = ?");
        $check->execute([$prestador_id, $servico_id]);

        if ($check->rowCount() === 0) {
            $dados = $pdo->prepare("SELECT valor_hora, valor_repasse, precisa_cnh FROM servicos WHERE id = ?");
            $dados->execute([$servico_id]);
            $servico_base = $dados->fetch(PDO::FETCH_ASSOC);

            if ($servico_base) {
                $tem_cnh_prestador = $pdo->prepare("SELECT possui_cnh FROM prestadores WHERE id = ?");
                $tem_cnh_prestador->execute([$prestador_id]);
                $prestador_possui_cnh = $tem_cnh_prestador->fetchColumn();

                if ($servico_base['precisa_cnh'] && !$prestador_possui_cnh) {
                    $_SESSION['mensagem_erro_atividade'] = 'Voce nao pode adicionar este servico pois ele exige CNH.';
                } else {
                    $stmt = $pdo->prepare("INSERT INTO user_servicos (prestador_id, servico_id, valor_hora, valor_repasse) VALUES (?, ?, ?, ?)");
                    $stmt->execute([$prestador_id, $servico_id, $servico_base['valor_hora'], $servico_base['valor_repasse']]);
                    $_SESSION['mensagem_sucesso_atividade'] = 'Atividade adicionada com sucesso!';
                }
            } else {
                $_SESSION['mensagem_erro_atividade'] = 'Servico selecionado invalido.';
            }
        } else {
            $_SESSION['mensagem_erro_atividade'] = 'Voce ja adicionou esta atividade.';
        }
    } else {
        $_SESSION['mensagem_erro_atividade'] = 'Selecione um servico e aceite os termos.';
    }

    header('Location: minhas_atividades.php');
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['remover_atividade'])) {
    $servico_id_remover = intval($_POST['servico_id_remover']);
    if ($servico_id_remover > 0) {
        if (!ff_prestador_pode_remover_atividade($pdo, $prestador_id, $servico_id_remover)) {
            $_SESSION['mensagem_erro_atividade'] = 'Nao e possivel remover a atividade porque ela possui vinculo com demandas ativas.';
        } else {
            $stmt = $pdo->prepare("DELETE FROM user_servicos WHERE prestador_id = ? AND servico_id = ?");
            if ($stmt->execute([$prestador_id, $servico_id_remover])) {
                $_SESSION['mensagem_sucesso_atividade'] = 'Atividade removida com sucesso!';
            } else {
                $_SESSION['mensagem_erro_atividade'] = 'Erro ao remover atividade.';
            }
        }
        header('Location: minhas_atividades.php');
        exit;
    }
}

$stmt_escolhidas = $pdo->prepare(
    "SELECT s.id, s.nome, us.valor_hora, us.valor_repasse, s.precisa_cnh
     FROM user_servicos us
     JOIN servicos s ON s.id = us.servico_id
     WHERE us.prestador_id = ?
     ORDER BY s.nome ASC"
);
$stmt_escolhidas->execute([$prestador_id]);
$atividades_escolhidas = $stmt_escolhidas->fetchAll(PDO::FETCH_ASSOC);
$ids_escolhidos = array_column($atividades_escolhidas, 'id');

$query_disponiveis = "SELECT id, nome, valor_hora, valor_repasse, precisa_cnh FROM servicos";
if (!empty($ids_escolhidos)) {
    $placeholders = implode(',', array_fill(0, count($ids_escolhidos), '?'));
    $query_disponiveis .= " WHERE id NOT IN ($placeholders)";
}
$query_disponiveis .= " ORDER BY nome ASC";

$stmt_disponiveis = $pdo->prepare($query_disponiveis);
if (!empty($ids_escolhidos)) {
    $stmt_disponiveis->execute($ids_escolhidos);
} else {
    $stmt_disponiveis->execute();
}
$servicos_disponiveis = $stmt_disponiveis->fetchAll(PDO::FETCH_ASSOC);
?>

<h1 class="h3 mb-4 text-gray-800">Minhas Atividades</h1>

<?php if (isset($_SESSION['mensagem_sucesso_atividade'])): ?>
<div class="alert alert-success alert-dismissible fade show" role="alert">
    <?= htmlspecialchars($_SESSION['mensagem_sucesso_atividade']) ?>
    <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
</div>
<?php unset($_SESSION['mensagem_sucesso_atividade']); endif; ?>

<?php if (isset($_SESSION['mensagem_erro_atividade'])): ?>
<div class="alert alert-danger alert-dismissible fade show" role="alert">
    <?= htmlspecialchars($_SESSION['mensagem_erro_atividade']) ?>
    <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
</div>
<?php unset($_SESSION['mensagem_erro_atividade']); endif; ?>

<div class="row">
    <div class="col-lg-7">
        <div class="card shadow mb-4">
            <div class="card-header py-3">
                <h6 class="m-0 font-weight-bold text-primary"><i class="fas fa-clipboard-check"></i> Atividades Selecionadas</h6>
            </div>
            <div class="card-body">
                <?php if (count($atividades_escolhidas) === 0): ?>
                    <div class="alert alert-info">Voce ainda nao adicionou nenhuma atividade. Selecione uma atividade na secao ao lado.</div>
                <?php else: ?>
                    <div class="table-responsive">
                        <table class="table table-bordered table-hover" width="100%" cellspacing="0">
                            <thead class="table-light">
                                <tr>
                                    <th>Servico</th>
                                    <th>Seu Valor por Hora</th>
                                    <th>Acoes</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($atividades_escolhidas as $a): ?>
                                    <tr>
                                        <td>
                                            <?= htmlspecialchars($a['nome']) ?>
                                            <?php if ($a['precisa_cnh']): ?>
                                                <span class="badge bg-info text-dark ms-1"><i class="fas fa-id-card"></i> CNH</span>
                                            <?php endif; ?>
                                        </td>
                                        <td class="text-nowrap">R$ <?= number_format($a['valor_repasse'], 2, ',', '.') ?></td>
                                        <td>
                                            <form method="POST" onsubmit="return confirm('Tem certeza que deseja remover esta atividade?');" class="d-inline">
                                                <input type="hidden" name="servico_id_remover" value="<?= $a['id'] ?>">
                                                <button type="submit" name="remover_atividade" class="btn btn-sm btn-danger" title="Remover Atividade">
                                                    <i class="fas fa-trash-alt"></i>
                                                </button>
                                            </form>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <div class="col-lg-5">
         <div class="card shadow mb-4">
            <div class="card-header py-3">
                <h6 class="m-0 font-weight-bold text-success"><i class="fas fa-plus-circle"></i> Adicionar Nova Atividade</h6>
            </div>
            <div class="card-body">
                 <?php if (count($servicos_disponiveis) === 0): ?>
                     <div class="alert alert-secondary">Todas as atividades disponiveis ja foram adicionadas.</div>
                 <?php else: ?>
                    <form method="POST">
                        <div class="mb-3">
                            <label class="form-label">Servico Disponivel</label>
                            <select name="servico_id" class="form-select" required>
                                <option value="">Selecione...</option>
                                <?php foreach ($servicos_disponiveis as $s): ?>
                                    <option value="<?= $s['id'] ?>">
                                        <?= htmlspecialchars($s['nome']) ?>
                                        (Seu Valor: R$ <?= number_format($s['valor_repasse'], 2, ',', '.') ?>/h)
                                        <?= $s['precisa_cnh'] ? ' - Requer CNH' : '' ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                            <small class="form-text text-muted">O valor entre parenteses e o que voce recebera por hora.</small>
                            <small class="form-text text-danger d-block">
                                <?php
                                $tem_cnh_prestador_form = $pdo->prepare("SELECT possui_cnh FROM prestadores WHERE id = ?");
                                $tem_cnh_prestador_form->execute([$prestador_id]);
                                if (!$tem_cnh_prestador_form->fetchColumn()) {
                                    echo 'Atencao: servicos que requerem CNH nao poderao ser adicionados ate que voce atualize seu perfil.';
                                }
                                ?>
                            </small>
                        </div>
                        <div class="form-check mb-3">
                            <input class="form-check-input" type="checkbox" id="aceita_termo" name="aceita_termo" required>
                            <label class="form-check-label" for="aceita_termo">
                                Concordo com os valores de repasse definidos pela plataforma para este servico.
                            </label>
                        </div>
                        <button type="submit" name="adicionar_atividade" class="btn btn-success w-100">
                            <i class="fas fa-plus"></i> Adicionar Atividade
                        </button>
                    </form>
                 <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<?php
include 'footer_prestador.php';
ob_end_flush();
?>
