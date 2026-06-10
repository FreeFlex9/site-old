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

// Parâmetros
$prestador_id = $_REQUEST['user_id'] ?? $_GET['user_id'] ?? 0;
$action = $_REQUEST['action'] ?? $_GET['action'] ?? 'list';
$servico_id = $_REQUEST['servico_id'] ?? 0;

if (!$prestador_id) {
    ob_end_clean();
    echo json_encode(['status' => 'error', 'message' => 'ID não fornecido']);
    exit;
}

try {
    switch ($action) {
        case 'list':
            // Buscar atividades selecionadas pelo prestador
            $stmt_selecionadas = $pdo->prepare("
                SELECT s.id, s.nome, us.valor_repasse, s.precisa_cnh 
                FROM user_servicos us 
                JOIN servicos s ON s.id = us.servico_id 
                WHERE us.prestador_id = ? 
                ORDER BY s.nome ASC
            ");
            $stmt_selecionadas->execute([$prestador_id]);
            $selecionadas = $stmt_selecionadas->fetchAll(PDO::FETCH_ASSOC);
            
            // IDs já selecionados
            $ids_selecionados = array_column($selecionadas, 'id');
            
            // Buscar atividades disponíveis (não selecionadas)
            $query_disponiveis = "SELECT id, nome, valor_repasse, precisa_cnh FROM servicos";
            if (!empty($ids_selecionados)) {
                $placeholders = implode(',', array_fill(0, count($ids_selecionados), '?'));
                $query_disponiveis .= " WHERE id NOT IN ($placeholders)";
            }
            $query_disponiveis .= " ORDER BY nome ASC";
            
            $stmt_disponiveis = $pdo->prepare($query_disponiveis);
            if (!empty($ids_selecionados)) {
                $stmt_disponiveis->execute($ids_selecionados);
            } else {
                $stmt_disponiveis->execute();
            }
            $disponiveis = $stmt_disponiveis->fetchAll(PDO::FETCH_ASSOC);
            
            // Garantir que valor_repasse existe (pode ser null)
            foreach ($disponiveis as &$disp) {
                if (!isset($disp['valor_repasse']) || $disp['valor_repasse'] === null) {
                    $disp['valor_repasse'] = 0;
                }
            }
            unset($disp);
            
            ob_end_clean();
            echo json_encode([
                'status' => 'success',
                'selecionadas' => $selecionadas,
                'disponiveis' => $disponiveis
            ]);
            break;
            
        case 'add':
            if (!$servico_id) {
                ob_end_clean();
                echo json_encode(['status' => 'error', 'message' => 'Serviço não informado']);
                exit;
            }
            
            // Verificar se já está vinculado
            $check = $pdo->prepare("SELECT 1 FROM user_servicos WHERE prestador_id = ? AND servico_id = ?");
            $check->execute([$prestador_id, $servico_id]);
            
            if ($check->rowCount() > 0) {
                ob_end_clean();
                echo json_encode(['status' => 'error', 'message' => 'Atividade já adicionada']);
                exit;
            }
            
            // Buscar valores do serviço
            $stmt_servico = $pdo->prepare("SELECT valor_hora, valor_repasse, precisa_cnh FROM servicos WHERE id = ?");
            $stmt_servico->execute([$servico_id]);
            $servico = $stmt_servico->fetch(PDO::FETCH_ASSOC);
            
            if (!$servico) {
                ob_end_clean();
                echo json_encode(['status' => 'error', 'message' => 'Serviço não encontrado']);
                exit;
            }
            
            // Verificar CNH se necessário
            if ($servico['precisa_cnh']) {
                $stmt_cnh = $pdo->prepare("SELECT possui_cnh FROM prestadores WHERE id = ?");
                $stmt_cnh->execute([$prestador_id]);
                $possui_cnh = $stmt_cnh->fetchColumn();
                
                if (!$possui_cnh) {
                    ob_end_clean();
                    echo json_encode(['status' => 'error', 'message' => 'Este serviço requer CNH']);
                    exit;
                }
            }
            
            // Inserir
            $stmt_insert = $pdo->prepare("INSERT INTO user_servicos (prestador_id, servico_id, valor_hora, valor_repasse) VALUES (?, ?, ?, ?)");
            $stmt_insert->execute([$prestador_id, $servico_id, $servico['valor_hora'], $servico['valor_repasse']]);
            
            ob_end_clean();
            echo json_encode(['status' => 'success', 'message' => 'Atividade adicionada']);
            break;
            
        case 'remove':
            if (!$servico_id) {
                ob_end_clean();
                echo json_encode(['status' => 'error', 'message' => 'Serviço não informado']);
                exit;
            }
            
            $stmt_delete = $pdo->prepare("DELETE FROM user_servicos WHERE prestador_id = ? AND servico_id = ?");
            $stmt_delete->execute([$prestador_id, $servico_id]);
            
            ob_end_clean();
            echo json_encode(['status' => 'success', 'message' => 'Atividade removida']);
            break;
            
        default:
            ob_end_clean();
            echo json_encode(['status' => 'error', 'message' => 'Ação inválida']);
    }

} catch (Exception $e) {
    ob_end_clean();
    echo json_encode(['status' => 'error', 'message' => $e->getMessage()]);
}
?>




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

// Parâmetros
$prestador_id = $_REQUEST['user_id'] ?? $_GET['user_id'] ?? 0;
$action = $_REQUEST['action'] ?? $_GET['action'] ?? 'list';
$servico_id = $_REQUEST['servico_id'] ?? 0;

if (!$prestador_id) {
    ob_end_clean();
    echo json_encode(['status' => 'error', 'message' => 'ID não fornecido']);
    exit;
}

try {
    switch ($action) {
        case 'list':
            // Buscar atividades selecionadas pelo prestador
            $stmt_selecionadas = $pdo->prepare("
                SELECT s.id, s.nome, us.valor_repasse, s.precisa_cnh 
                FROM user_servicos us 
                JOIN servicos s ON s.id = us.servico_id 
                WHERE us.prestador_id = ? 
                ORDER BY s.nome ASC
            ");
            $stmt_selecionadas->execute([$prestador_id]);
            $selecionadas = $stmt_selecionadas->fetchAll(PDO::FETCH_ASSOC);
            
            // IDs já selecionados
            $ids_selecionados = array_column($selecionadas, 'id');
            
            // Buscar atividades disponíveis (não selecionadas)
            $query_disponiveis = "SELECT id, nome, valor_repasse, precisa_cnh FROM servicos";
            if (!empty($ids_selecionados)) {
                $placeholders = implode(',', array_fill(0, count($ids_selecionados), '?'));
                $query_disponiveis .= " WHERE id NOT IN ($placeholders)";
            }
            $query_disponiveis .= " ORDER BY nome ASC";
            
            $stmt_disponiveis = $pdo->prepare($query_disponiveis);
            if (!empty($ids_selecionados)) {
                $stmt_disponiveis->execute($ids_selecionados);
            } else {
                $stmt_disponiveis->execute();
            }
            $disponiveis = $stmt_disponiveis->fetchAll(PDO::FETCH_ASSOC);
            
            // Garantir que valor_repasse existe (pode ser null)
            foreach ($disponiveis as &$disp) {
                if (!isset($disp['valor_repasse']) || $disp['valor_repasse'] === null) {
                    $disp['valor_repasse'] = 0;
                }
            }
            unset($disp);
            
            ob_end_clean();
            echo json_encode([
                'status' => 'success',
                'selecionadas' => $selecionadas,
                'disponiveis' => $disponiveis
            ]);
            break;
            
        case 'add':
            if (!$servico_id) {
                ob_end_clean();
                echo json_encode(['status' => 'error', 'message' => 'Serviço não informado']);
                exit;
            }
            
            // Verificar se já está vinculado
            $check = $pdo->prepare("SELECT 1 FROM user_servicos WHERE prestador_id = ? AND servico_id = ?");
            $check->execute([$prestador_id, $servico_id]);
            
            if ($check->rowCount() > 0) {
                ob_end_clean();
                echo json_encode(['status' => 'error', 'message' => 'Atividade já adicionada']);
                exit;
            }
            
            // Buscar valores do serviço
            $stmt_servico = $pdo->prepare("SELECT valor_hora, valor_repasse, precisa_cnh FROM servicos WHERE id = ?");
            $stmt_servico->execute([$servico_id]);
            $servico = $stmt_servico->fetch(PDO::FETCH_ASSOC);
            
            if (!$servico) {
                ob_end_clean();
                echo json_encode(['status' => 'error', 'message' => 'Serviço não encontrado']);
                exit;
            }
            
            // Verificar CNH se necessário
            if ($servico['precisa_cnh']) {
                $stmt_cnh = $pdo->prepare("SELECT possui_cnh FROM prestadores WHERE id = ?");
                $stmt_cnh->execute([$prestador_id]);
                $possui_cnh = $stmt_cnh->fetchColumn();
                
                if (!$possui_cnh) {
                    ob_end_clean();
                    echo json_encode(['status' => 'error', 'message' => 'Este serviço requer CNH']);
                    exit;
                }
            }
            
            // Inserir
            $stmt_insert = $pdo->prepare("INSERT INTO user_servicos (prestador_id, servico_id, valor_hora, valor_repasse) VALUES (?, ?, ?, ?)");
            $stmt_insert->execute([$prestador_id, $servico_id, $servico['valor_hora'], $servico['valor_repasse']]);
            
            ob_end_clean();
            echo json_encode(['status' => 'success', 'message' => 'Atividade adicionada']);
            break;
            
        case 'remove':
            if (!$servico_id) {
                ob_end_clean();
                echo json_encode(['status' => 'error', 'message' => 'Serviço não informado']);
                exit;
            }
            
            $stmt_delete = $pdo->prepare("DELETE FROM user_servicos WHERE prestador_id = ? AND servico_id = ?");
            $stmt_delete->execute([$prestador_id, $servico_id]);
            
            ob_end_clean();
            echo json_encode(['status' => 'success', 'message' => 'Atividade removida']);
            break;
            
        default:
            ob_end_clean();
            echo json_encode(['status' => 'error', 'message' => 'Ação inválida']);
    }

} catch (Exception $e) {
    ob_end_clean();
    echo json_encode(['status' => 'error', 'message' => $e->getMessage()]);
}
?>

