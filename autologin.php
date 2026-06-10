<?php
require_once 'session_bootstrap.php';
freeflex_start_session();
require_once 'conexao.php'; // Garante que configurações de sessão/banco sejam carregadas

// Recebe parâmetros da URL
$id = isset($_GET['id']) ? intval($_GET['id']) : 0;
$tipo = isset($_GET['tipo']) ? trim($_GET['tipo']) : ''; // 'empresa' ou 'prestador'
$redirect = isset($_GET['redirect']) ? trim($_GET['redirect']) : 'index.php';

// Validação básica
if ($id > 0 && ($tipo === 'empresa' || $tipo === 'prestador')) {
    
    // Regenera o ID da sessão para segurança básica
    session_regenerate_id(true);

    if ($tipo === 'empresa') {
        // Busca dados mínimos da empresa para popular a sessão
        $stmt = $pdo->prepare("SELECT nome_fantasia FROM empresas WHERE id = ? LIMIT 1");
        $stmt->execute([$id]);
        $empresa = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if ($empresa) {
            $_SESSION['empresa_id'] = $id;
            $_SESSION['empresa_nome'] = $empresa['nome_fantasia'];
        }
    } elseif ($tipo === 'prestador') {
        // Busca dados mínimos do prestador
        $stmt = $pdo->prepare("SELECT nome FROM prestadores WHERE id = ? LIMIT 1");
        $stmt->execute([$id]);
        $prestador = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if ($prestador) {
            $_SESSION['prestador_id'] = $id;
            $_SESSION['prestador_nome'] = $prestador['nome'];
        }
    }
}

// Garante que o redirect não seja vazio ou malicioso (básico)
if (empty($redirect)) {
    $redirect = 'index.php';
}

// Redireciona para a página solicitada
header("Location: " . $redirect);
exit;
?>
