<?php
session_start();
require_once 'conexao.php';

if (!isset($_SESSION['empresa_id'])) {
    header("Location: login.php");
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $empresa_id = $_SESSION['empresa_id'];
    $prestador_id = intval($_POST['prestador_id']);
    $proposta_id = intval($_POST['proposta_id']);
    $nota = intval($_POST['nota']);
    $comentario = trim($_POST['comentario']);

    if ($nota < 1 || $nota > 5 || empty($comentario)) {
        $_SESSION['erro_avaliacao'] = "Nota ou comentário inválido.";
        header("Location: avaliar_prestador.php?id=$proposta_id");
        exit;
    }

    // Verifica se já existe uma avaliação para esta proposta
    $stmt = $pdo->prepare("SELECT id FROM avaliacoes WHERE proposta_id = ? LIMIT 1");
    $stmt->execute([$proposta_id]);
    if ($stmt->rowCount() > 0) {
        $_SESSION['erro_avaliacao'] = "Esta proposta já foi avaliada.";
        header("Location: painel_empresa.php");
        exit;
    }

    $insert = $pdo->prepare("INSERT INTO avaliacoes (empresa_id, prestador_id, proposta_id, nota, comentario, data_avaliacao)
                             VALUES (?, ?, ?, ?, ?, NOW())");
    $insert->execute([$empresa_id, $prestador_id, $proposta_id, $nota, $comentario]);

    $_SESSION['mensagem_sucesso'] = "Avaliação registrada com sucesso.";
    header("Location: painel_empresa.php");
    exit;
}

header("Location: painel_empresa.php");
exit;