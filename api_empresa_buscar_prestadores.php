<?php
ob_start();
ini_set('display_errors', 0);
error_reporting(0);

header('Content-Type: application/json; charset=utf-8');
header("Access-Control-Allow-Origin: *");
header("Access-Control-Allow-Methods: GET, POST, OPTIONS");
header("Access-Control-Allow-Headers: Content-Type");

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit;
}

require_once 'conexao.php';

$empresa_id = $_GET['user_id'] ?? 0;
$servico_id = $_GET['servico_id'] ?? 0;
$nome = $_GET['nome'] ?? '';

if (!$empresa_id) {
    ob_end_clean();
    echo json_encode(['status' => 'error', 'message' => 'ID não fornecido']);
    exit;
}

try {
    // Buscar coordenadas da empresa
    $stmt_empresa = $pdo->prepare("SELECT latitude, longitude FROM empresas WHERE id = ?");
    $stmt_empresa->execute([$empresa_id]);
    $empresa = $stmt_empresa->fetch(PDO::FETCH_ASSOC);
    $empresa_lat = $empresa['latitude'] ?? null;
    $empresa_lon = $empresa['longitude'] ?? null;
    
    // Função Haversine
    function haversineGreatCircleDistance($latitudeFrom, $longitudeFrom, $latitudeTo, $longitudeTo, $earthRadius = 6371) {
        if ($latitudeFrom === null || $longitudeFrom === null || $latitudeTo === null || $longitudeTo === null) {
            return null;
        }
        $latFrom = deg2rad($latitudeFrom);
        $lonFrom = deg2rad($longitudeFrom);
        $latTo = deg2rad($latitudeTo);
        $lonTo = deg2rad($longitudeTo);
        $latDelta = $latTo - $latFrom;
        $lonDelta = $lonTo - $lonFrom;
        $angle = 2 * asin(sqrt(pow(sin($latDelta / 2), 2) +
            cos($latFrom) * cos($latTo) * pow(sin($lonDelta / 2), 2)));
        return $angle * $earthRadius;
    }
    
    // Query base
    $query = "SELECT
                pr.id, pr.nome, pr.foto_perfil, pr.latitude, pr.longitude,
                AVG(av.nota) as media_avaliacoes,
                COUNT(DISTINCT av.id) as total_avaliacoes,
                GROUP_CONCAT(DISTINCT s.nome SEPARATOR ', ') as servicos_prestados
              FROM prestadores pr
              LEFT JOIN user_servicos us ON us.prestador_id = pr.id
              LEFT JOIN servicos s ON us.servico_id = s.id
              LEFT JOIN avaliacoes av ON av.prestador_id = pr.id
              WHERE pr.ativo = 1 AND pr.status_aprovacao = 'aprovado'";
    
    $params = [];
    
    if ($servico_id > 0) {
        $query .= " AND pr.id IN (SELECT prestador_id FROM user_servicos WHERE servico_id = ?)";
        $params[] = $servico_id;
    }
    
    if (!empty($nome)) {
        $query .= " AND pr.nome LIKE ?";
        $params[] = '%' . $nome . '%';
    }
    
    $query .= " GROUP BY pr.id ORDER BY pr.nome ASC LIMIT 50";
    
    $stmt = $pdo->prepare($query);
    $stmt->execute($params);
    $prestadores = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    // Processar resultados
    $resultado = [];
    foreach ($prestadores as $p) {
        $foto_url = '';
        if (!empty($p['foto_perfil']) && file_exists($p['foto_perfil'])) {
            $foto_url = 'https://freeflex.com.br/' . $p['foto_perfil'];
        }
        
        $distancia = '';
        if ($empresa_lat && $empresa_lon && $p['latitude'] && $p['longitude']) {
            $dist_km = haversineGreatCircleDistance($empresa_lat, $empresa_lon, $p['latitude'], $p['longitude']);
            if ($dist_km !== null) {
                $distancia = number_format($dist_km, 1, ',', '.') . ' km';
            }
        }
        
        $resultado[] = [
            'id' => $p['id'],
            'nome' => $p['nome'],
            'foto_url' => $foto_url,
            'media_avaliacoes' => $p['media_avaliacoes'] ? (float)$p['media_avaliacoes'] : 0,
            'total_avaliacoes' => (int)$p['total_avaliacoes'],
            'servicos_prestados' => $p['servicos_prestados'] ?: '',
            'distancia' => $distancia
        ];
    }
    
    ob_end_clean();
    echo json_encode(['status' => 'success', 'data' => $resultado]);

} catch (Exception $e) {
    ob_end_clean();
    echo json_encode(['status' => 'error', 'message' => $e->getMessage()]);
}
?>


ob_start();
ini_set('display_errors', 0);
error_reporting(0);

header('Content-Type: application/json; charset=utf-8');
header("Access-Control-Allow-Origin: *");
header("Access-Control-Allow-Methods: GET, POST, OPTIONS");
header("Access-Control-Allow-Headers: Content-Type");

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit;
}

require_once 'conexao.php';

$empresa_id = $_GET['user_id'] ?? 0;
$servico_id = $_GET['servico_id'] ?? 0;
$nome = $_GET['nome'] ?? '';

if (!$empresa_id) {
    ob_end_clean();
    echo json_encode(['status' => 'error', 'message' => 'ID não fornecido']);
    exit;
}

try {
    // Buscar coordenadas da empresa
    $stmt_empresa = $pdo->prepare("SELECT latitude, longitude FROM empresas WHERE id = ?");
    $stmt_empresa->execute([$empresa_id]);
    $empresa = $stmt_empresa->fetch(PDO::FETCH_ASSOC);
    $empresa_lat = $empresa['latitude'] ?? null;
    $empresa_lon = $empresa['longitude'] ?? null;
    
    // Função Haversine
    function haversineGreatCircleDistance($latitudeFrom, $longitudeFrom, $latitudeTo, $longitudeTo, $earthRadius = 6371) {
        if ($latitudeFrom === null || $longitudeFrom === null || $latitudeTo === null || $longitudeTo === null) {
            return null;
        }
        $latFrom = deg2rad($latitudeFrom);
        $lonFrom = deg2rad($longitudeFrom);
        $latTo = deg2rad($latitudeTo);
        $lonTo = deg2rad($longitudeTo);
        $latDelta = $latTo - $latFrom;
        $lonDelta = $lonTo - $lonFrom;
        $angle = 2 * asin(sqrt(pow(sin($latDelta / 2), 2) +
            cos($latFrom) * cos($latTo) * pow(sin($lonDelta / 2), 2)));
        return $angle * $earthRadius;
    }
    
    // Query base
    $query = "SELECT
                pr.id, pr.nome, pr.foto_perfil, pr.latitude, pr.longitude,
                AVG(av.nota) as media_avaliacoes,
                COUNT(DISTINCT av.id) as total_avaliacoes,
                GROUP_CONCAT(DISTINCT s.nome SEPARATOR ', ') as servicos_prestados
              FROM prestadores pr
              LEFT JOIN user_servicos us ON us.prestador_id = pr.id
              LEFT JOIN servicos s ON us.servico_id = s.id
              LEFT JOIN avaliacoes av ON av.prestador_id = pr.id
              WHERE pr.ativo = 1 AND pr.status_aprovacao = 'aprovado'";
    
    $params = [];
    
    if ($servico_id > 0) {
        $query .= " AND pr.id IN (SELECT prestador_id FROM user_servicos WHERE servico_id = ?)";
        $params[] = $servico_id;
    }
    
    if (!empty($nome)) {
        $query .= " AND pr.nome LIKE ?";
        $params[] = '%' . $nome . '%';
    }
    
    $query .= " GROUP BY pr.id ORDER BY pr.nome ASC LIMIT 50";
    
    $stmt = $pdo->prepare($query);
    $stmt->execute($params);
    $prestadores = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    // Processar resultados
    $resultado = [];
    foreach ($prestadores as $p) {
        $foto_url = '';
        if (!empty($p['foto_perfil']) && file_exists($p['foto_perfil'])) {
            $foto_url = 'https://freeflex.com.br/' . $p['foto_perfil'];
        }
        
        $distancia = '';
        if ($empresa_lat && $empresa_lon && $p['latitude'] && $p['longitude']) {
            $dist_km = haversineGreatCircleDistance($empresa_lat, $empresa_lon, $p['latitude'], $p['longitude']);
            if ($dist_km !== null) {
                $distancia = number_format($dist_km, 1, ',', '.') . ' km';
            }
        }
        
        $resultado[] = [
            'id' => $p['id'],
            'nome' => $p['nome'],
            'foto_url' => $foto_url,
            'media_avaliacoes' => $p['media_avaliacoes'] ? (float)$p['media_avaliacoes'] : 0,
            'total_avaliacoes' => (int)$p['total_avaliacoes'],
            'servicos_prestados' => $p['servicos_prestados'] ?: '',
            'distancia' => $distancia
        ];
    }
    
    ob_end_clean();
    echo json_encode(['status' => 'success', 'data' => $resultado]);

} catch (Exception $e) {
    ob_end_clean();
    echo json_encode(['status' => 'error', 'message' => $e->getMessage()]);
}
?>





