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
                p.id, 
                s.nome AS titulo, 
                e.nome_fantasia AS subtitulo, 
                d.data, 
                d.hora_inicio, 
                p.valor_total AS valor,
                p.status
              FROM propostas p
              JOIN demandas d ON p.demanda_id = d.id
              JOIN servicos s ON d.servico_id = s.id
              JOIN empresas e ON d.empresa_id = e.id
              WHERE p.prestador_id = ?
              ORDER BY p.enviado_em DESC LIMIT 50";

    $stmt = $pdo->prepare($query);
    $stmt->execute([$prestador_id]);
    $dados = $stmt->fetchAll(PDO::FETCH_ASSOC);

    $resultado = array_map(function($item) {
        $status_cor = '#f6c23e'; // Amarelo (Pendente)
        $status_texto = ucfirst($item['status']);
        
        if($item['status'] == 'aceita') {
            $status_cor = '#1cc88a'; // Verde
        } elseif(strpos($item['status'], 'rejeitada') !== false) {
            $status_cor = '#e74a3b'; // Vermelho
        } elseif($item['status'] == 'pendente_aceite_prestador') {
            $status_cor = '#36b9cc'; // Azul claro
            $status_texto = "Aguard. Seu Aceite";
        }

        return [
            'id' => $item['id'],
            'titulo' => $item['titulo'],
            'subtitulo' => $item['subtitulo'] . " (" . $status_texto . ")",
            'data_hora' => date('d/m/Y', strtotime($item['data'])),
            'valor' => 'R$ ' . number_format($item['valor'], 2, ',', '.'),
            'status_cor' => $status_cor
        ];
    }, $dados);

    ob_end_clean();
    echo json_encode(['status' => 'success', 'data' => $resultado]);

} catch (Exception $e) {
    ob_end_clean();
    echo json_encode(['status' => 'error', 'message' => $e->getMessage()]);
}
?>