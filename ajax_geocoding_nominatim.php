<?php
require_once 'conexao.php'; // Apenas para consistência, pode não ser necessário aqui

// --- Função para Obter Coordenadas via Nominatim (OpenStreetMap) ---
// !! IMPORTANTE: Altere o User-Agent para refletir sua aplicação real !!
function get_coordinates_from_address($street, $number, $city, $state) {
    $addressQuery = trim($street) . ", " . trim($number) . ", " . trim($city) . ", " . trim($state) . ", Brazil";
    $url = "https://nominatim.openstreetmap.org/search?format=json&q=" . urlencode($addressQuery) . "&limit=1&countrycodes=br";

    // Cabeçalho User-Agent OBRIGATÓRIO para Nominatim
    $userAgent = 'FreeFlexApp/1.0 (luispessoa18@gmail.com)'; // <<< SEU EMAIL AQUI
    $opts = [
        'http' => [
            'header' => "User-Agent: " . $userAgent . "\r\n",
             'timeout' => 5 // Timeout de 5 segundos
        ]
    ];
    $context = stream_context_create($opts);
    $response = @file_get_contents($url, false, $context);

    if ($response === FALSE) {
        error_log("Nominatim API request failed via AJAX. URL: " . $url . " UserAgent: " . $userAgent);
        if (isset($http_response_header)) { error_log("Nominatim HTTP Status: " . $http_response_header[0]); }
        return ['lat' => null, 'lon' => null, 'error' => 'Falha ao conectar com a API de geocodificação.'];
    }
    $data = json_decode($response, true);
    if ($data && !empty($data) && isset($data[0]['lat']) && isset($data[0]['lon'])) {
        return ['lat' => (float)$data[0]['lat'], 'lon' => (float)$data[0]['lon'], 'error' => null];
    } else {
        error_log("Nominatim Geocoding failed or returned empty/invalid via AJAX for address: " . $addressQuery . " Response: " . $response);
        return ['lat' => null, 'lon' => null, 'error' => 'Endereço não encontrado ou resposta inválida da API.'];
    }
}
// --- Fim da Função ---

header('Content-Type: application/json');

$street = $_POST['endereco'] ?? '';
$number = $_POST['numero'] ?? '';
$city   = $_POST['cidade'] ?? '';
$state  = $_POST['estado'] ?? '';

if (empty($street) || empty($number) || empty($city) || empty($state)) {
    echo json_encode(['lat' => null, 'lon' => null, 'error' => 'Endereço incompleto para buscar coordenadas.']);
    exit;
}

$coords = get_coordinates_from_address($street, $number, $city, $state);

echo json_encode($coords);
?>