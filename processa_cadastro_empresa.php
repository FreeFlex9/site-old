<?php

ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

require_once 'conexao.php';
session_start();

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
    $nome_fantasia = trim($_POST['nome_fantasia'] ?? '');
    $cnpj_input = trim($_POST['cnpj'] ?? '');
    $cnpj = preg_replace("/\D/", '', $cnpj_input); // LIMPA CNPJ AQUI
    $email = trim($_POST['email'] ?? '');
    $telefone = trim($_POST['telefone'] ?? '');
    $senha = password_hash($_POST['senha'] ?? '', PASSWORD_DEFAULT);

    $cep = trim($_POST['cep'] ?? '');
    $endereco = trim($_POST['endereco'] ?? '');
    $numero = trim($_POST['numero'] ?? '');
    $complemento = trim($_POST['complemento'] ?? null);
    $bairro = trim($_POST['bairro'] ?? '');
    $cidade = trim($_POST['cidade'] ?? '');
    $estado = trim($_POST['estado'] ?? '');

    if (empty($nome_fantasia) || empty($cnpj) || empty($email) || empty($_POST['senha']) || empty($telefone) || empty($cep) || empty($endereco) || empty($numero) || empty($bairro) || empty($cidade) || empty($estado)) {
        $_SESSION['erro_cadastro'] = "Preencha todos os campos obrigatórios (*), incluindo o endereço.";
        header("Location: cadastro_empresa.php");
        exit;
    }

    $stmt = $pdo->prepare("SELECT id FROM empresas WHERE cnpj = ? OR email = ?");
    $stmt->execute([$cnpj, $email]); // CNPJ Limpo para consulta
    if ($stmt->rowCount() > 0) {
        $_SESSION['erro_cadastro'] = "CNPJ ou Email já cadastrado.";
        header("Location: cadastro_empresa.php");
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

        $insert = $pdo->prepare("INSERT INTO empresas
            (nome_fantasia, cnpj, email, telefone, senha,
             cep, endereco, numero, complemento, bairro, cidade, estado,
             latitude, longitude, 
             data_cadastro, ativo, status_aprovacao)
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, NOW(), 1, 'pendente')"); 

        $insert->execute([
            $nome_fantasia, $cnpj, $email, $telefone, $senha, // CNPJ Limpo
            $cep, $endereco, $numero, $complemento, $bairro, $cidade, $estado,
            $latitude, $longitude 
        ]);
        $nova_empresa_id = $pdo->lastInsertId();

        $pdo->commit(); 

        $_SESSION['empresa_id'] = $nova_empresa_id;
        $_SESSION['empresa_nome'] = $nome_fantasia;
        $_SESSION['status_aprovacao'] = 'pendente'; 

        $_SESSION['mensagem_sucesso'] = "Cadastro realizado! Agora, por favor, envie os documentos necessários para ativação da sua conta.";
        if (isset($_SESSION['aviso_cadastro'])) {
             $_SESSION['mensagem_sucesso'] .= " " . $_SESSION['aviso_cadastro'];
             unset($_SESSION['aviso_cadastro']);
        }
        header("Location: perfil_empresa.php"); 
        exit;

    } catch (PDOException $e) {
        $pdo->rollBack(); 
        error_log("Erro ao cadastrar empresa: " . $e->getMessage()); 
        $_SESSION['erro_cadastro'] = "Erro ao realizar cadastro. Tente novamente. Detalhe: " . $e->getCode();
        header("Location: cadastro_empresa.php");
        exit;
    }

} else {
    header("Location: cadastro_empresa.php");
    exit;
}