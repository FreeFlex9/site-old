<?php
session_start();
require_once 'conexao.php';
require_once 'autonomia_exclusao.php';

if (!isset($_SESSION['prestador_id'])) {
    header('Location: login.php');
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: minhas_propostas_prestador.php');
    exit;
}

$prestadorId = (int) $_SESSION['prestador_id'];
$propostaId = (int) ($_POST['proposta_id'] ?? 0);

if ($propostaId <= 0) {
    $_SESSION['msg_erro_proposta'] = 'ID de proposta invalido.';
    header('Location: minhas_propostas_prestador.php');
    exit;
}

try {
    $pdo->beginTransaction();
    $resultado = ff_excluir_proposta_prestador($pdo, $prestadorId, $propostaId);
    $pdo->commit();
    $_SESSION['msg_sucesso_proposta'] = $resultado['mensagem'];
} catch (Exception $e) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    $_SESSION['msg_erro_proposta'] = 'Erro ao excluir proposta: ' . $e->getMessage();
}

header('Location: minhas_propostas_prestador.php');
exit;
