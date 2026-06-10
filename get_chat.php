<?php
require_once 'session_bootstrap.php';
require_once 'conexao.php';

$proposta_id = isset($_GET['proposta_id']) ? intval($_GET['proposta_id']) : 0;
$user_id = 0; // Precisamos saber quem está pedindo para identificar o 'tipo_remetente'
$tipo_usuario_logado = null;

// Determinar usuário logado para classificar remetente/destinatário
freeflex_start_session();
if (isset($_SESSION['empresa_id'])) {
    $user_id = $_SESSION['empresa_id'];
    $tipo_usuario_logado = 'empresa';
} elseif (isset($_SESSION['prestador_id'])) {
    $user_id = $_SESSION['prestador_id'];
    $tipo_usuario_logado = 'prestador';
}

if (!$proposta_id || !$user_id) {
    echo json_encode(['mensagens' => [], 'error' => 'ID da proposta ou usuário inválido.']);
    exit;
}

// Busca mensagens e identifica o nome do remetente
$stmt = $pdo->prepare("
    SELECT
        c.remetente_id,
        c.mensagem,
        c.enviada_em,
        CASE
            -- Verifica se o remetente_id corresponde ao prestador da proposta
            WHEN c.remetente_id = p.prestador_id THEN pr.nome
            -- Verifica se o remetente_id corresponde à empresa da demanda
            WHEN c.remetente_id = d.empresa_id THEN e.nome_fantasia
            ELSE 'Sistema' -- Ou algum fallback
        END as nome_remetente,
        -- Adiciona um campo para identificar se a msg é do usuário logado ou do outro
        CASE
            WHEN c.remetente_id = :user_id THEN 'remetente' -- Usuário logado que fez a requisição
            ELSE 'destinatario' -- O outro participante da conversa
        END as tipo_remetente
    FROM chat c
    JOIN propostas p ON c.proposta_id = p.id
    JOIN demandas d ON p.demanda_id = d.id
    LEFT JOIN prestadores pr ON p.prestador_id = pr.id
    LEFT JOIN empresas e ON d.empresa_id = e.id
    WHERE c.proposta_id = :proposta_id
    ORDER BY c.enviada_em ASC
");
$stmt->execute([':proposta_id' => $proposta_id, ':user_id' => $user_id]);
$mensagens = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Define o tipo de conteúdo como JSON
header('Content-Type: application/json');

// Retorna o JSON com as mensagens
echo json_encode(['mensagens' => $mensagens]); // Encapsula em um objeto
