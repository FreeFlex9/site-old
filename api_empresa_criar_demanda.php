<?php
header('Content-Type: application/json; charset=utf-8');
require_once 'conexao.php';

$input = json_decode(file_get_contents('php://input'), true);

$empresa_id = $input['user_id'] ?? 0;
$servico_id = $input['servico_id'] ?? 0;
$data = $input['data'] ?? '';
$hora_inicio = $input['hora_inicio'] ?? '';
$duracao = $input['duracao'] ?? 0;
$quantidade = $input['quantidade'] ?? 1;
$descricao = $input['descricao'] ?? '';
// Endereço
$cep = $input['cep'] ?? '';
$endereco = $input['endereco'] ?? '';
$numero = $input['numero'] ?? '';
$bairro = $input['bairro'] ?? '';
$cidade = $input['cidade'] ?? '';
$estado = $input['estado'] ?? '';

if (!$empresa_id || !$servico_id || !$data || !$hora_inicio || !$duracao || !$endereco) {
    echo json_encode(['status' => 'error', 'message' => 'Preencha os campos obrigatórios.']);
    exit;
}

// Busca valor hora
$stmt_serv = $pdo->prepare("SELECT valor_hora FROM servicos WHERE id = ?");
$stmt_serv->execute([$servico_id]);
$servico = $stmt_serv->fetch(PDO::FETCH_ASSOC);
$valor_hora = $servico['valor_hora'] ?? 0;

$valor_total = $valor_hora * $duracao * $quantidade;

// Calcula hora fim
$ts_inicio = strtotime("$data $hora_inicio");
$ts_fim = strtotime("+$duracao hours", $ts_inicio);
$hora_fim_db = date('H:i:s', $ts_fim);
$hora_inicio_db = date('H:i:s', $ts_inicio);

$local_formatado = "$endereco, $numero - $bairro, $cidade - $estado";

try {
    $stmt = $pdo->prepare("INSERT INTO demandas (empresa_id, servico_id, data, hora_inicio, hora_fim, local, descricao, valor_total, quantidade_necessaria, quantidade_confirmada, status, criado_em, cep, endereco, numero, bairro, cidade, estado) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, 0, 'aberta', NOW(), ?, ?, ?, ?, ?, ?)");
    $stmt->execute([$empresa_id, $servico_id, $data, $hora_inicio_db, $hora_fim_db, $local_formatado, $descricao, $valor_total, $quantidade, $cep, $endereco, $numero, $bairro, $cidade, $estado]);
    
    echo json_encode(['status' => 'success', 'message' => 'Demanda criada com sucesso!']);
} catch (Exception $e) {
    echo json_encode(['status' => 'error', 'message' => 'Erro ao salvar: ' . $e->getMessage()]);
}
?>