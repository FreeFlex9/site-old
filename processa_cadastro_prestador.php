<?php
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

session_start();
require_once 'conexao.php';

// --- Função para validar CPF via API ---
function validarCPFExterno($cpf) {
    $cpf_numerico = preg_replace('/[^0-9]/', '', $cpf);
    if (empty($cpf_numerico)) {
        return ['valido' => false, 'mensagem' => 'CPF não fornecido para validação.'];
    }
    $url = "https://scpa-backend.saude.gov.br/public/scpa-usuario/validacao-cpf/" . $cpf_numerico;
    $response_data = ['valido' => false, 'mensagem' => 'Erro desconhecido na validação do CPF.'];
    if (function_exists('curl_init')) {
        $ch = curl_init();
        curl_setopt($ch, CURLOPT_URL, $url);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, 1);
        curl_setopt($ch, CURLOPT_TIMEOUT, 10); 
        curl_setopt($ch, CURLOPT_USERAGENT, 'FreeFlex CPF Validator/1.0');
        $response_body = curl_exec($ch);
        $http_code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $curl_error = curl_error($ch);
        curl_close($ch);
        if ($curl_error) {
            error_log("Erro cURL ao validar CPF ($cpf_numerico): " . $curl_error);
            return ['valido' => false, 'mensagem' => 'Erro de comunicação com o serviço de validação de CPF (cURL). Tente novamente.'];
        }
    } else {
        $opts = ["http" => ["method" => "GET", "timeout" => 10, "header" => "User-Agent: FreeFlex CPF Validator/1.0\r\n" ]];
        $context = stream_context_create($opts);
        $response_body = @file_get_contents($url, false, $context);
        $http_code = (isset($http_response_header) && count($http_response_header) > 0) ? (int)substr($http_response_header[0], 9, 3) : 0;
        if ($response_body === false) {
            error_log("Erro file_get_contents ao validar CPF ($cpf_numerico). URL: $url");
             $last_error = error_get_last();
             $error_message = $last_error ? $last_error['message'] : 'Erro desconhecido';
            return ['valido' => false, 'mensagem' => "Erro de comunicação com o serviço de validação de CPF (fgc: $error_message). Tente novamente."];
        }
    }
    if ($http_code == 200) {
        if (trim(strtolower($response_body)) === 'true') {
            return ['valido' => true, 'mensagem' => 'CPF válido.'];
        } else {
            $decoded_response = json_decode($response_body, true);
            if (is_array($decoded_response) && isset($decoded_response[0]['error']) && $decoded_response[0]['error'] === 'cpf-nao-encotrado-receita-federal') {
                return ['valido' => false, 'mensagem' => 'CPF não encontrado na base de dados da Receita Federal. Verifique o número digitado.'];
            } else {
                 error_log("Resposta inesperada da API de CPF para $cpf_numerico (HTTP $http_code): $response_body");
                return ['valido' => false, 'mensagem' => 'Resposta inesperada do serviço de validação de CPF. Tente novamente.'];
            }
        }
    } else {
        error_log("Erro HTTP $http_code ao validar CPF $cpf_numerico: $response_body");
        return ['valido' => false, 'mensagem' => "Serviço de validação de CPF retornou erro HTTP $http_code. Tente novamente mais tarde."];
    }
}
// --- Fim Função para validar CPF via API ---

// --- Funções de Geocodificação (Nominatim via cURL) ---
function fetch_url_with_curl($url, $userAgent, $timeout = 15) {
    $ch = curl_init();
    curl_setopt($ch, CURLOPT_URL, $url);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, 1);
    curl_setopt($ch, CURLOPT_USERAGENT, $userAgent); 
    curl_setopt($ch, CURLOPT_CONNECTTIMEOUT, $timeout);
    curl_setopt($ch, CURLOPT_TIMEOUT, $timeout);
    curl_setopt($ch, CURLOPT_FOLLOWLOCATION, true); 
    curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, true); 
    curl_setopt($ch, CURLOPT_SSL_VERIFYHOST, 2);
    curl_setopt($ch, CURLOPT_HTTPHEADER, ['Accept: application/json']);
    $response = curl_exec($ch);
    $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    if (curl_errno($ch)) {
        error_log("cURL Error fetching URL ($url): " . curl_error($ch));
        curl_close($ch);
        return false;
    }
     if ($httpCode >= 400) {
        error_log("cURL HTTP Error fetching URL ($url): Code $httpCode | Response: " . $response);
        curl_close($ch);
        return false; 
    }
    curl_close($ch);
    return $response;
}

function get_coordinates_from_address_curl($street, $number, $city, $state) {
    if (empty($street) || empty($number) || empty($city) || empty($state)) {
        return null; 
    }
    $addressQuery = "{$street}, {$number}, {$city}, {$state}, Brazil";
    $url = "https://nominatim.openstreetmap.org/search?format=json&q=" . urlencode($addressQuery) . "&limit=1";
    $userAgent = 'FreeFlex/1.0 (luispessoa18@gmail.com)'; 
    $response = fetch_url_with_curl($url, $userAgent, 15);
    if ($response) {
        $data = json_decode($response, true);
        if ($data && !empty($data)) {
            $lat = (float)$data[0]['lat'];
            $lon = (float)$data[0]['lon'];
            if ($lat >= -34 && $lat <= 5 && $lon >= -74 && $lon <= -34) {
                return ['lat' => $lat, 'lon' => $lon];
            } else {
                 error_log("Nominatim Geocoding - Coordenadas fora do Brasil para: " . $addressQuery . " | Lat: $lat, Lon: $lon");
                 return null; 
            }
        } else {
             error_log("Nominatim Geocoding - resposta vazia ou inválida para: " . $addressQuery . " | Resposta: " . $response);
        }
    } else {
         error_log("Nominatim Geocoding cURL falhou para: " . $addressQuery);
    }
    return null; 
}
// --- Fim Funções de Geocodificação ---

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $nome = trim($_POST['nome'] ?? '');
    $cpf_input = trim($_POST['cpf'] ?? '');
    $cpf = preg_replace("/\D/", '', $cpf_input); // LIMPA CPF AQUI
    $email = trim($_POST['email'] ?? '');
    $senha = password_hash($_POST['senha'] ?? '', PASSWORD_DEFAULT);
    $telefone = trim($_POST['telefone'] ?? null);
    $rg_numero = null; 

    $cep = trim($_POST['cep'] ?? '');
    $endereco = trim($_POST['endereco'] ?? '');
    $numero = trim($_POST['numero'] ?? '');
    $complemento = trim($_POST['complemento'] ?? null);
    $bairro = trim($_POST['bairro'] ?? '');
    $cidade = trim($_POST['cidade'] ?? '');
    $estado = trim($_POST['estado'] ?? '');

    if (isset($_POST['sou_mei'])) {
        $cnpj_mei_digits = preg_replace("/\D/", '', trim($_POST['cnpj_mei'] ?? ''));
        $cnpj_mei = (strlen($cnpj_mei_digits) === 14) ? $cnpj_mei_digits : null;
    } else {
        $cnpj_mei = null;
    }

    $possui_cnh = 0;
    $numero_cnh = null;
    $foto_perfil = null;
    $inicio_expediente = '08:00:00'; 
    $fim_expediente = '18:00:00'; 

    if (empty($nome) || empty($cpf) || empty($email) || empty($_POST['senha']) || empty($telefone) || empty($cep) || empty($endereco) || empty($numero) || empty($bairro) || empty($cidade) || empty($estado)) {
         $_SESSION['erro_cadastro'] = "Preencha todos os campos obrigatórios (*).";
         header("Location: cadastro_prestador.php");
         exit;
    }
    if (isset($_POST['sou_mei']) && $cnpj_mei === null) {
        $_SESSION['erro_cadastro'] = "Se você é MEI, informe o CNPJ completo (14 dígitos).";
        header("Location: cadastro_prestador.php");
        exit;
    }

    $resultado_cpf = validarCPFExterno($cpf); // CPF já limpo é passado
    if (!$resultado_cpf['valido']) {
        $_SESSION['erro_cadastro'] = "Erro na validação do CPF: " . $resultado_cpf['mensagem'];
        header("Location: cadastro_prestador.php");
        exit;
    }

    $verifica = $pdo->prepare("SELECT id FROM prestadores WHERE cpf = ? OR email = ?");
    $verifica->execute([$cpf, $email]); // CPF limpo para consulta

    if ($verifica->rowCount() > 0) {
        $_SESSION['erro_cadastro'] = "CPF ou e-mail já cadastrado.";
        header("Location: cadastro_prestador.php");
        exit;
    }

    $latitude = null;
    $longitude = null;
    $coords = get_coordinates_from_address_curl($endereco, $numero, $cidade, $estado);
    if ($coords) {
        $latitude = $coords['lat'];
        $longitude = $coords['lon'];
    } else {
         $_SESSION['aviso_cadastro'] = "Atenção: Não foi possível obter as coordenadas geográficas para o endereço informado. O cálculo de distância pode não funcionar corretamente.";
    }

    try {
         $pdo->beginTransaction(); 

        $insert = $pdo->prepare("INSERT INTO prestadores
            (nome, cpf, email, senha, telefone, rg_numero, possui_cnh, numero_cnh, cnpj_mei, foto_perfil,
             cep, endereco, numero, complemento, bairro, cidade, estado,
             latitude, longitude, 
             inicio_expediente, fim_expediente, 
             criado_em, ativo, status_aprovacao)
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, NOW(), 1, 'pendente')"); 

        $insert->execute([
            $nome, $cpf, $email, $senha, $telefone, $rg_numero,
            $possui_cnh, $numero_cnh, $cnpj_mei, // CNPJ-MEI limpo
            $foto_perfil,
            $cep, $endereco, $numero, $complemento, $bairro, $cidade, $estado,
            $latitude, $longitude, 
            $inicio_expediente, $fim_expediente 
        ]);
        $novo_prestador_id = $pdo->lastInsertId(); 

        $pdo->commit(); 

        $_SESSION['prestador_id'] = $novo_prestador_id;
        $_SESSION['prestador_nome'] = $nome;
        $_SESSION['status_aprovacao'] = 'pendente'; 

        $_SESSION['mensagem_sucesso'] = "Cadastro realizado! Agora, por favor, envie os documentos necessários e preencha o número do RG para ativação da sua conta.";
        if (isset($_SESSION['aviso_cadastro'])) {
             $_SESSION['mensagem_sucesso'] .= " " . $_SESSION['aviso_cadastro'];
             unset($_SESSION['aviso_cadastro']);
        }
        header("Location: perfil_prestador.php"); 
        exit;

    } catch (PDOException $e) {
        $pdo->rollBack(); 
        error_log("Erro ao cadastrar prestador: " . $e->getMessage()); 
        $_SESSION['erro_cadastro'] = "Erro ao realizar cadastro. Tente novamente. Detalhe: " . $e->getCode(); 
        header("Location: cadastro_prestador.php");
        exit;
    }
} else {
    header("Location: cadastro_prestador.php");
    exit;
}