<?php
session_start();
require_once 'conexao.php';

if (!isset($_SESSION['empresa_id'])) {
    header("Location: login.php");
    exit;
}

$proposta_id = isset($_GET['id']) ? intval($_GET['id']) : 0;

// Busca a proposta e a demanda correspondente
$stmt = $pdo->prepare("SELECT p.demanda_id, d.empresa_id FROM propostas p JOIN demandas d ON d.id = p.demanda_id WHERE p.id = ?");
$stmt->execute([$proposta_id]);
$dados = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$dados || $dados['empresa_id'] != $_SESSION['empresa_id']) {
    echo "Acesso negado.";
    exit;
}

// Atualiza status da proposta para rejeitada
$pdo->prepare("UPDATE propostas SET status = 'rejeitada' WHERE id = ?")->execute([$proposta_id]);

header("Location: ver_propostas.php?demanda_id={$dados['demanda_id']}");
exit;