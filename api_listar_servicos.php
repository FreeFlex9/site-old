<?php
header('Content-Type: application/json; charset=utf-8');
require_once 'conexao.php';

$stmt = $pdo->query("SELECT id, nome, valor_hora FROM servicos ORDER BY nome ASC");
$servicos = $stmt->fetchAll(PDO::FETCH_ASSOC);

echo json_encode(['status' => 'success', 'data' => $servicos]);
?>