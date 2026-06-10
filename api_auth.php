<?php
// Endpoint de Autenticação para App Nativo
ob_start(); // Inicia buffer
ini_set('display_errors', 0); // Oculta erros HTML
error_reporting(0);

header('Content-Type: application/json; charset=utf-8');
header("Access-Control-Allow-Origin: *");
header("Access-Control-Allow-Methods: POST, GET, OPTIONS");
header("Cache-Control: no-cache, no-store, must-revalidate");
header("Pragma: no-cache");
header("Expires: 0");

require_once 'conexao.php';
require_once 'auth_resolve_login.php';

$method = $_SERVER['REQUEST_METHOD'];
if ($method != 'POST') {
    ob_end_clean();
    echo json_encode(['status' => 'error', 'message' => 'Método inválido. Use POST.']);
    exit;
}

// Lê o corpo da requisição (JSON ou Form-Data)
$input = json_decode(file_get_contents('php://input'), true);
if (!$input) {
    $input = $_POST;
}

$login = $input['login'] ?? '';
$senha = $input['senha'] ?? '';

if ($login === '' || $senha === '') {
    ob_end_clean();
    echo json_encode(['status' => 'error', 'message' => 'Preencha todos os campos.']);
    exit;
}

// `tipo` no JSON é ignorado: resolução unificada evita login na tabela errada.
$result = resolveUsuarioLogin($pdo, $login, $senha);

if (!$result['ok']) {
    ob_end_clean();
    echo json_encode(['status' => 'error', 'message' => $result['message']], JSON_UNESCAPED_UNICODE);
    exit;
}

$user = $result['user'];
$tipo = $result['tipo'];
$nome_display = $result['nome_display'];

$response = [
    'status' => 'success',
    'user_id' => (string)$user['id'],
    'nome' => $nome_display,
    'tipo' => $tipo,
    'token' => bin2hex(random_bytes(16)),
    'ativo' => (int)$user['ativo'],
];
ob_end_clean();
echo json_encode($response, JSON_UNESCAPED_UNICODE);
