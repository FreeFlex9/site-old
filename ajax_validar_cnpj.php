<?php
// ajax_validar_cnpj.php
header('Content-Type: application/json');
ini_set('display_errors', 0); // Em produção, erros devem ser logados, não exibidos.
error_reporting(0);

function validarCNPJExterno($cnpj) {
    $cnpj_numerico = preg_replace('/[^0-9]/', '', $cnpj);
    if (strlen($cnpj_numerico) !== 14) {
        return ['valido' => false, 'mensagem' => 'CNPJ deve ter 14 dígitos.', 'dados' => null];
    }

    $url = "https://open.cnpja.com/office/" . $cnpj_numerico;
    $response_data = ['valido' => false, 'mensagem' => 'Erro desconhecido na validação do CNPJ.', 'dados' => null];

    if (function_exists('curl_init')) {
        $ch = curl_init();
        curl_setopt($ch, CURLOPT_URL, $url);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, 1);
        curl_setopt($ch, CURLOPT_TIMEOUT, 15); // Timeout aumentado para APIs externas
        curl_setopt($ch, CURLOPT_USERAGENT, 'FreeFlex CNPJ Validator/1.0');
        // Para HTTPS, pode ser necessário desabilitar verificação SSL em alguns ambientes (NÃO RECOMENDADO PARA PRODUÇÃO SEM ENTENDER OS RISCOS)
        // curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
        // curl_setopt($ch, CURLOPT_SSL_VERIFYHOST, false);
        $response_body = curl_exec($ch);
        $http_code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $curl_error = curl_error($ch);
        curl_close($ch);

        if ($curl_error) {
            error_log("Erro cURL ao validar CNPJ AJAX ($cnpj_numerico): " . $curl_error);
            $response_data = ['valido' => false, 'mensagem' => 'Erro de comunicação com o serviço de validação de CNPJ (cURL). Tente novamente.', 'dados' => null];
        } elseif ($http_code == 200) {
            $data = json_decode($response_body, true);
            if ($data && isset($data['status']['text'])) {
                if (strtolower($data['status']['text']) === 'ativa') {
                    $response_data = [
                        'valido' => true,
                        'mensagem' => 'CNPJ Válido e Ativo.',
                        'dados' => [
                            'nome_fantasia' => $data['alias'] ?? ($data['company']['name'] ?? ''),
                            'razao_social' => $data['company']['name'] ?? '',
                            'situacao' => $data['status']['text'],
                            // Poderia adicionar mais dados aqui se necessário, como endereço
                            'logradouro' => $data['address']['street'] ?? '',
                            'numero' => $data['address']['number'] ?? '',
                            'bairro' => $data['address']['district'] ?? '',
                            'cidade' => $data['address']['city'] ?? '',
                            'estado' => $data['address']['state'] ?? '',
                            'cep' => $data['address']['zip'] ?? ''
                        ]
                    ];
                } else {
                    $response_data = ['valido' => false, 'mensagem' => 'CNPJ Encontrado, mas não está Ativo (Situação: ' . htmlspecialchars($data['status']['text']) . ').', 'dados' => null];
                }
            } else {
                error_log("Resposta JSON inválida ou incompleta da API CNPJJa para $cnpj_numerico (HTTP $http_code): $response_body");
                $response_data = ['valido' => false, 'mensagem' => 'Resposta inválida do serviço de validação de CNPJ.', 'dados' => null];
            }
        } elseif ($http_code == 404) {
            $response_data = ['valido' => false, 'mensagem' => 'CNPJ não encontrado na base de dados.', 'dados' => null];
        } else {
            error_log("Erro HTTP $http_code ao validar CNPJ AJAX $cnpj_numerico: $response_body");
            $response_data = ['valido' => false, 'mensagem' => "Serviço de validação de CNPJ retornou erro HTTP $http_code. Tente novamente mais tarde.", 'dados' => null];
        }
    } else {
        // Fallback para file_get_contents (menos ideal)
        $opts = [
            "http" => [
                "method" => "GET",
                "timeout" => 15,
                "header" => "User-Agent: FreeFlex CNPJ Validator/1.0 (AJAX)\r\n",
                "ignore_errors" => true // Para capturar respostas de erro HTTP
            ]
        ];
        $context = stream_context_create($opts);
        $response_body = @file_get_contents($url, false, $context);
        
        $http_code_fgc = 0;
        if (isset($http_response_header) && is_array($http_response_header) && count($http_response_header) > 0) {
            if (preg_match('/HTTP\\/\\d\\.\\d\\s(\\d+)/', $http_response_header[0], $matches)) {
                $http_code_fgc = intval($matches[1]);
            }
        }

        if ($response_body === false && $http_code_fgc === 0) { // Erro de conexão real
            $last_error = error_get_last();
            $error_message_fgc = $last_error ? $last_error['message'] : 'Erro desconhecido';
            error_log("Erro file_get_contents ao validar CNPJ AJAX ($cnpj_numerico). URL: $url. Erro PHP: $error_message_fgc");
            $response_data = ['valido' => false, 'mensagem' => 'Erro de comunicação com o serviço de validação de CNPJ (fgc). Tente novamente.', 'dados' => null];
        } elseif ($http_code_fgc == 200) {
            $data = json_decode($response_body, true);
             if ($data && isset($data['status']['text'])) {
                if (strtolower($data['status']['text']) === 'ativa') {
                     $response_data = [
                        'valido' => true,
                        'mensagem' => 'CNPJ Válido e Ativo.',
                        'dados' => [
                            'nome_fantasia' => $data['alias'] ?? ($data['company']['name'] ?? ''),
                            'razao_social' => $data['company']['name'] ?? '',
                            'situacao' => $data['status']['text'],
                            'logradouro' => $data['address']['street'] ?? '',
                            'numero' => $data['address']['number'] ?? '',
                            'bairro' => $data['address']['district'] ?? '',
                            'cidade' => $data['address']['city'] ?? '',
                            'estado' => $data['address']['state'] ?? '',
                            'cep' => $data['address']['zip'] ?? ''
                        ]
                    ];
                } else {
                    $response_data = ['valido' => false, 'mensagem' => 'CNPJ Encontrado, mas não está Ativo (Situação: ' . htmlspecialchars($data['status']['text']) . ').', 'dados' => null];
                }
            } else {
                error_log("Resposta JSON inválida da API CNPJJa para $cnpj_numerico (HTTP $http_code_fgc com fgc): $response_body");
                $response_data = ['valido' => false, 'mensagem' => 'Resposta inválida do serviço de validação de CNPJ (fgc).', 'dados' => null];
            }
        } elseif ($http_code_fgc == 404) {
             $response_data = ['valido' => false, 'mensagem' => 'CNPJ não encontrado na base de dados (fgc).', 'dados' => null];
        } else {
             error_log("Erro HTTP $http_code_fgc (com fgc) ao validar CNPJ AJAX $cnpj_numerico: $response_body");
             $response_data = ['valido' => false, 'mensagem' => "Serviço de validação de CNPJ retornou erro HTTP $http_code_fgc (fgc). Tente mais tarde.", 'dados' => null];
        }
    }
    return $response_data;
}

$cnpj_input = trim($_POST['cnpj'] ?? '');

if (empty($cnpj_input)) {
    echo json_encode(['valido' => false, 'mensagem' => 'CNPJ não fornecido.', 'dados' => null]);
    exit;
}

$resultado_validacao = validarCNPJExterno($cnpj_input);
echo json_encode($resultado_validacao);
exit;
?>