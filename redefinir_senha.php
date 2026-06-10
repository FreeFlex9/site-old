<!DOCTYPE html>
<html lang="pt-BR">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Redefinir Senha</title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
   <style>
    body { background: #f1f5fb; display: flex; align-items: center; justify-content: center; height: 100vh; }
    .card { max-width: 450px; width: 90%; padding: 30px; border-radius: 12px; box-shadow: 0 0 12px rgba(0,0,0,0.05); }
  </style>
</head>
<body>
  <div class="card">
    <img src="uploads/freeflex.png" alt="FreeFlex Logo" style="max-width:150px; margin: 0 auto 20px auto; display:block;">
    <h4 class="text-center mb-4">Redefinir Senha</h4>
    <?php
      session_start();
      require_once 'conexao.php';

      $token = trim($_GET['token'] ?? '');
      $tipo_usuario = trim($_GET['tipo'] ?? '');
      $mostrar_formulario = false;
      $mensagem_erro_token = '';

      if (empty($token) || empty($tipo_usuario) || !in_array($tipo_usuario, ['prestador', 'empresa'])) {
          $mensagem_erro_token = "Token de redefinição inválido ou ausente.";
      } else {
          $tabela = ($tipo_usuario === 'prestador') ? 'prestadores' : 'empresas';
          $stmt = $pdo->prepare("SELECT id FROM $tabela WHERE reset_token = ? AND reset_token_expires_at > NOW()");
          $stmt->execute([$token]);
          $usuario = $stmt->fetch(PDO::FETCH_ASSOC);

          if ($usuario) {
              $mostrar_formulario = true;
          } else {
              $mensagem_erro_token = "Token inválido, expirado ou já utilizado. Solicite um novo link de redefinição.";
          }
      }

      if (isset($_SESSION['mensagem_redefinicao'])) {
          $alert_type_redef = ($_SESSION['status_redefinicao'] ?? 'info') === 'sucesso' ? 'success' : 'danger';
          echo '<div class="alert alert-' . $alert_type_redef . '">' . htmlspecialchars($_SESSION['mensagem_redefinicao']) . '</div>';
          unset($_SESSION['mensagem_redefinicao']);
          unset($_SESSION['status_redefinicao']);
      }
      
      if (!$mostrar_formulario && !empty($mensagem_erro_token)) {
          echo '<div class="alert alert-danger">' . htmlspecialchars($mensagem_erro_token) . '</div>';
      }
    ?>

    <?php if ($mostrar_formulario): ?>
    <form action="processa_redefinir_senha.php" method="POST">
      <input type="hidden" name="token" value="<?= htmlspecialchars($token) ?>">
      <input type="hidden" name="tipo_usuario" value="<?= htmlspecialchars($tipo_usuario) ?>">
      <div class="mb-3">
        <label for="nova_senha" class="form-label">Nova Senha</label>
        <input type="password" class="form-control" name="nova_senha" id="nova_senha" required minlength="6">
        <small class="form-text text-muted">Mínimo de 6 caracteres.</small>
      </div>
      <div class="mb-3">
        <label for="confirmar_nova_senha" class="form-label">Confirmar Nova Senha</label>
        <input type="password" class="form-control" name="confirmar_nova_senha" id="confirmar_nova_senha" required>
      </div>
      <button type="submit" class="btn btn-primary w-100">Redefinir Senha</button>
    </form>
    <?php endif; ?>

    <div class="text-center mt-3">
      <?php if ($tipo_usuario === 'prestador' || $tipo_usuario === 'empresa'): ?>
        <a href="login.php">Voltar para o login</a>
      <?php else: ?>
         <a href="index.php">Página Inicial</a>
      <?php endif; ?>
    </div>
  </div>
</body>
</html>