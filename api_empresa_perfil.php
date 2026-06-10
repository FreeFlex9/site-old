<?php
ob_start();
ini_set('display_errors', 0);
error_reporting(0);

header('Content-Type: application/json; charset=utf-8');
header("Access-Control-Allow-Origin: *");
header("Access-Control-Allow-Methods: GET, POST, OPTIONS");
header("Access-Control-Allow-Headers: Content-Type");

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit;
}

require_once 'conexao.php';

$empresa_id = $_GET['user_id'] ?? 0;

if (!$empresa_id) {
    ob_end_clean();
    echo json_encode(['status' => 'error', 'message' => 'ID não fornecido']);
    exit;
}

try {
    $query = "SELECT
                id, nome_fantasia, cnpj,
                email, telefone,
                cep, endereco, numero, complemento, bairro, cidade, estado,
                latitude, longitude
              FROM empresas
              WHERE id = ?";

    $stmt = $pdo->prepare($query);
    $stmt->execute([$empresa_id]);
    $empresa = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$empresa) {
        ob_end_clean();
        echo json_encode(['status' => 'error', 'message' => 'Empresa não encontrada']);
        exit;
    }

    // Não retornar CNPJ completo (mascarar)
    if (!empty($empresa['cnpj']) && strlen($empresa['cnpj']) == 14) {
        $empresa['cnpj'] = substr($empresa['cnpj'], 0, 2) . '.***.***/****-' . substr($empresa['cnpj'], -2);
    }
    
    ob_end_clean();
    echo json_encode([
        'status' => 'success', 
        'data' => $empresa
    ]);

} catch (Exception $e) {
    ob_end_clean();
    echo json_encode(['status' => 'error', 'message' => $e->getMessage()]);
}
?>


