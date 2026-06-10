<?php
session_start();
require_once 'conexao.php';

// Se já está logado, redireciona
if (isset($_SESSION['usuario_id'])) {
    $tipo = $_SESSION['tipo'] ?? '';
    if ($tipo === 'empresa') {
        header('Location: painel_empresa.php');
    } elseif ($tipo === 'prestador') {
        header('Location: painel_prestador.php');
    } elseif ($tipo === 'admin') {
        header('Location: admin_demandas.php');
    }
    exit;
}

$erro = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = trim($_POST['email'] ?? '');
    $senha = $_POST['senha'] ?? '';

    if (empty($email) || empty($senha)) {
        $erro = 'Preencha e-mail e senha.';
    } else {
        // Tenta login em empresas
        $stmt = $pdo->prepare("SELECT id, nome, senha, 'empresa' AS tipo FROM empresas WHERE email = ?
                               UNION
                               SELECT id, nome, senha, 'prestador' AS tipo FROM prestadores WHERE email = ?
                               UNION
                               SELECT id, nome, senha, 'admin' AS tipo FROM admins WHERE email = ?
                               LIMIT 1");
        $stmt->execute([$email, $email, $email]);
        $usuario = $stmt->fetch();

        if ($usuario && password_verify($senha, $usuario['senha'])) {
            $_SESSION['usuario_id']   = $usuario['id'];
            $_SESSION['usuario_nome'] = $usuario['nome'];
            $_SESSION['tipo']         = $usuario['tipo'];

            if ($usuario['tipo'] === 'empresa') {
                header('Location: painel_empresa.php');
            } elseif ($usuario['tipo'] === 'prestador') {
                header('Location: painel_prestador.php');
            } else {
                header('Location: admin_demandas.php');
            }
            exit;
        } else {
            $erro = 'E-mail ou senha incorretos.';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Login – FreeFlex</title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
  <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css" rel="stylesheet">
  <style>
    :root {
      --cor-primaria: #2a7a8a;
      --cor-secundaria: #1a5a6a;
      --cor-texto-claro: #ffffff;
    }
    body {
      background: linear-gradient(135deg, var(--cor-primaria), var(--cor-secundaria));
      min-height: 100vh;
      display: flex;
      align-items: center;
      justify-content: center;
      font-family: 'Segoe UI', sans-serif;
    }
    .card-login {
      background: #fff;
      border-radius: 16px;
      box-shadow: 0 10px 40px rgba(0,0,0,0.2);
      padding: 2.5rem;
      width: 100%;
      max-width: 420px;
    }
    .logo {
      text-align: center;
      margin-bottom: 1.5rem;
    }
    .logo img {
      height: 60px;
      object-fit: contain;
    }
    .logo h2 {
      color: var(--cor-primaria);
      font-weight: 700;
      margin-top: 0.5rem;
    }
    .btn-entrar {
      background-color: var(--cor-primaria);
      color: #fff;
      border: none;
      width: 100%;
      padding: 0.75rem;
      border-radius: 8px;
      font-size: 1rem;
      font-weight: 600;
      transition: background 0.2s;
    }
    .btn-entrar:hover {
      background-color: var(--cor-secundaria);
      color: #fff;
    }
    .link-cadastro {
      text-align: center;
      margin-top: 1.2rem;
      font-size: 0.9rem;
    }
    .link-cadastro a {
      color: var(--cor-primaria);
      text-decoration: none;
      font-weight: 600;
    }
    .link-cadastro a:hover { text-decoration: underline; }
    .form-control:focus {
      border-color: var(--cor-primaria);
      box-shadow: 0 0 0 0.2rem rgba(42,122,138,0.25);
    }
    .divider { text-align:center; color:#aaa; margin: 1rem 0; font-size:0.85rem; }
  </style>
</head>
<body>
  <div class="card-login">
    <div class="logo">
      <img src="freeflex_logo.png" alt="FreeFlex" onerror="this.style.display='none'">
      <h2>FreeFlex</h2>
      <p class="text-muted" style="font-size:0.9rem;">Acesse sua conta</p>
    </div>

    <?php if ($erro): ?>
      <div class="alert alert-danger py-2 text-center" style="font-size:0.9rem;">
        <i class="fas fa-exclamation-circle me-1"></i><?= htmlspecialchars($erro) ?>
      </div>
    <?php endif; ?>

    <form method="POST" action="login.php">
      <div class="mb-3">
        <label class="form-label fw-semibold">E-mail</label>
        <div class="input-group">
          <span class="input-group-text"><i class="fas fa-envelope"></i></span>
          <input type="email" name="email" class="form-control"
                 placeholder="seu@email.com"
                 value="<?= htmlspecialchars($_POST['email'] ?? '') ?>"
                 required autofocus>
        </div>
      </div>
      <div class="mb-4">
        <label class="form-label fw-semibold">Senha</label>
        <div class="input-group">
          <span class="input-group-text"><i class="fas fa-lock"></i></span>
          <input type="password" name="senha" id="senha" class="form-control"
                 placeholder="••••••••" required>
          <button type="button" class="btn btn-outline-secondary"
                  onclick="toggleSenha()" title="Mostrar/ocultar senha">
            <i class="fas fa-eye" id="icone-olho"></i>
          </button>
        </div>
      </div>
      <button type="submit" class="btn-entrar">
        <i class="fas fa-sign-in-alt me-2"></i>Entrar
      </button>
    </form>

    <div class="divider">── ou ──</div>

    <div class="link-cadastro">
      Empresa? <a href="cadastro_empresa.php">Cadastre-se aqui</a>
    </div>
    <div class="link-cadastro">
      Prestador? <a href="cadastro_prestador.php">Cadastre-se aqui</a>
    </div>
    <div class="link-cadastro" style="margin-top:0.8rem;">
      <a href="index.php"><i class="fas fa-arrow-left me-1"></i>Voltar ao início</a>
    </div>
  </div>

  <script>
    function toggleSenha() {
      const campo = document.getElementById('senha');
      const icone = document.getElementById('icone-olho');
      if (campo.type === 'password') {
        campo.type = 'text';
        icone.classList.replace('fa-eye', 'fa-eye-slash');
      } else {
        campo.type = 'password';
        icone.classList.replace('fa-eye-slash', 'fa-eye');
      }
    }
  </script>
</body>
</html>
