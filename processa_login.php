<?php
require_once 'session_bootstrap.php';
freeflex_start_session();
require_once 'conexao.php';
require_once 'auth_resolve_login.php';

$login = trim((string)($_POST['login'] ?? ''));
$senha = (string)($_POST['senha'] ?? '');

if ($login === '' && isset($_POST['cpf'])) {
    $login = trim((string)$_POST['cpf']);
}
if ($login === '' && isset($_POST['cnpj'])) {
    $login = trim((string)$_POST['cnpj']);
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST' || $login === '' || $senha === '') {
    header('Location: login.php');
    exit;
}

$result = resolveUsuarioLogin($pdo, $login, $senha);

if (!$result['ok']) {
    $_SESSION['erro_login'] = $result['message'];
    header('Location: login.php');
    exit;
}

$user = $result['user'];
$tipo = $result['tipo'];
session_regenerate_id(true);

if ($tipo === 'prestador') {
    unset($_SESSION['empresa_id'], $_SESSION['empresa_nome']);
    $_SESSION['prestador_id'] = $user['id'];
    $_SESSION['prestador_nome'] = $user['nome'];
    header('Location: painel_prestador.php');
    exit;
}

unset($_SESSION['prestador_id'], $_SESSION['prestador_nome']);
$_SESSION['empresa_id'] = $user['id'];
$_SESSION['empresa_nome'] = $user['nome_fantasia'];
header('Location: painel_empresa.php');
exit;
