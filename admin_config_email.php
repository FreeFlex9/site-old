<?php
ob_start();
require_once 'header_admin.php';

$mensagem_sucesso = '';
$mensagem_erro = '';
$teste_info = '';

function freeflex_admin_ensure_smtp_table(PDO $pdo): void {
    $pdo->exec("CREATE TABLE IF NOT EXISTS smtp_settings (
      id INT UNSIGNED NOT NULL PRIMARY KEY,
      smtp_host VARCHAR(255) NOT NULL DEFAULT '',
      smtp_port INT UNSIGNED NOT NULL DEFAULT 587,
      smtp_secure VARCHAR(10) NOT NULL DEFAULT 'tls',
      smtp_username VARCHAR(255) NOT NULL DEFAULT '',
      smtp_password VARCHAR(512) NOT NULL DEFAULT '',
      email_from VARCHAR(255) NOT NULL DEFAULT '',
      email_from_name VARCHAR(255) NOT NULL DEFAULT 'FreeFlex Notificações',
      updated_at TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
    $pdo->exec("INSERT IGNORE INTO smtp_settings (id, smtp_host) VALUES (1, '')");
}

function freeflex_load_phpmailer_classes(): bool {
    if (class_exists(\PHPMailer\PHPMailer\PHPMailer::class)) {
        return true;
    }
    if (file_exists(__DIR__ . '/PHPMailer/src/Exception.php')) {
        require __DIR__ . '/PHPMailer/src/Exception.php';
        require __DIR__ . '/PHPMailer/src/PHPMailer.php';
        require __DIR__ . '/PHPMailer/src/SMTP.php';
        return class_exists(\PHPMailer\PHPMailer\PHPMailer::class);
    }
    return false;
}

freeflex_admin_ensure_smtp_table($pdo);

$stmt_load = $pdo->prepare("SELECT smtp_host, smtp_port, smtp_secure, smtp_username, smtp_password, email_from, email_from_name FROM smtp_settings WHERE id = 1");
$stmt_load->execute();
$cfg = $stmt_load->fetch(PDO::FETCH_ASSOC) ?: [
    'smtp_host' => '',
    'smtp_port' => 587,
    'smtp_secure' => 'tls',
    'smtp_username' => '',
    'smtp_password' => '',
    'email_from' => '',
    'email_from_name' => 'FreeFlex Notificações',
];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $acao = $_POST['acao'] ?? 'salvar';

    if ($acao === 'salvar') {
        $host = trim($_POST['smtp_host'] ?? '');
        $port = max(1, min(65535, (int) ($_POST['smtp_port'] ?? 587)));
        $secure = strtolower(trim($_POST['smtp_secure'] ?? 'tls'));
        if (!in_array($secure, ['tls', 'ssl'], true)) {
            $secure = 'tls';
        }
        $username = trim($_POST['smtp_username'] ?? '');
        $password_new = $_POST['smtp_password'] ?? '';
        $email_from = trim($_POST['email_from'] ?? '');
        $email_from_name = trim($_POST['email_from_name'] ?? 'FreeFlex Notificações');

        if ($host === '' || $username === '' || $email_from === '' || !filter_var($email_from, FILTER_VALIDATE_EMAIL)) {
            $mensagem_erro = 'Preencha Host SMTP, usuário e um e-mail remetente válido.';
        } else {
            try {
                if ($password_new !== '') {
                    $sql = "UPDATE smtp_settings SET smtp_host = ?, smtp_port = ?, smtp_secure = ?, smtp_username = ?, smtp_password = ?, email_from = ?, email_from_name = ? WHERE id = 1";
                    $pdo->prepare($sql)->execute([$host, $port, $secure, $username, $password_new, $email_from, $email_from_name]);
                } else {
                    $sql = "UPDATE smtp_settings SET smtp_host = ?, smtp_port = ?, smtp_secure = ?, smtp_username = ?, email_from = ?, email_from_name = ? WHERE id = 1";
                    $pdo->prepare($sql)->execute([$host, $port, $secure, $username, $email_from, $email_from_name]);
                }
                $mensagem_sucesso = 'Configurações de e-mail salvas. A recuperação de senha passará a usar estes dados.';
                $stmt_load->execute();
                $cfg = $stmt_load->fetch(PDO::FETCH_ASSOC) ?: $cfg;
            } catch (Throwable $e) {
                $mensagem_erro = 'Erro ao salvar: ' . htmlspecialchars($e->getMessage());
            }
        }
    } elseif ($acao === 'testar_conexao') {
        $host = trim($_POST['smtp_host'] ?? $cfg['smtp_host']);
        $port = max(1, min(65535, (int) ($_POST['smtp_port'] ?? $cfg['smtp_port'])));
        $secure = strtolower(trim($_POST['smtp_secure'] ?? $cfg['smtp_secure']));
        if (!in_array($secure, ['tls', 'ssl'], true)) {
            $secure = 'tls';
        }
        $username = trim($_POST['smtp_username'] ?? $cfg['smtp_username']);
        $pass = $_POST['smtp_password'] ?? '';
        if ($pass === '') {
            $pass = (string) ($cfg['smtp_password'] ?? '');
        }

        if (!freeflex_load_phpmailer_classes()) {
            $mensagem_erro = 'PHPMailer não está instalado na pasta PHPMailer/src. Instale as bibliotecas para testar o SMTP.';
        } elseif ($host === '' || $username === '') {
            $mensagem_erro = 'Informe host e usuário SMTP (ou salve antes de testar).';
        } else {
            $mail = new \PHPMailer\PHPMailer\PHPMailer(true);
            try {
                $mail->isSMTP();
                $mail->Host = $host;
                $mail->SMTPAuth = true;
                $mail->Username = $username;
                $mail->Password = $pass;
                $mail->SMTPSecure = $secure;
                $mail->Port = $port;
                $mail->Timeout = 15;
                $mail->SMTPKeepAlive = false;

                if (method_exists($mail, 'smtpConnect')) {
                    if (!$mail->smtpConnect()) {
                        throw new \Exception($mail->ErrorInfo ?: 'Falha ao conectar ao SMTP.');
                    }
                    $mail->smtpClose();
                    $teste_info = 'Conexão SMTP e autenticação concluídas com sucesso.';
                } else {
                    throw new \Exception('Versão do PHPMailer sem smtpConnect; atualize o pacote.');
                }
            } catch (\Throwable $e) {
                $mensagem_erro = 'Teste de conexão falhou: ' . htmlspecialchars($e->getMessage());
                if (!empty($mail->ErrorInfo)) {
                    $mensagem_erro .= ' (' . htmlspecialchars($mail->ErrorInfo) . ')';
                }
            }
        }
    } elseif ($acao === 'enviar_teste') {
        $para = trim($_POST['email_teste'] ?? '');
        if (!filter_var($para, FILTER_VALIDATE_EMAIL)) {
            $mensagem_erro = 'Informe um e-mail válido para o teste.';
        } elseif (!freeflex_load_phpmailer_classes()) {
            $mensagem_erro = 'PHPMailer não está instalado na pasta PHPMailer/src.';
        } else {
            $host = trim($_POST['smtp_host'] ?? $cfg['smtp_host']);
            $port = max(1, min(65535, (int) ($_POST['smtp_port'] ?? $cfg['smtp_port'])));
            $secure = strtolower(trim($_POST['smtp_secure'] ?? $cfg['smtp_secure']));
            if (!in_array($secure, ['tls', 'ssl'], true)) {
                $secure = 'tls';
            }
            $username = trim($_POST['smtp_username'] ?? $cfg['smtp_username']);
            $pass = $_POST['smtp_password'] ?? '';
            if ($pass === '') {
                $pass = (string) ($cfg['smtp_password'] ?? '');
            }
            $email_from = trim($_POST['email_from'] ?? $cfg['email_from']);
            $email_from_name = trim($_POST['email_from_name'] ?? $cfg['email_from_name']);

            if ($host === '' || $email_from === '' || !filter_var($email_from, FILTER_VALIDATE_EMAIL)) {
                $mensagem_erro = 'Preencha Host SMTP e e-mail remetente válido (ou salve a configuração antes).';
            } else {
                $mail = new \PHPMailer\PHPMailer\PHPMailer(true);
                try {
                    $mail->isSMTP();
                    $mail->Host = $host;
                    $mail->SMTPAuth = true;
                    $mail->Username = $username;
                    $mail->Password = $pass;
                    $mail->SMTPSecure = $secure;
                    $mail->Port = $port;
                    $mail->CharSet = 'UTF-8';
                    $mail->setFrom($email_from, $email_from_name ?: 'FreeFlex');
                    $mail->addAddress($para);
                    $mail->isHTML(true);
                    $mail->Subject = 'Teste FreeFlex - SMTP';
                    $mail->Body = '<p>Este é um e-mail de teste enviado pelo painel administrativo FreeFlex.</p><p>Se você recebeu, o SMTP está funcional.</p>';
                    $mail->AltBody = "Teste FreeFlex SMTP - envio OK.";
                    $mail->send();
                    $mensagem_sucesso = 'E-mail de teste enviado para ' . htmlspecialchars($para) . '. Verifique a caixa de entrada e o spam.';
                } catch (\Throwable $e) {
                    $mensagem_erro = 'Falha ao enviar teste: ' . htmlspecialchars($e->getMessage());
                    if (!empty($mail->ErrorInfo)) {
                        $mensagem_erro .= ' — ' . htmlspecialchars($mail->ErrorInfo);
                    }
                }
            }
        }
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $cfg['smtp_host'] = trim($_POST['smtp_host'] ?? $cfg['smtp_host']);
    $cfg['smtp_port'] = max(1, min(65535, (int) ($_POST['smtp_port'] ?? $cfg['smtp_port'])));
    $cfg['smtp_secure'] = strtolower(trim($_POST['smtp_secure'] ?? $cfg['smtp_secure']));
    if (!in_array($cfg['smtp_secure'], ['tls', 'ssl'], true)) {
        $cfg['smtp_secure'] = 'tls';
    }
    $cfg['smtp_username'] = trim($_POST['smtp_username'] ?? $cfg['smtp_username']);
    $cfg['email_from'] = trim($_POST['email_from'] ?? $cfg['email_from']);
    $cfg['email_from_name'] = trim($_POST['email_from_name'] ?? $cfg['email_from_name']);
}

?>
<h3 class="mb-4"><i class="fas fa-envelope me-2"></i>Configuração SMTP (PHPMailer)</h3>
<p class="text-muted">Usado em recuperação de senha e notificações. A senha fica apenas no banco de dados do servidor.</p>

<?php if (!empty($mensagem_sucesso)): ?>
  <div class="alert alert-success alert-dismissible fade show"><?= $mensagem_sucesso ?><button type="button" class="btn-close" data-bs-dismiss="alert"></button></div>
<?php endif; ?>
<?php if (!empty($mensagem_erro)): ?>
  <div class="alert alert-danger alert-dismissible fade show"><?= $mensagem_erro ?><button type="button" class="btn-close" data-bs-dismiss="alert"></button></div>
<?php endif; ?>
<?php if (!empty($teste_info)): ?>
  <div class="alert alert-info alert-dismissible fade show"><?= htmlspecialchars($teste_info) ?><button type="button" class="btn-close" data-bs-dismiss="alert"></button></div>
<?php endif; ?>

<div class="card shadow mb-4">
  <div class="card-header py-3"><h6 class="m-0 font-weight-bold text-primary">Servidor SMTP</h6></div>
  <div class="card-body">
    <form method="post" action="admin_config_email.php" id="formSmtp">

      <div class="row">
        <div class="col-md-8 mb-3">
          <label class="form-label">Host SMTP</label>
          <input type="text" name="smtp_host" class="form-control" value="<?= htmlspecialchars($cfg['smtp_host']) ?>" placeholder="smtp.gmail.com" required>
        </div>
        <div class="col-md-4 mb-3">
          <label class="form-label">Porta</label>
          <input type="number" name="smtp_port" class="form-control" value="<?= (int) $cfg['smtp_port'] ?>" min="1" max="65535">
        </div>
      </div>

      <div class="mb-3">
        <label class="form-label">Criptografia</label>
        <select name="smtp_secure" class="form-select">
          <option value="tls" <?= ($cfg['smtp_secure'] === 'tls') ? 'selected' : '' ?>>TLS (porta comum 587)</option>
          <option value="ssl" <?= ($cfg['smtp_secure'] === 'ssl') ? 'selected' : '' ?>>SSL (porta comum 465)</option>
        </select>
      </div>

      <div class="mb-3">
        <label class="form-label">Usuário SMTP</label>
        <input type="text" name="smtp_username" class="form-control" value="<?= htmlspecialchars($cfg['smtp_username']) ?>" autocomplete="off" required>
      </div>

      <div class="mb-3">
        <label class="form-label">Senha SMTP</label>
        <input type="password" name="smtp_password" class="form-control" placeholder="Deixe em branco para manter a senha já salva" autocomplete="new-password">
        <small class="text-muted">Em branco ao salvar = não altera a senha no banco.</small>
      </div>

      <hr>
      <h6 class="text-secondary">Remetente</h6>
      <div class="mb-3">
        <label class="form-label">E-mail &quot;De&quot;</label>
        <input type="email" name="email_from" class="form-control" value="<?= htmlspecialchars($cfg['email_from']) ?>" required>
      </div>
      <div class="mb-3">
        <label class="form-label">Nome do remetente</label>
        <input type="text" name="email_from_name" class="form-control" value="<?= htmlspecialchars($cfg['email_from_name']) ?>">
      </div>

      <hr>
      <h6 class="text-secondary">E-mail de teste</h6>
      <div class="mb-3">
        <label class="form-label">Enviar teste para</label>
        <input type="email" name="email_teste" class="form-control" placeholder="seu@email.com">
      </div>

      <div class="d-flex flex-wrap gap-2">
        <button type="submit" name="acao" value="salvar" class="btn btn-primary"><i class="fas fa-save"></i> Salvar configuração</button>
        <button type="submit" name="acao" value="testar_conexao" class="btn btn-outline-secondary"><i class="fas fa-plug"></i> Testar conexão SMTP</button>
        <button type="submit" name="acao" value="enviar_teste" class="btn btn-outline-info"><i class="fas fa-paper-plane"></i> Enviar e-mail de teste</button>
      </div>
    </form>
  </div>
</div>

<div class="card shadow mb-4 border-left-warning">
  <div class="card-body small text-muted">
    <strong>Obs.:</strong> Instale o PHPMailer em <code>PHPMailer/src/</code> se ainda não existir. Em hospedagem compartilhada, confirme se a porta SMTP não está bloqueada.
    Você pode criar a tabela manualmente executando <code>smtp_settings_install.php</code> uma vez.
  </div>
</div>

<?php
require_once 'footer_admin.php';
ob_end_flush();
