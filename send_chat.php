<?php
require_once 'conexao.php';

$proposta_id = isset($_POST['proposta_id']) ? intval($_POST['proposta_id']) : 0;
$remetente_id = isset($_POST['remetente_id']) ? intval($_POST['remetente_id']) : 0;
$destinatario_id = isset($_POST['destinatario_id']) ? intval($_POST['destinatario_id']) : 0;
$mensagem = trim($_POST['mensagem'] ?? '');

if ($proposta_id && $remetente_id && $destinatario_id && $mensagem !== '') {
    $stmt = $pdo->prepare("INSERT INTO chat (proposta_id, remetente_id, destinatario_id, mensagem) VALUES (?, ?, ?, ?)");
    $stmt->execute([$proposta_id, $remetente_id, $destinatario_id, $mensagem]);
    echo 'ok';
} else {
    echo 'erro';
}