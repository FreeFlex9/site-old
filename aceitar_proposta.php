<?php
session_start();
require_once 'conexao.php';

// Verifica se a empresa está logada
if (!isset($_SESSION['empresa_id'])) {
    // Adiciona mensagem de erro e redireciona
    $_SESSION['erro_login'] = "Faça login para acessar esta página.";
    header("Location: login.php");
    exit;
}

$proposta_id = isset($_GET['id']) ? intval($_GET['id']) : 0;

// Verifica se o ID da proposta é válido
if ($proposta_id <= 0) {
    $_SESSION['erro_proposta'] = "ID de proposta inválido.";
    header("Location: ver_propostas.php"); // Redireciona para a lista geral
    exit;
}

// Busca a proposta e a demanda correspondente para verificar a propriedade
$stmt = $pdo->prepare("SELECT p.demanda_id, d.empresa_id, p.status as status_proposta FROM propostas p JOIN demandas d ON d.id = p.demanda_id WHERE p.id = ?");
$stmt->execute([$proposta_id]);
$dados = $stmt->fetch(PDO::FETCH_ASSOC);

// Verifica se a proposta foi encontrada
if (!$dados) {
    $_SESSION['erro_proposta'] = "Proposta não encontrada.";
    header("Location: ver_propostas.php"); // Redireciona para a lista geral
    exit;
}

// Verifica se a proposta pertence à empresa logada
if ($dados['empresa_id'] != $_SESSION['empresa_id']) {
    $_SESSION['erro_proposta'] = "Acesso negado. Esta proposta não pertence à sua empresa.";
    header("Location: ver_propostas.php"); // Redireciona para a lista geral
    exit;
}

// Verifica se a proposta está com o status 'pendente' para poder ser aceita
if ($dados['status_proposta'] !== 'pendente') {
    $_SESSION['erro_proposta'] = "Esta proposta não pode ser aceita (Status atual: " . htmlspecialchars($dados['status_proposta']) . ").";
    // Redireciona para a página específica da demanda para ver o status atual
    header("Location: ver_propostas.php?demanda_id={$dados['demanda_id']}");
    exit;
}

// Se todas as verificações passaram, atualiza o status da proposta
try {
    $update = $pdo->prepare("UPDATE propostas SET status = 'pendente_aprovacao_admin' WHERE id = ?");
    $update->execute([$proposta_id]);

    // Verifica se a atualização foi bem-sucedida
    if ($update->rowCount() > 0) {
        $_SESSION['mensagem_sucesso'] = "Proposta pré-aceita. Aguardando aprovação do administrador.";
    } else {
        // Embora improvável se as verificações passaram, é bom ter um fallback
        $_SESSION['erro_proposta'] = "Não foi possível atualizar o status da proposta.";
    }

} catch (PDOException $e) {
    // Log do erro ou tratamento mais robusto seria ideal aqui
    error_log("Erro ao atualizar proposta: " . $e->getMessage());
    $_SESSION['erro_proposta'] = "Ocorreu um erro no banco de dados ao tentar aceitar a proposta.";
}

// Redireciona de volta para a lista de propostas da demanda específica
header("Location: ver_propostas.php?demanda_id={$dados['demanda_id']}");
exit;
?>