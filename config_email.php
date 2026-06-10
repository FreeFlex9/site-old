<?php
/**
 * Constantes SMTP / remetente para PHPMailer.
 * Prioridade: registros em smtp_settings (id=1) no banco; senão placeholders abaixo.
 */
if (defined('SMTP_HOST')) {
    return;
}

require_once __DIR__ . '/conexao.php';

$row = null;
try {
    $pdo->query("SELECT 1 FROM smtp_settings LIMIT 1");
    $stmt = $pdo->prepare("SELECT smtp_host, smtp_port, smtp_secure, smtp_username, smtp_password, email_from, email_from_name FROM smtp_settings WHERE id = 1");
    $stmt->execute();
    $row = $stmt->fetch(PDO::FETCH_ASSOC);
} catch (Throwable $e) {
    $row = null;
}

$host = 'seu_servidor_smtp';
$port = 587;
$secure = 'tls';
$username = 'seu_email@dominio.com';
$password = 'sua_senha_de_aplicativo_ou_email';
$from = 'seu_email_de_remetente@dominio.com';
$fromName = 'FreeFlex Notificações';

if ($row && trim((string) ($row['smtp_host'] ?? '')) !== '') {
    $host = trim($row['smtp_host']);
    $port = max(1, min(65535, (int) ($row['smtp_port'] ?: 587)));
    $sec = strtolower(trim((string) ($row['smtp_secure'] ?? 'tls')));
    $secure = in_array($sec, ['ssl', 'tls', ''], true) ? ($sec === '' ? 'tls' : $sec) : 'tls';
    $username = (string) ($row['smtp_username'] ?? '');
    $password = (string) ($row['smtp_password'] ?? '');
    $from = trim((string) ($row['email_from'] ?? '')) ?: $username;
    $fromName = trim((string) ($row['email_from_name'] ?? '')) ?: 'FreeFlex Notificações';
}

define('SMTP_HOST', $host);
define('SMTP_USERNAME', $username);
define('SMTP_PASSWORD', $password);
define('SMTP_PORT', $port);
define('SMTP_SECURE', $secure);
define('EMAIL_FROM', $from);
define('EMAIL_FROM_NAME', $fromName);
