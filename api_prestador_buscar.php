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
    // Busca demandas abertas (exclui as que já tem proposta deste prestador)
    // ADICIONADO: Filtro de hora para não mostrar serviços de hoje que já passaram
    $query = "SELECT 
                d.id, 
                s.nome AS titulo, 
                e.nome_fantasia AS subtitulo, 
                d.data, 
                d.hora_inicio, 
                d.local,
                'aberta' as status_visual
              FROM demandas d
              JOIN servicos s ON d.servico_id = s.id
              JOIN empresas e ON d.empresa_id = e.id
              WHERE d.status IN ('aberta', 'parcialmente_agendada')
              AND CONCAT(d.data, ' ', d.hora_inicio) >= NOW() 
              AND d.id NOT IN (SELECT demanda_id FROM propostas WHERE prestador_id = ?)
              ORDER BY d.data ASC LIMIT 50";

    $stmt = $pdo->prepare($query);
    $stmt->execute([$prestador_id]);
    $demandas = $stmt->fetchAll(PDO::FETCH_ASSOC);

    $resultado = array_map(function($item) {
        return [
            'id' => $item['id'],
            'titulo' => $item['titulo'],
            'subtitulo' => $item['subtitulo'],
            'data_hora' => date('d/m/Y', strtotime($item['data'])) . ' - ' . substr($item['hora_inicio'], 0, 5),
            'valor' => 'Ver Detalhes', 
            'status_cor' => '#358c9c' // Azul marca
        ];
    }, $demandas);

    ob_end_clean();
    echo json_encode(['status' => 'success', 'data' => $resultado]);

} catch (Exception $e) {
    ob_end_clean();
    echo json_encode(['status' => 'error', 'message' => 'Erro DB: ' . $e->getMessage()]);
}
?>