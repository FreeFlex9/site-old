<?php
session_start();
require_once 'conexao.php';
require_once 'autonomia_exclusao.php';

if (!isset($_SESSION['empresa_id'])) {
    header('Location: login.php');
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: minhas_demandas_empresa.php');
    exit;
}

$empresaId = (int) $_SESSION['empresa_id'];
$demandaId = (int) ($_POST['demanda_id'] ?? 0);

if ($demandaId <= 0) {
    $_SESSION['msg_contratacao'] = 'ID de demanda invalido.';
    $_SESSION['msg_contratacao_tipo'] = 'danger';
    header('Location: minhas_demandas_empresa.php');
    exit;
}

try {
    $pdo->beginTransaction();
    $resultado = ff_excluir_demanda_empresa($pdo, $empresaId, $demandaId);
    $pdo->commit();

    $_SESSION['msg_contratacao'] = $resultado['mensagem'];
    $_SESSION['msg_contratacao_tipo'] = $resultado['acao'] === 'cancelada' ? 'warning' : 'success';
} catch (Exception $e) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    $_SESSION['msg_contratacao'] = 'Erro ao processar a demanda: ' . $e->getMessage();
    $_SESSION['msg_contratacao_tipo'] = 'danger';
}

header('Location: minhas_demandas_empresa.php');
exit;
