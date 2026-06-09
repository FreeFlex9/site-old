<?php
// ajax_validar_cpf.php
// Não precisa de session_start ou conexao.php para esta validação específica

header('Content-Type: application/json');
ini_set('display_errors', 0); // Desabilitar em produção, mas útil para debug se houver erros não capturados
error_reporting(0); // Mesma razão acima

// --- Função para validar CPF via API (copiada/adaptada de processa_cadastro_prestador.php) ---
function validarCPFExterno($cpf) {
    // Remove caracteres não numéricos
    $cpf_numerico = preg_replace('/[^0-9]/', '', $cpf);
    if (empty($cpf_numerico)) {
        return ['valido' => false, 'mensagem' => 'CPF não fornecido para validação.'];
    }

    $url = "https://scpa-backend.saude.gov.br/public/scpa-usuario/validacao-cpf/" . $cpf_numerico;
    $response_data = ['valido' => false, 'mensagem' => 'Erro desconhecido na validação do CPF.']; // Default

    if (function_exists('curl_init')) {
        $ch = curl_init();
        curl_setopt($ch, CURLOPT_URL, $url);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, 1);
        curl_setopt($ch, CURLOPT_TIMEOUT, 10); 
        curl_setopt($ch, CURLOPT_USERAGENT, 'FreeFlex CPF Validator/1.0 (Frontend AJAX)');
        // Em alguns ambientes, pode ser necessário descomentar as linhas abaixo para SSL, mas use com cautela:
        // curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
        // curl_setopt($ch, CURLOPT_SSL_VERIFYHOST, false);
        $response_body = curl_exec($ch);
        $http_code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $curl_error = curl_error($ch);
        curl_close($ch);

        if ($curl_error) {
            error_log("Erro cURL ao validar CPF AJAX ($cpf_numerico): " . $curl_error);
            $response_data = ['valido' => false, 'mensagem' => 'Erro de comunicação com o serviço de validação de CPF (cURL). Tente novamente.'];
        } elseif ($http_code == 200) {
            if (trim(strtolower($response_body)) === 'true') {
                $response_data = ['valido' => true, 'mensagem' => 'CPF válido.'];
            } else {
                $decoded_response = json_decode($response_body, true);
                if (is_array($decoded_response) && isset($decoded_response[0]['error']) && $decoded_response[0]['error'] === 'cpf-nao-encotrado-receita-federal') {
                    $response_data = ['valido' => false, 'mensagem' => 'CPF não encontrado na base da Receita Federal. Verifique o número digitado.'];
                } else {
                    error_log("Resposta inesperada da API de CPF AJAX para $cpf_numerico (HTTP $http_code): $response_body");
                    $response_data = ['valido' => false, 'mensagem' => 'Resposta inesperada do serviço de validação de CPF. Tente novamente.'];
                }
            }
        } else {
            error_log("Erro HTTP $http_code ao validar CPF AJAX $cpf_numerico: $response_body");
            $response_data = ['valido' => false, 'mensagem' => "Serviço de validação de CPF retornou erro HTTP $http_code. Tente novamente mais tarde."];
        }
    } else {
        // Fallback para file_get_contents (menos robusto para erros e timeouts)
        $opts = [
            "http" => [
                "method" => "GET",
                "timeout" => 10,
                "header" => "User-Agent: FreeFlex CPF Validator/1.0 (Frontend AJAX)\r\n"
            ],
            // "ssl" => [ "verify_peer" => false, "verify_peer_name" => false ] // Considere os riscos
        ];
        $context = stream_context_create($opts);
        $response_body = @file_get_contents($url, false, $context);
        
        // Obter código HTTP de file_get_contents é um pouco mais complexo
        $http_code_fgc = 0;
        if (isset($http_response_header) && is_array($http_response_header) && count($http_response_header) > 0) {
            if (preg_match('/HTTP\\/\\d\\.\\d\\s(\\d+)/', $http_response_header[0], $matches)) {
                $http_code_fgc = intval($matches[1]);
            }
        }

        if ($response_body === false) {
            $last_error = error_get_last();
            $error_message_fgc = $last_error ? $last_error['message'] : 'Erro desconhecido';
            error_log("Erro file_get_contents ao validar CPF AJAX ($cpf_numerico). URL: $url. Erro PHP: $error_message_fgc");
            $response_data = ['valido' => false, 'mensagem' => 'Erro de comunicação com o serviço de validação de CPF (fgc). Tente novamente.'];
        } elseif ($http_code_fgc == 200) {
             if (trim(strtolower($response_body)) === 'true') {
                $response_data = ['valido' => true, 'mensagem' => 'CPF válido.'];
            } else {
                $decoded_response = json_decode($response_body, true);
                if (is_array($decoded_response) && isset($decoded_response[0]['error']) && $decoded_response[0]['error'] === 'cpf-nao-encotrado-receita-federal') {
                    $response_data = ['valido' => false, 'mensagem' => 'CPF não encontrado na base da Receita Federal. Verifique o número digitado.'];
                } else {
                    error_log("Resposta inesperada da API de CPF AJAX para $cpf_numerico (HTTP $http_code_fgc com fgc): $response_body");
                    $response_data = ['valido' => false, 'mensagem' => 'Resposta inesperada do serviço de validação de CPF. Tente novamente.'];
                }
            }
        } else {
             error_log("Erro HTTP $http_code_fgc (com fgc) ao validar CPF AJAX $cpf_numerico: $response_body");
             $response_data = ['valido' => false, 'mensagem' => "Serviço de validação de CPF retornou erro HTTP $http_code_fgc. Tente novamente mais tarde."];
        }
    }
    return $response_data;
}

$cpf_input = trim($_POST['cpf'] ?? '');

if (empty($cpf_input)) {
    echo json_encode(['valido' => false, 'mensagem' => 'CPF não fornecido.']);
    exit;
}

$resultado_validacao = validarCPFExterno($cpf_input);
echo json_encode($resultado_validacao);
exit;
?>