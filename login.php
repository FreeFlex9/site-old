<?php
require_once 'session_bootstrap.php';
freeflex_start_session();
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Entrar - FreeFlex</title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
  <style>
    body {
      background: #f1f5fb;
      display: flex;
      align-items: center;
      justify-content: center;
      min-height: 100vh;
      margin: 0;
    }
    .card {
      max-width: 400px;
      width: 90%;
      padding: 30px;
      border-radius: 12px;
      box-shadow: 0 0 12px rgba(0,0,0,0.05);
      background-color: #fff;
    }
    .form-control {
      border-radius: 6px;
    }
    .btn-primary {
      width: 100%;
      padding: 10px;
      border-radius: 6px;
    }
    .link-area {
      text-align: center;
      margin-top: 15px;
    }
    .login-logo {
      max-width: 200px;
      height: auto;
      margin-bottom: 20px;
      display: block;
      margin-left: auto;
      margin-right: auto;
    }
  </style>
</head>
<body>
  <div class="card">
    <img src="uploads/freeflex.png" alt="FreeFlex Logo" class="login-logo">
    <h4 class="text-center mb-4">Entrar</h4>
    <?php
      if (isset($_SESSION['erro_login'])) {
          echo '<div class="alert alert-danger">' . htmlspecialchars($_SESSION['erro_login']) . '</div>';
          unset($_SESSION['erro_login']);
      }
      if (isset($_SESSION['sucesso_redefinicao'])) {
        echo '<div class="alert alert-success">' . htmlspecialchars($_SESSION['sucesso_redefinicao']) . '</div>';
        unset($_SESSION['sucesso_redefinicao']);
    }
    ?>
    <form action="processa_login.php" method="POST" autocomplete="on">
      <div class="mb-3">
        <label for="login" class="form-label">CPF, CNPJ ou e-mail</label>
        <input type="text" class="form-control" name="login" id="login" required autocomplete="username">
      </div>
      <div class="mb-3">
        <label for="senha" class="form-label">Senha</label>
        <input type="password" class="form-control" name="senha" id="senha" required autocomplete="current-password">
      </div>
      <div class="mb-3 text-end small">
        <a href="esqueci_senha.php?tipo=prestador" class="form-text me-2">Esqueci a senha (prestador)</a>
        <span class="text-muted">|</span>
        <a href="esqueci_senha.php?tipo=empresa" class="form-text ms-2">(empresa)</a>
      </div>
      <button type="submit" class="btn btn-primary">Entrar</button>
    </form>
    <div class="link-area">
      <a href="cadastro_prestador.php">Cadastrar como prestador</a><br>
      <a href="cadastro_empresa.php">Cadastrar como empresa</a><br>
      <a href="index.php">Voltar para página inicial</a>
    </div>
  </div>
</body>
</html>
