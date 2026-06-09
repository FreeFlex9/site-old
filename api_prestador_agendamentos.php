<?php
header('Content-Type: application/json; charset=utf-8');
require_once 'conexao.php';

$prestador_id = $_GET['user_id'] ?? 0;

if (!$prestador_id) {
    echo json_encode(['status' => 'error', 'message' => 'ID do prestador não fornecido']);
    exit;
}

// Busca propostas aceitas (agendamentos)
$query = "SELECT 
            p.id, 
            s.nome AS titulo, 
            e.nome_fantasia AS subtitulo, 
            d.data, 
            d.hora_inicio, 
            d.local, 
            p.valor_total AS valor,
            'aceita' as status_visual
          FROM propostas p
          JOIN demandas d ON p.demanda_id = d.id
          JOIN servicos s ON d.servico_id = s.id
          JOIN empresas e ON d.empresa_id = e.id
          WHERE p.prestador_id = ? AND p.status = 'aceita'
          ORDER BY d.data ASC, d.hora_inicio ASC";

$stmt = $pdo->prepare($query);
$stmt->execute([$prestador_id]);
$agendamentos = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Formata dados para o app
$resultado = array_map(function($item) {
    return [
        'id' => $item['id'],
        'titulo' => $item['titulo'],
        'subtitulo' => $item['subtitulo'],
        'data_hora' => date('d/m/Y', strtotime($item['data'])) . ' às ' . substr($item['hora_inicio'], 0, 5),
        'valor' => 'R$ ' . number_format($item['valor'], 2, ',', '.'),
        'status_cor' => '#1cc88a' // Verde
    ];
}, $agendamentos);

echo json_encode(['status' => 'success', 'data' => $resultado]);
?>