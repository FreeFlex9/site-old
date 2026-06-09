<?php
require_once 'conexao.php'; // Se precisar de algo da conexão, mas geralmente não precisa para geocoding puro

header('Content-Type: application/json'); // Define tipo de resposta

// --- Função de Geocodificação (Copie daqui ou inclua de um arquivo comum) ---
function obterCoordenadasPorEndereco($endereco, $numero, $cidade, $estado, $cep) {
    $apiKey = 'SUA_CHAVE_OPENCAGE_VALIDA'; // <-- COLOQUE SUA CHAVE AQUI
    $enderecoCompleto = urlencode("$endereco, $numero, $cidade, $estado, $cep, Brazil");
    $url = "https://api.opencagedata.com/geocode/v1/json?q={$enderecoCompleto}&key={$apiKey}&language=pt&countrycode=br&limit=1";

    $lat = null;
    $lon = null;

    try {
        // Configura contexto para timeout e ignorar erros SSL (use com cautela)
         $context = stream_context_create([
            'http' => ['timeout' => 5], // Timeout de 5 segundos
            'ssl' => ['verify_peer' => false, 'verify_peer_name' => false] // Ignora erros SSL (NÃO recomendado em produção final sem entender os riscos)
         ]);

        $responseJson = @file_get_contents($url, false, $context); // Usa contexto

        if ($responseJson === false) {
             $error = error_get_last();
             $http_status = $http_response_header[0] ?? 'N/A';
             error_log("OpenCage API Error AJAX: HTTP Status: {$http_status}. PHP Error: " . ($error['message'] ?? 'Unknown error') . " para URL: " . $url);
              if (isset($http_response_header)) {
                  if (strpos($http_response_header[0], '401') !== false) return ['lat' => null, 'lon' => null, 'erro' => 'Chave da API OpenCage inválida ou não autorizada.'];
                  if (strpos($http_response_header[0], '402') !== false) return ['lat' => null, 'lon' => null, 'erro' => 'Limite de requisições da API OpenCage atingido.'];
              }
             return ['lat' => null, 'lon' => null, 'erro' => 'Não foi possível conectar à API de geocodificação. Verifique a conexão ou a chave da API.'];
        }

        $responseData = json_decode($responseJson, true);

        if ($responseData && $responseData['status']['code'] == 200 && !empty($responseData['results'])) {
            $geometry = $responseData['results'][0]['geometry'];
            $lat = $geometry['lat'] ?? null;
            $lon = $geometry['lng'] ?? null; // OpenCage usa 'lng'
            return ['lat' => $lat, 'lon' => $lon, 'erro' => null];
        } elseif ($responseData && $responseData['status']['code'] != 200) {
            error_log("OpenCage API Error AJAX: Code: " . $responseData['status']['code'] . " Message: " . $responseData['status']['message']);
            return ['lat' => null, 'lon' => null, 'erro' => 'API OpenCage retornou erro: ' . $responseData['status']['message']];
        } else {
             return ['lat' => null, 'lon' => null, 'erro' => 'Endereço não encontrado ou resposta inválida da API.'];
        }
    } catch (Exception $e) {
         error_log("Exception ao chamar OpenCage API AJAX: " . $e->getMessage());
         return ['lat' => null, 'lon' => null, 'erro' => 'Exceção ao processar geocodificação: ' . $e->getMessage()];
    }
}
// --- Fim Função Geocodificação ---


// Verifica a ação solicitada
$action = $_POST['action'] ?? '';

if ($action === 'get_coords') {
    $endereco = trim($_POST['endereco'] ?? '');
    $numero = trim($_POST['numero'] ?? '');
    $cidade = trim($_POST['cidade'] ?? '');
    $estado = trim($_POST['estado'] ?? '');
    $cep = trim($_POST['cep'] ?? '');

    if (empty($endereco) || empty($numero) || empty($cidade) || empty($estado) || empty($cep)) {
        echo json_encode(['success' => false, 'error' => 'Dados de endereço incompletos.']);
        exit;
    }

    $coords = obterCoordenadasPorEndereco($endereco, $numero, $cidade, $estado, $cep);

    if ($coords['erro']) {
        echo json_encode(['success' => false, 'error' => $coords['erro']]);
    } else {
        echo json_encode(['success' => true, 'lat' => $coords['lat'], 'lon' => $coords['lon']]);
    }
    exit;
}

// Ação não reconhecida
echo json_encode(['success' => false, 'error' => 'Ação inválida.']);
exit;
?>