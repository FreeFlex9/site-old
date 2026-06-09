<?php
ob_start();
ini_set('display_errors', 0);
error_reporting(0);

header('Content-Type: application/json; charset=utf-8');
header("Access-Control-Allow-Origin: *");

require_once 'conexao.php';

$empresa_id = $_GET['user_id'] ?? 0;
$demanda_id = $_GET['demanda_id'] ?? 0;

if (!$empresa_id || !$demanda_id) {
    ob_end_clean();
    echo json_encode(['status' => 'error', 'message' => 'Parâmetros inválidos']);
    exit;
}

try {
    // Verifica se a demanda pertence à empresa
    $stmt_check = $pdo->prepare("SELECT id FROM demandas WHERE id = ? AND empresa_id = ?");
    $stmt_check->execute([$demanda_id, $empresa_id]);
    if ($stmt_check->rowCount() == 0) {
        ob_end_clean();
        echo json_encode(['status' => 'error', 'message' => 'Demanda não encontrada ou acesso negado']);
        exit;
    }

    // Busca propostas
    $query = "SELECT 
                p.id,
                pr.nome as prestador_nome,
                pr.foto_perfil,
                p.valor_total,
                p.mensagem,
                p.status,
                p.enviado_em,
                (SELECT AVG(nota) FROM avaliacoes WHERE prestador_id = pr.id) as media_avaliacao
              FROM propostas p
              JOIN prestadores pr ON p.prestador_id = pr.id
              WHERE p.demanda_id = ?
              ORDER BY FIELD(p.status, 'aceita', 'pendente', 'pendente_aprovacao_admin', 'pendente_aceite_prestador') DESC, p.enviado_em DESC";

    $stmt = $pdo->prepare($query);
    $stmt->execute([$demanda_id]);
    $propostas = $stmt->fetchAll(PDO::FETCH_ASSOC);

    $resultado = array_map(function($item) {
        $status_cor = '#f6c23e'; // Amarelo (Pendente)
        if ($item['status'] == 'aceita') $status_cor = '#1cc88a'; // Verde
        if ($item['status'] == 'rejeitada' || $item['status'] == 'rejeitada_admin') $status_cor = '#e74a3b'; // Vermelho
        if ($item['status'] == 'pendente_aprovacao_admin') $status_cor = '#36b9cc'; // Cyan

        $foto_url = ''; 
        if (!empty($item['foto_perfil']) && file_exists($item['foto_perfil'])) {
            $foto_url = 'https://freeflex.com.br/' . $item['foto_perfil'];
        }

        return [
            'id' => $item['id'],
            'prestador' => $item['prestador_nome'],
            'foto_url' => $foto_url,
            'valor' => 'R$ ' . number_format($item['valor_total'], 2, ',', '.'),
            'mensagem' => $item['mensagem'],
            'status' => ucfirst($item['status']),
            'status_cor' => $status_cor,
            'avaliacao' => $item['media_avaliacao'] ? number_format($item['media_avaliacao'], 1) : '-'
        ];
    }, $propostas);

    ob_end_clean();
    echo json_encode(['status' => 'success', 'data' => $resultado]);

} catch (Exception $e) {
    ob_end_clean();
    echo json_encode(['status' => 'error', 'message' => $e->getMessage()]);
}
?>