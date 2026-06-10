<?php
session_start();
require_once 'conexao.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $token = trim($_POST['token'] ?? '');
    $tipo_usuario = trim($_POST['tipo_usuario'] ?? '');
    $nova_senha = $_POST['nova_senha'] ?? '';
    $confirmar_nova_senha = $_POST['confirmar_nova_senha'] ?? '';

    $_SESSION['status_redefinicao'] = "erro"; // Default

    if (empty($token) || empty($tipo_usuario) || !in_array($tipo_usuario, ['prestador', 'empresa'])) {
        $_SESSION['mensagem_redefinicao'] = "Dados inválidos para redefinição.";
        header("Location: redefinir_senha.php?token=$token&tipo=$tipo_usuario");
        exit;
    }

    if (empty($nova_senha) || strlen($nova_senha) < 6) {
        $_SESSION['mensagem_redefinicao'] = "A nova senha deve ter pelo menos 6 caracteres.";
         header("Location: redefinir_senha.php?token=$token&tipo=$tipo_usuario");
        exit;
    }

    if ($nova_senha !== $confirmar_nova_senha) {
        $_SESSION['mensagem_redefinicao'] = "As senhas não coincidem.";
        header("Location: redefinir_senha.php?token=$token&tipo=$tipo_usuario");
        exit;
    }

    $tabela = ($tipo_usuario === 'prestador') ? 'prestadores' : 'empresas';
    
    // Verificar o token novamente
    $stmt = $pdo->prepare("SELECT id FROM $tabela WHERE reset_token = ? AND reset_token_expires_at > NOW()");
    $stmt->execute([$token]);
    $usuario = $stmt->fetch(PDO::FETCH_ASSOC);

    if ($usuario) {
        $nova_senha_hash = password_hash($nova_senha, PASSWORD_DEFAULT);
        
        // Atualizar senha e invalidar token
        $stmt_update = $pdo->prepare("UPDATE $tabela SET senha = ?, reset_token = NULL, reset_token_expires_at = NULL WHERE id = ?");
        if ($stmt_update->execute([$nova_senha_hash, $usuario['id']])) {
            $_SESSION['sucesso_redefinicao'] = "Senha redefinida com sucesso! Você já pode fazer login com sua nova senha.";
            header("Location: login.php");
            exit;
        } else {
            $_SESSION['mensagem_redefinicao'] = "Erro ao atualizar a senha. Tente novamente.";
        }
    } else {
        $_SESSION['mensagem_redefinicao'] = "Token inválido, expirado ou já utilizado. Solicite um novo link.";
    }
} else {
    $_SESSION['mensagem_redefinicao'] = "Requisição inválida.";
}

// Se chegou aqui, algo deu errado, redireciona de volta para redefinir_senha com a mensagem de erro.
$redirect_url = "redefinir_senha.php";
if (!empty($token) && !empty($tipo_usuario)) {
    $redirect_url .= "?token=$token&tipo=$tipo_usuario";
}
header("Location: $redirect_url");
exit;
?>