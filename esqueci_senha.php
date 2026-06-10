<!DOCTYPE html>
<html lang="pt-BR">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Recuperar Senha</title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
  <style>
    body { background: #f1f5fb; display: flex; align-items: center; justify-content: center; height: 100vh; }
    .card { max-width: 450px; width: 90%; padding: 30px; border-radius: 12px; box-shadow: 0 0 12px rgba(0,0,0,0.05); }
  </style>
</head>
<body>
  <div class="card">
    <img src="uploads/freeflex.png" alt="FreeFlex Logo" style="max-width:150px; margin: 0 auto 20px auto; display:block;">
    <h4 class="text-center mb-4">Recuperar Senha</h4>
    <?php
      session_start();
      $tipo_usuario = isset($_GET['tipo']) && in_array($_GET['tipo'], ['prestador', 'empresa']) ? $_GET['tipo'] : 'prestador';

      if (isset($_SESSION['mensagem_recuperacao'])) {
          $alert_type = ($_SESSION['status_recuperacao'] ?? 'info') === 'sucesso' ? 'success' : 'danger';
          echo '<div class="alert alert-' . $alert_type . '">' . htmlspecialchars($_SESSION['mensagem_recuperacao']) . '</div>';
          unset($_SESSION['mensagem_recuperacao']);
          unset($_SESSION['status_recuperacao']);
      }
    ?>
    <form action="processa_esqueci_senha.php" method="POST">
      <input type="hidden" name="tipo_usuario" value="<?= htmlspecialchars($tipo_usuario) ?>">
      <div class="mb-3">
        <label for="email" class="form-label">Seu E-mail de Cadastro</label>
        <input type="email" class="form-control" name="email" id="email" required placeholder="Digite o e-mail cadastrado">
      </div>
      <button type="submit" class="btn btn-primary w-100">Enviar Link de Recuperação</button>
    </form>
    <div class="text-center mt-3">
      <a href="login.php">Voltar para o login</a>
    </div>
  </div>
</body>
</html>