<?php
session_start();
require_once 'conexao.php';

header('Content-Type: application/json'); // Resposta sempre será JSON

// Verifica se o prestador está logado
if (!isset($_SESSION['prestador_id'])) {
    echo json_encode(['success' => false, 'message' => 'Acesso não autorizado. Faça login.']);
    exit;
}
$prestador_id = $_SESSION['prestador_id'];

// Verifica se o ID do documento foi enviado via POST
$doc_id = isset($_POST['doc_id']) ? intval($_POST['doc_id']) : 0;

if ($doc_id <= 0) {
    echo json_encode(['success' => false, 'message' => 'ID do documento inválido.']);
    exit;
}

try {
    $pdo->beginTransaction();

    // Busca o caminho do arquivo para poder deletá-lo do servidor
    $stmt_path = $pdo->prepare("SELECT caminho_arquivo FROM prestador_documentos WHERE id = ? AND prestador_id = ?");
    $stmt_path->execute([$doc_id, $prestador_id]);
    $caminho_arquivo = $stmt_path->fetchColumn();

    if (!$caminho_arquivo) {
        // Documento não encontrado ou não pertence ao prestador
        $pdo->rollBack();
        echo json_encode(['success' => false, 'message' => 'Documento não encontrado ou não pertence a você.']);
        exit;
    }

    // Tenta deletar o registro do banco de dados
    $stmt_delete = $pdo->prepare("DELETE FROM prestador_documentos WHERE id = ? AND prestador_id = ?");
    $deleted = $stmt_delete->execute([$doc_id, $prestador_id]);

    if ($deleted && $stmt_delete->rowCount() > 0) {
        // Se deletou do banco, tenta deletar o arquivo físico
        if (file_exists($caminho_arquivo)) {
            if (!@unlink($caminho_arquivo)) {
                // Não conseguiu deletar o arquivo, mas o registro do DB foi removido.
                // Logar o erro, mas retornar sucesso para a interface.
                error_log("Falha ao remover arquivo físico: $caminho_arquivo (Doc ID: $doc_id, Prestador: $prestador_id)");
            }
        }
        $pdo->commit();
        echo json_encode(['success' => true, 'message' => 'Documento removido com sucesso.']);
    } else {
        // Não conseguiu deletar do banco (talvez já removido?)
        $pdo->rollBack();
        echo json_encode(['success' => false, 'message' => 'Não foi possível remover o documento do banco de dados.']);
    }

} catch (PDOException $e) {
    $pdo->rollBack();
    error_log("Erro PDO ao remover documento: " . $e->getMessage());
    echo json_encode(['success' => false, 'message' => 'Erro no banco de dados ao tentar remover o documento.']);
} catch (Exception $e) {
     $pdo->rollBack();
    error_log("Erro geral ao remover documento: " . $e->getMessage());
    echo json_encode(['success' => false, 'message' => 'Erro inesperado ao tentar remover o documento.']);
}

?>