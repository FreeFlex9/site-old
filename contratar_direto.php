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


// Protege a página: apenas empresas logadas
if (!isset($_SESSION['empresa_id'])) {
    header("Location: login.php");
    exit;
}

$empresa_id = $_SESSION['empresa_id'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $acao_contratacao = $_POST['acao_contratacao'] ?? 'criar_nova';
    $prestador_ids = $_POST['prestador_ids'] ?? [];
    $demanda_existente_id = isset($_POST['demanda_existente_id']) ? intval($_POST['demanda_existente_id']) : 0;

    // Validação mínima: precisa de prestadores selecionados
    if (empty($prestador_ids)) {
        $_SESSION['msg_contratacao'] = "Erro: Nenhum prestador foi selecionado.";
        $_SESSION['msg_contratacao_tipo'] = "danger";
        header("Location: buscar_prestadores.php");
        exit;
    }
    $quantidade_necessaria = count($prestador_ids); // Número de prestadores selecionados

    // --- Lógica para VINCULAR a demanda existente ---
    if ($acao_contratacao === 'vincular_existente') {
        if ($demanda_existente_id <= 0) {
            $_SESSION['msg_contratacao'] = "Erro: Nenhuma demanda existente foi selecionada para vincular.";
            $_SESSION['msg_contratacao_tipo'] = "danger";
            header("Location: buscar_prestadores.php");
            exit;
        }

        try {
            $pdo->beginTransaction();

            // 1. Busca dados da demanda existente para validação e cálculo
            $stmt_dem_vinc = $pdo->prepare("SELECT d.id, d.empresa_id, d.servico_id, d.data, d.hora_inicio, d.hora_fim, d.quantidade_necessaria, d.quantidade_confirmada, d.status, s.valor_hora
                                           FROM demandas d
                                           JOIN servicos s ON d.servico_id = s.id
                                           WHERE d.id = ? AND d.empresa_id = ? AND d.status IN ('aberta', 'parcialmente_agendada') FOR UPDATE"); // Adicionado status na busca
            $stmt_dem_vinc->execute([$demanda_existente_id, $empresa_id]);
            $demanda_vinc = $stmt_dem_vinc->fetch(PDO::FETCH_ASSOC);

            if (!$demanda_vinc) {
                throw new Exception("Demanda existente inválida, não pertence à empresa ou não está apta para receber mais prestadores.");
            }

            $vagas_disponiveis = $demanda_vinc['quantidade_necessaria'] - $demanda_vinc['quantidade_confirmada'];
            if ($quantidade_necessaria > $vagas_disponiveis) {
                throw new Exception("O número de prestadores selecionados ($quantidade_necessaria) excede as vagas disponíveis ($vagas_disponiveis) para a demanda #" . $demanda_existente_id . ".");
            }

            // Calcula valor individual da proposta baseado no serviço da demanda existente
            $duracao_vinc = (strtotime($demanda_vinc['hora_fim']) - strtotime($demanda_vinc['hora_inicio'])) / 3600;
            $valor_proposta_individual = $demanda_vinc['valor_hora'] * $duracao_vinc;

            // 2. Cria UMA proposta para CADA prestador selecionado, vinculando à demanda existente
            $mensagem_proposta = "Solicitação para vincular à demanda existente #" . $demanda_existente_id . ".";
            $stmt_prop_vinc = $pdo->prepare("INSERT INTO propostas (demanda_id, prestador_id, valor_total, mensagem, status, enviado_em)
                                             VALUES (?, ?, ?, ?, 'pendente_aceite_prestador', NOW())");

            foreach ($prestador_ids as $prestador_id) {
                 // -- Validação de Conflito Horário para VINCULAR --
                 $stmt_conflito_vinc = $pdo->prepare("SELECT COUNT(*) FROM agendamentos
                                                       WHERE prestador_id = :prestador_id AND data = :data
                                                       AND (hora_inicio < :hora_fim AND hora_fim > :hora_inicio)");
                 $stmt_conflito_vinc->execute([
                     'prestador_id' => $prestador_id,
                     'data' => $demanda_vinc['data'],
                     'hora_inicio' => $demanda_vinc['hora_inicio'],
                     'hora_fim' => $demanda_vinc['hora_fim']
                 ]);
                 if ($stmt_conflito_vinc->fetchColumn() > 0) {
                     $stmt_nome_vinc = $pdo->prepare("SELECT nome FROM prestadores WHERE id = ?"); $stmt_nome_vinc->execute([$prestador_id]); $nome_p = $stmt_nome_vinc->fetchColumn();
                     throw new Exception("O horário da demanda #" . $demanda_existente_id . " conflita com um agendamento existente para o prestador: " . htmlspecialchars($nome_p) . ".");
                 }
                 // -- Fim Validação Conflito --

                $stmt_prop_vinc->execute([$demanda_existente_id, $prestador_id, $valor_proposta_individual, $mensagem_proposta]);
            }

            // 3. Muda status da demanda para pendente_aceite_prestador se estava 'aberta'
            if ($demanda_vinc['status'] === 'aberta') {
                 $pdo->prepare("UPDATE demandas SET status = 'pendente_aceite_prestador' WHERE id = ?")->execute([$demanda_existente_id]);
            }

            $pdo->commit();

            $_SESSION['msg_contratacao'] = "Solicitação enviada para $quantidade_necessaria prestador(es) para vincular à demanda #" . $demanda_existente_id . ". Aguardando aceite individual.";
            $_SESSION['msg_contratacao_tipo'] = "success";
            header("Location: minhas_demandas_empresa.php");
            exit;

        } catch (PDOException $e) {
            $pdo->rollBack();
            error_log("Erro ao vincular prestadores à demanda: " . $e->getMessage());
            $_SESSION['msg_contratacao'] = "Erro no banco de dados ao tentar vincular prestadores. Detalhe: " . $e->getMessage();
            $_SESSION['msg_contratacao_tipo'] = "danger";
            header("Location: buscar_prestadores.php");
            exit;
        } catch (Exception $e) {
             $pdo->rollBack();
            $_SESSION['msg_contratacao'] = "Erro: " . $e->getMessage();
            $_SESSION['msg_contratacao_tipo'] = "danger";
            header("Location: buscar_prestadores.php");
            exit;
        }

    }
    // --- Fim Lógica para VINCULAR ---

    // --- Lógica para CRIAR NOVA demanda ---
    elseif ($acao_contratacao === 'criar_nova') {
        // Dados específicos da nova demanda
        $servico_id = intval($_POST['servico_id'] ?? 0);
        $data = $_POST['data'] ?? '';
        $hora_inicio_str = $_POST['hora_inicio'] ?? '';
        $duracao = intval($_POST['duracao'] ?? 0);
        $descricao = trim($_POST['descricao'] ?? '');
        // Endereço da Nova Demanda (campos vêm do modal agora)
        $cep_dem = trim($_POST['cep'] ?? '');
        $end_dem = trim($_POST['endereco'] ?? '');
        $num_dem = trim($_POST['numero'] ?? '');
        $comp_dem = trim($_POST['complemento'] ?? null);
        $bai_dem = trim($_POST['bairro'] ?? '');
        $cid_dem = trim($_POST['cidade'] ?? '');
        $est_dem = trim($_POST['estado'] ?? '');
        // Campo local formatado (opcional, para referência)
        $local = "$end_dem, $num_dem" . ($comp_dem ? " - $comp_dem" : "") . ", $bai_dem, $cid_dem - $est_dem";


        // Validações básicas para criar nova
        if ($servico_id <= 0 || empty($data) || empty($hora_inicio_str) || !in_array($duracao, [4, 6, 8]) || empty($descricao) || empty($cep_dem) || empty($end_dem) || empty($num_dem) || empty($bai_dem) || empty($cid_dem) || empty($est_dem)) {
            $_SESSION['msg_contratacao'] = "Erro: Para criar uma nova demanda, todos os campos obrigatórios (*) devem ser preenchidos, incluindo o endereço completo.";
            $_SESSION['msg_contratacao_tipo'] = "danger";
            header("Location: buscar_prestadores.php");
            exit;
        }

        // Validar data (não no passado)
        if (strtotime($data) < strtotime(date('Y-m-d'))) {
           $_SESSION['msg_contratacao'] = "Erro: A data não pode ser no passado.";
           $_SESSION['msg_contratacao_tipo'] = "danger";
           header("Location: buscar_prestadores.php");
           exit;
       }


        // Buscar valor/hora do serviço selecionado
        $stmt_serv = $pdo->prepare("SELECT valor_hora FROM servicos WHERE id = ? LIMIT 1");
        $stmt_serv->execute([$servico_id]);
        $servico = $stmt_serv->fetch(PDO::FETCH_ASSOC);

        if (!$servico) {
             $_SESSION['msg_contratacao'] = "Erro: Serviço inválido.";
             $_SESSION['msg_contratacao_tipo'] = "danger";
             header("Location: buscar_prestadores.php");
             exit;
        }

        // Calcula valor total GERAL e INDIVIDUAL
        $valor_total_por_prestador = $servico['valor_hora'] * $duracao;
        $valor_total_geral = $valor_total_por_prestador * $quantidade_necessaria;

        // Calcular hora_fim e formatar horas para DB
        $hora_inicio_ts = strtotime($data . ' ' . $hora_inicio_str);
        $hora_fim_ts = strtotime("+$duracao hours", $hora_inicio_ts);
        $hora_fim_db = date('H:i:s', $hora_fim_ts);
        $hora_inicio_db = date('H:i:s', $hora_inicio_ts);

        // --- VALIDAÇÃO DE HORÁRIO EXISTENTE (JÁ CONFIRMADO) para CADA prestador ---
        foreach ($prestador_ids as $prestador_id_check) {
            $stmt_conflito = $pdo->prepare("SELECT COUNT(*) FROM agendamentos
                                           WHERE prestador_id = :prestador_id AND data = :data
                                           AND (hora_inicio < :hora_fim AND hora_fim > :hora_inicio)");
            $stmt_conflito->execute([
                'prestador_id' => $prestador_id_check,
                'data' => $data,
                'hora_inicio' => $hora_inicio_db, // Usar formato DB
                'hora_fim' => $hora_fim_db      // Usar formato DB
            ]);
            if ($stmt_conflito->fetchColumn() > 0) {
                 $stmt_nome = $pdo->prepare("SELECT nome FROM prestadores WHERE id = ?"); $stmt_nome->execute([$prestador_id_check]); $nome_p = $stmt_nome->fetchColumn();
                 $_SESSION['msg_contratacao'] = "Erro: O horário selecionado conflita com um agendamento existente para o prestador: " . htmlspecialchars($nome_p) . ".";
                 $_SESSION['msg_contratacao_tipo'] = "danger";
                 header("Location: buscar_prestadores.php");
                 exit;
            }
        }
        // --- FIM VALIDAÇÃO HORÁRIO EXISTENTE ---

        // --- Obter Coordenadas para a Nova Demanda ---
        $latitude = null;
        $longitude = null;
        $coords = get_coordinates_from_address_curl($end_dem, $num_dem, $cid_dem, $est_dem);
        if ($coords) {
            $latitude = $coords['lat'];
            $longitude = $coords['lon'];
        } else {
             $_SESSION['aviso_contratacao'] = "Atenção: Não foi possível obter as coordenadas geográficas para o endereço da demanda. O cálculo de distância pode não funcionar corretamente.";
        }
        // --- Fim Obter Coordenadas ---

        // --- Processo de Criação de Nova Demanda e Solicitações ---
        try {
            $pdo->beginTransaction();

            // 1. Criar a nova demanda
            $stmt_dem = $pdo->prepare("INSERT INTO demandas
                                       (empresa_id, servico_id, data, hora_inicio, hora_fim, local, descricao, valor_total, quantidade_necessaria, quantidade_confirmada, status, criado_em, cep, endereco, numero, complemento, bairro, cidade, estado, latitude, longitude)
                                       VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, 0, 'pendente_aceite_prestador', NOW(), ?, ?, ?, ?, ?, ?, ?, ?, ?)");
            $stmt_dem->execute([
                $empresa_id, $servico_id, $data, $hora_inicio_db, $hora_fim_db, $local, $descricao, $valor_total_geral, $quantidade_necessaria,
                $cep_dem, $end_dem, $num_dem, $comp_dem, $bai_dem, $cid_dem, $est_dem,
                $latitude, $longitude // Salva coords (ou NULL)
            ]);
            $demanda_id = $pdo->lastInsertId();

            // 2. Criar propostas para cada prestador selecionado
            $mensagem_proposta = "Solicitação de contratação direta (nova demanda). Detalhes: " . $descricao; // Ajustar msg se necessário
            $stmt_prop = $pdo->prepare("INSERT INTO propostas (demanda_id, prestador_id, valor_total, mensagem, status, enviado_em)
                                       VALUES (?, ?, ?, ?, 'pendente_aceite_prestador', NOW())");
            foreach ($prestador_ids as $prestador_id) {
                $stmt_prop->execute([$demanda_id, $prestador_id, $valor_total_por_prestador, $mensagem_proposta]);
            }

            $pdo->commit();

            $data_display = date('d/m/Y', strtotime($data));
            $_SESSION['msg_contratacao'] = "Nova demanda criada e solicitação enviada para $quantidade_necessaria prestador(es) para $data_display às $hora_inicio_str. Aguardando aceite individual.";
            if (isset($_SESSION['aviso_contratacao'])) {
                 $_SESSION['msg_contratacao'] .= " " . $_SESSION['aviso_contratacao'];
                 unset($_SESSION['aviso_contratacao']);
            }
            $_SESSION['msg_contratacao_tipo'] = "success";
            header("Location: minhas_demandas_empresa.php");
            exit;

        } catch (PDOException $e) {
            $pdo->rollBack();
            error_log("Erro ao criar demanda/propostas (contratação direta): " . $e->getMessage());
            $_SESSION['msg_contratacao'] = "Erro no banco de dados ao processar a contratação. Tente novamente. Detalhe: " . $e->getMessage();
            $_SESSION['msg_contratacao_tipo'] = "danger";
            header("Location: buscar_prestadores.php");
            exit;
        }
        // --- Fim Processo Criação Nova ---

    } else {
        // Ação inválida
        $_SESSION['msg_contratacao'] = "Erro: Tipo de contratação inválido.";
        $_SESSION['msg_contratacao_tipo'] = "danger";
        header("Location: buscar_prestadores.php");
        exit;
    }

} else {
    // Se não for POST, redireciona
    header("Location: painel_empresa.php");
    exit;
}