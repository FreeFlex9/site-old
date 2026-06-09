<?php
ob_start();
ini_set('display_errors', 0);
error_reporting(0);

header('Content-Type: application/json; charset=utf-8');
header("Access-Control-Allow-Origin: *");

require_once 'conexao.php';

$prestador_id = $_GET['user_id'] ?? 0;

if (!$prestador_id) {
    ob_end_clean();
    echo json_encode(['status' => 'error', 'message' => 'ID não fornecido']);
    exit;
}

try {
    $query = "SELECT 
                a.id, 
                s.nome AS titulo, 
                e.nome_fantasia AS subtitulo, 
                a.nota,
                a.comentario,
                a.data_avaliacao
              FROM avaliacoes a
              JOIN empresas e ON a.empresa_id = e.id
              JOIN propostas p ON a.proposta_id = p.id
              JOIN demandas d ON p.demanda_id = d.id
              JOIN servicos s ON d.servico_id = s.id
              WHERE a.prestador_id = ?
              ORDER BY a.data_avaliacao DESC LIMIT 50";

    $stmt = $pdo->prepare($query);
    $stmt->execute([$prestador_id]);
    $dados = $stmt->fetchAll(PDO::FETCH_ASSOC);

    $resultado = array_map(function($item) {
        return [
            'id' => $item['id'],
            'titulo' => $item['titulo'],
            'subtitulo' => $item['subtitulo'],
            'data_hora' => date('d/m/Y', strtotime($item['data_avaliacao'])),
            'valor' => '★ ' . $item['nota'],
            'status_cor' => '#f6c23e'
        ];
    }, $dados);

    ob_end_clean();
    echo json_encode(['status' => 'success', 'data' => $resultado]);

} catch (Exception $e) {
    ob_end_clean();
    echo json_encode(['status' => 'error', 'message' => $e->getMessage()]);
}
?>