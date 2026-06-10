<?php
session_start();
require_once 'conexao.php';

if (isset($_SESSION['usuario_id'])) {
    header('Location: painel_empresa.php'); exit;
}

$erro = '';
$sucesso = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $nome_empresa = trim($_POST['nome_empresa'] ?? '');
    $email        = trim($_POST['email'] ?? '');
    $cnpj         = preg_replace('/\D/', '', $_POST['cnpj'] ?? '');
    $telefone     = trim($_POST['telefone'] ?? '');
    $senha        = $_POST['senha'] ?? '';
    $confirma     = $_POST['confirma_senha'] ?? '';

    if (empty($nome_empresa) || empty($email) || empty($cnpj) || empty($senha)) {
        $erro = 'Preencha todos os campos obrigatórios.';
    } elseif ($senha !== $confirma) {
        $erro = 'As senhas não coincidem.';
    } elseif (strlen($senha) < 6) {
        $erro = 'A senha deve ter pelo menos 6 caracteres.';
    } else {
        $stmt = $pdo->prepare("SELECT id FROM empresas WHERE email = ?");
        $stmt->execute([$email]);
        if ($stmt->fetch()) {
            $erro = 'Este e-mail já está cadastrado.';
        } else {
            $hash = password_hash($senha, PASSWORD_DEFAULT);
            $stmt = $pdo->prepare("INSERT INTO empresas (nome, email, cnpj, telefone, senha, created_at)
                                   VALUES (?, ?, ?, ?, ?, NOW())");
            $stmt->execute([$nome_empresa, $email, $cnpj, $telefone, $hash]);
            $sucesso = 'Cadastro realizado com sucesso! <a href="login.php">Clique aqui para entrar.</a>';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Cadastro de Empresa – FreeFlex</title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
  <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css" rel="stylesheet">
  <style>
    :root {
      --cor-primaria: #2a7a8a;
      --cor-secundaria: #1a5a6a;
    }
    body {
      background: linear-gradient(135deg, var(--cor-primaria), var(--cor-secundaria));
      min-height: 100vh;
      display: flex;
      align-items: center;
      justify-content: center;
      padding: 2rem 1rem;
      font-family: 'Segoe UI', sans-serif;
    }
    .card-cadastro {
      background: #fff;
      border-radius: 16px;
      box-shadow: 0 10px 40px rgba(0,0,0,0.2);
      padding: 2.5rem;
      width: 100%;
      max-width: 500px;
    }
    .card-cadastro h2 {
      color: var(--cor-primaria);
      font-weight: 700;
      text-align: center;
      margin-bottom: 0.3rem;
    }
    .card-cadastro .subtitulo {
      text-align: center;
      color: #666;
      font-size: 0.9rem;
      margin-bottom: 1.5rem;
    }
    .btn-cadastrar {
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
    .btn-cadastrar:hover { background-color: var(--cor-secundaria); color:#fff; }
    .form-control:focus {
      border-color: var(--cor-primaria);
      box-shadow: 0 0 0 0.2rem rgba(42,122,138,0.25);
    }
    .link-login { text-align:center; margin-top:1rem; font-size:0.9rem; }
    .link-login a { color:var(--cor-primaria); font-weight:600; text-decoration:none; }
    .link-login a:hover { text-decoration:underline; }
  </style>
</head>
<body>
  <div class="card-cadastro">
    <div style="text-align:center;margin-bottom:1rem;">
      <img src="freeflex_logo.png" alt="FreeFlex" style="height:50px;object-fit:contain;"
           onerror="this.style.display='none'">
    </div>
    <h2><i class="fas fa-building me-2"></i>Sou Empresa</h2>
    <p class="subtitulo">Cadastre sua empresa e contrate prestadores</p>

    <?php if ($erro): ?>
      <div class="alert alert-danger py-2"><i class="fas fa-exclamation-circle me-1"></i><?= htmlspecialchars($erro) ?></div>
    <?php endif; ?>
    <?php if ($sucesso): ?>
      <div class="alert alert-success py-2"><i class="fas fa-check-circle me-1"></i><?= $sucesso ?></div>
    <?php endif; ?>

    <form method="POST" action="cadastro_empresa.php">
      <div class="mb-3">
        <label class="form-label fw-semibold">Nome da empresa <span class="text-danger">*</span></label>
        <input type="text" name="nome_empresa" class="form-control"
               value="<?= htmlspecialchars($_POST['nome_empresa'] ?? '') ?>"
               placeholder="Razão social ou nome fantasia" required>
      </div>
      <div class="mb-3">
        <label class="form-label fw-semibold">E-mail <span class="text-danger">*</span></label>
        <input type="email" name="email" class="form-control"
               value="<?= htmlspecialchars($_POST['email'] ?? '') ?>"
               placeholder="contato@empresa.com" required>
      </div>
      <div class="row">
        <div class="col-md-6 mb-3">
          <label class="form-label fw-semibold">CNPJ <span class="text-danger">*</span></label>
          <input type="text" name="cnpj" id="cnpj" class="form-control"
                 value="<?= htmlspecialchars($_POST['cnpj'] ?? '') ?>"
                 placeholder="00.000.000/0000-00" maxlength="18" required>
        </div>
        <div class="col-md-6 mb-3">
          <label class="form-label fw-semibold">Telefone</label>
          <input type="text" name="telefone" class="form-control"
                 value="<?= htmlspecialchars($_POST['telefone'] ?? '') ?>"
                 placeholder="(00) 00000-0000">
        </div>
      </div>
      <div class="mb-3">
        <label class="form-label fw-semibold">Senha <span class="text-danger">*</span></label>
        <input type="password" name="senha" class="form-control"
               placeholder="Mínimo 6 caracteres" required minlength="6">
      </div>
      <div class="mb-4">
        <label class="form-label fw-semibold">Confirmar senha <span class="text-danger">*</span></label>
        <input type="password" name="confirma_senha" class="form-control"
               placeholder="Repita a senha" required>
      </div>
      <button type="submit" class="btn-cadastrar">
        <i class="fas fa-building me-2"></i>Criar conta da empresa
      </button>
    </form>

    <div class="link-login">
      Já tem conta? <a href="login.php">Entrar</a>
    </div>
    <div class="link-login" style="margin-top:0.5rem;">
      <a href="index.php"><i class="fas fa-arrow-left me-1"></i>Voltar ao início</a>
    </div>
  </div>

  <script>
    // Máscara CNPJ
    document.getElementById('cnpj').addEventListener('input', function() {
      let v = this.value.replace(/\D/g, '').substring(0,14);
      v = v.replace(/(\d{2})(\d)/, '$1.$2');
      v = v.replace(/(\d{3})(\d)/, '$1.$2');
      v = v.replace(/(\d{3})(\d)/, '$1/$2');
      v = v.replace(/(\d{4})(\d{1,2})$/, '$1-$2');
      this.value = v;
    });
  </script>
</body>
</html>
