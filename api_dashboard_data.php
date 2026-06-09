<?php
ob_start();
ini_set('display_errors', 0);
error_reporting(0);

header('Content-Type: application/json; charset=utf-8');
header("Access-Control-Allow-Origin: *");

require_once 'conexao.php';

$user_id = $_GET['user_id'] ?? 0;
$tipo = $_GET['tipo'] ?? '';

if (!$user_id || !$tipo) {
    ob_end_clean();
    echo json_encode(['error' => 'Parâmetros inválidos']);
    exit;
}

$dados = [];

try {
    if ($tipo === 'empresa') {
        // Contadores Empresa
        $stmt1 = $pdo->prepare("SELECT COUNT(*) FROM demandas WHERE empresa_id = ? AND status = 'aberta'");
        $stmt1->execute([$user_id]);
        $dados['demandas_abertas'] = $stmt1->fetchColumn();

        $stmt2 = $pdo->prepare("SELECT COUNT(*) FROM demandas WHERE empresa_id = ? AND status = 'agendada'");
        $stmt2->execute([$user_id]);
        $dados['servicos_agendados'] = $stmt2->fetchColumn();

        $stmt3 = $pdo->prepare("SELECT COUNT(DISTINCT p.id) FROM propostas p JOIN demandas d ON p.demanda_id = d.id WHERE d.empresa_id = ? AND p.status = 'pendente'");
        $stmt3->execute([$user_id]);
        $dados['propostas_pendentes'] = $stmt3->fetchColumn();
        
        $stmt4 = $pdo->prepare("SELECT d.id, s.nome as servico, d.data, d.status FROM demandas d JOIN servicos s ON d.servico_id = s.id WHERE d.empresa_id = ? ORDER BY d.data DESC LIMIT 5");
        $stmt4->execute([$user_id]);
        $dados['lista_recente'] = $stmt4->fetchAll(PDO::FETCH_ASSOC);

    } elseif ($tipo === 'prestador') {
        // Contadores Prestador
        $stmt1 = $pdo->prepare("SELECT COUNT(*) FROM propostas WHERE prestador_id = ? AND status = 'aceita'");
        $stmt1->execute([$user_id]);
        $dados['servicos_agendados'] = $stmt1->fetchColumn();

        $stmt2 = $pdo->prepare("SELECT COUNT(*) FROM propostas WHERE prestador_id = ? AND status = 'pendente'");
        $stmt2->execute([$user_id]);
        $dados['propostas_enviadas'] = $stmt2->fetchColumn();
        
        $stmt3 = $pdo->prepare("SELECT AVG(nota) FROM avaliacoes WHERE prestador_id = ?");
        $stmt3->execute([$user_id]);
        $media = $stmt3->fetchColumn();
        $dados['media_avaliacao'] = $media ? number_format($media, 1) : 'N/A';

        // ADICIONADO: Filtro de hora na lista de próximos serviços
        $stmt4 = $pdo->prepare("SELECT p.id, s.nome as servico, d.data, d.hora_inicio, e.nome_fantasia as empresa FROM propostas p JOIN demandas d ON p.demanda_id = d.id JOIN servicos s ON d.servico_id = s.id JOIN empresas e ON d.empresa_id = e.id WHERE p.prestador_id = ? AND p.status = 'aceita' AND CONCAT(d.data, ' ', d.hora_inicio) >= NOW() ORDER BY d.data ASC LIMIT 5");
        $stmt4->execute([$user_id]);
        $dados['lista_recente'] = $stmt4->fetchAll(PDO::FETCH_ASSOC);
    }
} catch (Exception $e) {
    // Retorna erro silencioso ou zeros
    $dados = ['error' => $e->getMessage()];
}

ob_end_clean();
echo json_encode($dados);
?>