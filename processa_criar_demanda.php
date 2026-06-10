<?php
session_start();
require_once 'conexao.php';

// --- Funções de Geocodificação (Nominatim via cURL) ---
// Função auxiliar para cURL
function fetch_url_with_curl($url, $userAgent, $timeout = 15) {
    $ch = curl_init();
    curl_setopt($ch, CURLOPT_URL, $url);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, 1);
    curl_setopt($ch, CURLOPT_USERAGENT, $userAgent); // Essencial para Nominatim
    curl_setopt($ch, CURLOPT_CONNECTTIMEOUT, $timeout);
    curl_setopt($ch, CURLOPT_TIMEOUT, $timeout);
    curl_setopt($ch, CURLOPT_FOLLOWLOCATION, true); // Seguir redirecionamentos
    curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, true); // Habilitar verificação SSL
    curl_setopt($ch, CURLOPT_SSL_VERIFYHOST, 2);
    // Adicionar cabeçalho Accept pode ajudar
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
        return false; // Retorna false para erros HTTP também
    }


    curl_close($ch);
    return $response;
}


// Função principal de geocodificação
function get_coordinates_from_address_curl($street, $number, $city, $state) {
    if (empty($street) || empty($number) || empty($city) || empty($state)) {
        return null; // Não tenta geocodificar endereço incompleto
    }
    $addressQuery = "{$street}, {$number}, {$city}, {$state}, Brazil";
    $url = "https://nominatim.openstreetmap.org/search?format=json&q=" . urlencode($addressQuery) . "&limit=1";
    $userAgent = 'FreeFlex/1.0 (luispessoa18@gmail.com)'; // User Agent Específico

    $response = fetch_url_with_curl($url, $userAgent, 15);

    if ($response) {
        $data = json_decode($response, true);
        if ($data && !empty($data)) {
             // Basic check for Brazil coordinates (latitude between ~-34 and ~5, longitude between ~-74 and ~-34)
            $lat = (float)$data[0]['lat'];
            $lon = (float)$data[0]['lon'];
            if ($lat >= -34 && $lat <= 5 && $lon >= -74 && $lon <= -34) {
                return ['lat' => $lat, 'lon' => $lon];
            } else {
                 error_log("Nominatim Geocoding - Coordenadas fora do Brasil para: " . $addressQuery . " | Lat: $lat, Lon: $lon");
                 return null; // Coordenadas não parecem ser do Brasil
            }
        } else {
             error_log("Nominatim Geocoding - resposta vazia ou inválida para: " . $addressQuery . " | Resposta: " . $response);
        }
    } else {
         error_log("Nominatim Geocoding cURL falhou para: " . $addressQuery);
    }
    return null; // Failed to get coordinates
}
// --- Fim Funções de Geocodificação ---


if (!isset($_SESSION['empresa_id'])) {
    header("Location: login.php");
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $empresa_id = $_SESSION['empresa_id'];
    $servico_id = $_POST['servico_id'] ?? null;
    $quantidade_necessaria = intval($_POST['quantidade_necessaria'] ?? 1); // Pega a quantidade
    $data = $_POST['data'] ?? null;
    $hora_inicio_str = $_POST['hora_inicio'] ?? null; // Ex: "09:30"
    $duracao = intval($_POST['duracao'] ?? 0); // 4, 6, 8
    $descricao = trim($_POST['descricao'] ?? '');

    // Endereço da Demanda
    $cep = trim($_POST['cep'] ?? '');
    $endereco = trim($_POST['endereco'] ?? '');
    $numero = trim($_POST['numero'] ?? '');
    $complemento = trim($_POST['complemento'] ?? null);
    $bairro = trim($_POST['bairro'] ?? '');
    $cidade = trim($_POST['cidade'] ?? '');
    $estado = trim($_POST['estado'] ?? '');
    // Monta o campo 'local' (agora é mais uma referência, dados completos estão nos outros campos)
    $local = "$endereco, $numero" . ($complemento ? " - $complemento" : "") . ", $bairro, $cidade - $estado";

    // Validações básicas
    if (!$servico_id || $quantidade_necessaria < 1 || !$data || !$hora_inicio_str || !in_array($duracao, [4, 6, 8]) || !$descricao || !$cep || !$endereco || !$numero || !$bairro || !$cidade || !$estado) {
        $_SESSION['erro_demanda'] = "Preencha todos os campos obrigatórios (*) corretamente, incluindo o endereço completo e quantidade.";
        header("Location: criar_demanda.php");
        exit;
    }

    // Validar data (não pode ser no passado)
    if (strtotime($data) < strtotime(date('Y-m-d'))) {
        $_SESSION['erro_demanda'] = "A data da demanda não pode ser no passado.";
        header("Location: criar_demanda.php");
        exit;
    }

    // buscar valor/hora do serviço
    $stmt_serv = $pdo->prepare("SELECT valor_hora FROM servicos WHERE id = ? LIMIT 1");
    $stmt_serv->execute([$servico_id]);
    $servico = $stmt_serv->fetch(PDO::FETCH_ASSOC);

    if (!$servico) {
        $_SESSION['erro_demanda'] = "Serviço inválido.";
        header("Location: criar_demanda.php");
        exit;
    }

    // Calcular valor total (bruto) - Agora considera a quantidade
    $valor_total_por_prestador = $servico['valor_hora'] * $duracao;
    $valor_total_geral = $valor_total_por_prestador * $quantidade_necessaria;

    // Calcular hora_fim e formatar horas para DB
    try {
        $hora_inicio_ts = strtotime($data . ' ' . $hora_inicio_str);
        if($hora_inicio_ts === false) throw new Exception("Formato de hora inválido");

        $hora_fim_ts = strtotime("+$duracao hours", $hora_inicio_ts);
        if($hora_fim_ts === false) throw new Exception("Erro ao calcular hora fim");

        $hora_inicio_db = date('H:i:s', $hora_inicio_ts);
        $hora_fim_db = date('H:i:s', $hora_fim_ts);

    } catch (Exception $e) {
         $_SESSION['erro_demanda'] = "Erro ao processar horários: " . $e->getMessage();
         header("Location: criar_demanda.php");
         exit;
    }

    // --- Obter Coordenadas para a Demanda ---
    $latitude = null;
    $longitude = null;
    $coords = get_coordinates_from_address_curl($endereco, $numero, $cidade, $estado);
    if ($coords) {
        $latitude = $coords['lat'];
        $longitude = $coords['lon'];
    } else {
         $_SESSION['aviso_demanda'] = "Atenção: Não foi possível obter as coordenadas geográficas para o endereço da demanda. O cálculo de distância pode não funcionar corretamente.";
    }
    // --- Fim Obter Coordenadas ---


    // Status inicial da demanda é 'aberta' para receber propostas
    try {
         $pdo->beginTransaction(); // Inicia transação

        $insert = $pdo->prepare("INSERT INTO demandas
                               (empresa_id, servico_id, data, hora_inicio, hora_fim, local, descricao, valor_total, quantidade_necessaria, quantidade_confirmada, status, criado_em,
                                cep, endereco, numero, complemento, bairro, cidade, estado, latitude, longitude)
                               VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, 0, 'aberta', NOW(), ?, ?, ?, ?, ?, ?, ?, ?, ?)");
        $insert->execute([
            $empresa_id, $servico_id, $data, $hora_inicio_db, $hora_fim_db, $local, $descricao, $valor_total_geral, $quantidade_necessaria,
            $cep, $endereco, $numero, $complemento, $bairro, $cidade, $estado,
            $latitude, $longitude // Salva coords (ou NULL)
        ]);
        $nova_demanda_id = $pdo->lastInsertId();

        $pdo->commit(); // Confirma transação

        $_SESSION['mensagem_sucesso'] = "Demanda criada com sucesso e aberta para propostas. Necessário(s): $quantidade_necessaria prestador(es).";
        if (isset($_SESSION['aviso_demanda'])) {
             $_SESSION['mensagem_sucesso'] .= " " . $_SESSION['aviso_demanda'];
             unset($_SESSION['aviso_demanda']);
        }
        header("Location: minhas_demandas_empresa.php"); // Redireciona para a lista
        exit;
    } catch (PDOException $e) {
         $pdo->rollBack(); // Desfaz transação
         error_log("Erro ao criar demanda: " . $e->getMessage());
         $_SESSION['erro_demanda'] = "Ocorreu um erro no banco de dados ao criar a demanda. Detalhe: ". $e->getCode();
         header("Location: criar_demanda.php");
         exit;
    }

} else {
    // Se não for POST, volta pro formulário
    header("Location: criar_demanda.php");
    exit;
}