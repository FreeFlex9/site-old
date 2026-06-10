<?php
require_once 'header_prestador.php';
require_once 'autonomia_exclusao.php';

$mensagemErro = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $senha = (string) ($_POST['senha_confirmacao'] ?? '');
    $confirmou = !empty($_POST['confirmo_exclusao']);
    $prestadorId = (int) $_SESSION['prestador_id'];

    if (!$confirmou) {
        $mensagemErro = 'Confirme a irreversibilidade para continuar.';
    } elseif ($senha === '') {
        $mensagemErro = 'Informe sua senha atual para confirmar a exclusao.';
    } else {
        $stmt = $pdo->prepare("SELECT senha FROM prestadores WHERE id = ?");
        $stmt->execute([$prestadorId]);
        $hash = $stmt->fetchColumn();

        if (!$hash || !password_verify($senha, $hash)) {
            $mensagemErro = 'Senha atual invalida.';
        } else {
            try {
                $pdo->beginTransaction();
                ff_excluir_conta_prestador($pdo, $prestadorId);
                $pdo->commit();

                session_unset();
                session_destroy();
                header('Location: login.php?conta_excluida=1');
                exit;
            } catch (Exception $e) {
                if ($pdo->inTransaction()) {
                    $pdo->rollBack();
                }
                $mensagemErro = 'Erro ao excluir conta: ' . $e->getMessage();
            }
        }
    }
}
?>
<h1 class="h3 mb-4 text-gray-800">Excluir Conta</h1>

<?php if ($mensagemErro !== ''): ?>
<div class="alert alert-danger"><?= htmlspecialchars($mensagemErro) ?></div>
<?php endif; ?>

<div class="card shadow mb-4 border-left-danger">
    <div class="card-header py-3">
        <h6 class="m-0 font-weight-bold text-danger">Zona de Risco</h6>
    </div>
    <div class="card-body">
        <p class="mb-3">A exclusao da conta e irreversivel. Seus dados pessoais e documentos enviados serao removidos ou anonimizados, propostas ativas serao encerradas e o acesso sera bloqueado imediatamente.</p>
        <form method="POST">
            <div class="mb-3">
                <label for="senha_confirmacao" class="form-label">Senha atual</label>
                <input type="password" class="form-control" id="senha_confirmacao" name="senha_confirmacao" required>
            </div>
            <div class="form-check mb-3">
                <input class="form-check-input" type="checkbox" value="1" id="confirmo_exclusao" name="confirmo_exclusao" required>
                <label class="form-check-label" for="confirmo_exclusao">
                    Confirmo que entendo que esta acao e irreversivel.
                </label>
            </div>
            <button type="submit" class="btn btn-danger" onclick="return confirm('Tem certeza que deseja excluir sua conta? Esta acao e irreversivel.');">
                <i class="fas fa-trash-alt"></i> Excluir minha conta
            </button>
            <a href="perfil_prestador.php" class="btn btn-outline-secondary ms-2">Voltar</a>
        </form>
    </div>
</div>
<?php require_once 'footer_prestador.php'; ?>
