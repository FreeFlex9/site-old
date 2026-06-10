<?php
require_once 'session_bootstrap.php';
freeflex_start_session();

// Limpa todas as variáveis de sessão
$_SESSION = array();

// Se é desejado destruir a sessão completamente, apague também o cookie de sessão.
// Nota: Isso destruirá a sessão, e não apenas os dados da sessão!
if (ini_get("session.use_cookies")) {
    $params = session_get_cookie_params();
    setcookie(session_name(), '', [
        'expires' => time() - 42000,
        'path' => $params['path'] ?? '/',
        'domain' => $params['domain'] ?? '',
        'secure' => !empty($params['secure']),
        'httponly' => !empty($params['httponly']),
        'samesite' => $params['samesite'] ?? 'Lax',
    ]);
}

// Finalmente, destrói a sessão.
session_destroy();

// Redireciona para a página inicial ou de login
header("Location: index.php");
exit;
?>
