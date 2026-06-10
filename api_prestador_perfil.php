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

$prestador_id = $_GET['user_id'] ?? 0;

if (!$prestador_id) {
    ob_end_clean();
    echo json_encode(['status' => 'error', 'message' => 'ID não fornecido']);
    exit;
}

try {
    $query = "SELECT 
                id, nome, cpf, email, telefone,
                rg_numero, pis_pasep, possui_cnh, cnh_digital, numero_cnh,
                cnpj_mei, 
                cep, endereco, numero, complemento, bairro, cidade, estado,
                latitude, longitude,
                inicio_expediente, fim_expediente,
                status_aprovacao, motivo_rejeicao,
                foto_perfil
              FROM prestadores 
              WHERE id = ?";

    $stmt = $pdo->prepare($query);
    $stmt->execute([$prestador_id]);
    $prestador = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$prestador) {
        ob_end_clean();
        echo json_encode(['status' => 'error', 'message' => 'Prestador não encontrado']);
        exit;
    }

    // Não retornar dados sensíveis completos
    $prestador['cpf'] = substr($prestador['cpf'], 0, 3) . '.***.***-' . substr($prestador['cpf'], -2);
    
    ob_end_clean();
    echo json_encode([
        'status' => 'success', 
        'data' => $prestador
    ]);

} catch (Exception $e) {
    ob_end_clean();
    echo json_encode(['status' => 'error', 'message' => $e->getMessage()]);
}
?>


