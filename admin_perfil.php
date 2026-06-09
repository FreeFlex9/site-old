<?php
ob_start(); // Inicia o buffer de saída
require_once 'header_admin.php';
// Conexão e session já estão no header

$admin_id = $_SESSION['admin_id'];
$mensagem_sucesso = '';
$mensagem_erro = '';

// Busca dados atuais do admin
$stmt_admin_atual = $pdo->prepare("SELECT email FROM admins WHERE id = ?");
$stmt_admin_atual->execute([$admin_id]);
$admin_atual = $stmt_admin_atual->fetch(PDO::FETCH_ASSOC);

if (!$admin_atual) {
    // Situação inesperada, admin não encontrado
    $_SESSION['msg_erro'] = "Erro: Administrador não encontrado.";
    header('Location: admin_demandas.php'); // Ou login_admin.php
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $novo_email = trim($_POST['novo_email'] ?? '');
    $senha_atual = $_POST['senha_atual'] ?? '';
    $nova_senha = $_POST['nova_senha'] ?? '';
    $confirmar_nova_senha = $_POST['confirmar_nova_senha'] ?? '';

    $updates = [];
    $params = [];
    $sql_update = ""; // Para logging

    // Validar e preparar atualização de e-mail
    if (!empty($novo_email) && $novo_email !== $admin_atual['email']) {
        if (!filter_var($novo_email, FILTER_VALIDATE_EMAIL)) {
            $mensagem_erro .= "Formato de novo e-mail inválido.<br>";
        } else {
            // Verificar se o novo e-mail já existe para outro admin
            $stmt_check_email = $pdo->prepare("SELECT id FROM admins WHERE email = ? AND id != ?");
            $stmt_check_email->execute([$novo_email, $admin_id]);
            if ($stmt_check_email->fetch()) {
                $mensagem_erro .= "O novo e-mail informado já está em uso por outra conta.<br>";
            } else {
                $updates[] = "email = ?";
                $params[] = $novo_email;
            }
        }
    }

    // Validar e preparar atualização de senha
    if (!empty($nova_senha)) {
        if (empty($senha_atual)) {
            $mensagem_erro .= "Para alterar a senha, você deve fornecer sua senha atual.<br>";
        } else {
            // Verificar senha atual
            $stmt_check_senha = $pdo->prepare("SELECT senha FROM admins WHERE id = ?");
            $stmt_check_senha->execute([$admin_id]);
            $hash_senha_atual_db = $stmt_check_senha->fetchColumn();

            if (!password_verify($senha_atual, $hash_senha_atual_db)) {
                $mensagem_erro .= "Senha atual incorreta.<br>";
            } elseif ($nova_senha !== $confirmar_nova_senha) {
                $mensagem_erro .= "A nova senha e a confirmação não coincidem.<br>";
            } elseif (strlen($nova_senha) < 6) { // Exemplo de validação de força
                $mensagem_erro .= "A nova senha deve ter pelo menos 6 caracteres.<br>";
            } else {
                $updates[] = "senha = ?";
                $params[] = password_hash($nova_senha, PASSWORD_DEFAULT);
            }
        }
    }

    if (empty($mensagem_erro) && !empty($updates)) {
        $params_for_execute = $params; // Cria cópia para adicionar o ID para execução
        $params_for_execute[] = $admin_id; // Adiciona o ID do admin ao final para a cláusula WHERE
        
        $sql_update = "UPDATE admins SET " . implode(', ', $updates) . " WHERE id = ?";
        
        try {
            $stmt_update = $pdo->prepare($sql_update);
            $stmt_update->execute($params_for_execute);
            $mensagem_sucesso = "Perfil atualizado com sucesso!";
            // Recarregar dados do admin após a atualização
            $stmt_admin_atual->execute([$admin_id]);
            $admin_atual = $stmt_admin_atual->fetch(PDO::FETCH_ASSOC);
        } catch (PDOException $e) {
            // Mensagem mais detalhada para o usuário e log completo
            $mensagem_erro = "Erro ao atualizar o perfil no banco de dados. Detalhes técnicos: " . htmlspecialchars($e->getMessage());
            // Log mais detalhado para o administrador do sistema
            error_log("Erro DB ao atualizar perfil admin (ID: $admin_id): Query: [$sql_update] Params: [" . implode(',', $params_for_execute) . "] Exception: " . $e->getMessage() . " Trace: " . $e->getTraceAsString());
        }
    } elseif (empty($updates) && empty($mensagem_erro)) {
        // Se não houve tentativa de update e não há erro de validação, informa que nada mudou.
        // Se houve erro de validação, a $mensagem_erro já estará preenchida.
        if (!isset($_POST['novo_email']) && !isset($_POST['nova_senha'])) {
             // Evita mostrar "nenhuma alteração" se o form foi submetido vazio na primeira vez
        } else if (empty($novo_email) && empty($nova_senha)) {
             $mensagem_erro = "Nenhuma alteração foi solicitada.";
        }
    }
}

?>

<h3 class="mb-4">Editar Perfil do Administrador</h3>

<?php if (!empty($mensagem_sucesso)): ?>
  <div class="alert alert-success alert-dismissible fade show" role="alert">
    <?= htmlspecialchars($mensagem_sucesso) ?>
    <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
  </div>
<?php endif; ?>
<?php if (!empty($mensagem_erro)): ?>
  <div class="alert alert-danger alert-dismissible fade show" role="alert">
    <?= nl2br($mensagem_erro) // nl2br para manter quebras de linha da mensagem de erro ?>
    <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
  </div>
<?php endif; ?>

<div class="card shadow mb-4">
    <div class="card-header py-3">
        <h6 class="m-0 font-weight-bold text-primary">Informações de Login</h6>
    </div>
    <div class="card-body">
        <form method="POST" action="admin_perfil.php">
            <div class="mb-3">
                <label for="email_atual" class="form-label">E-mail Atual</label>
                <input type="email" class="form-control bg-light" id="email_atual" value="<?= htmlspecialchars($admin_atual['email']) ?>" readonly disabled>
            </div>

            <div class="mb-3">
                <label for="novo_email" class="form-label">Novo E-mail (Opcional)</label>
                <input type="email" class="form-control" id="novo_email" name="novo_email" placeholder="Deixe em branco para não alterar">
            </div>
            
            <hr class="my-4">
            <h6 class="text-secondary mb-3">Alterar Senha (Opcional)</h6>

            <div class="mb-3">
                <label for="senha_atual" class="form-label">Senha Atual</label>
                <input type="password" class="form-control" id="senha_atual" name="senha_atual" placeholder="Senha atual (obrigatória para mudar senha)">
                <small class="form-text text-muted">Preencha apenas se desejar alterar a senha.</small>
            </div>

            <div class="row">
                <div class="col-md-6 mb-3">
                    <label for="nova_senha" class="form-label">Nova Senha</label>
                    <input type="password" class="form-control" id="nova_senha" name="nova_senha">
                </div>
                <div class="col-md-6 mb-3">
                    <label for="confirmar_nova_senha" class="form-label">Confirmar Nova Senha</label>
                    <input type="password" class="form-control" id="confirmar_nova_senha" name="confirmar_nova_senha">
                </div>
            </div>
            
            <button type="submit" class="btn btn-primary"><i class="fas fa-save"></i> Salvar Alterações</button>
            <a href="admin_demandas.php" class="btn btn-secondary ms-2">Cancelar</a>
        </form>
    </div>
</div>

<?php 
require_once 'footer_admin.php'; 
ob_end_flush(); // Envia o buffer de saída
?>