<?php
require_once 'header_prestador.php';

// Instalações antigas: coluna para CNH digital (um ficheiro em vez de frente/verso)
try {
    $chkCol = $pdo->query("SHOW COLUMNS FROM prestadores LIKE 'cnh_digital'");
    if ($chkCol && $chkCol->rowCount() === 0) {
        $pdo->exec("ALTER TABLE prestadores ADD COLUMN cnh_digital TINYINT(1) NOT NULL DEFAULT 0 COMMENT '1=CNH digital, arquivo unico em cnh_frente_path' AFTER possui_cnh");
    }
} catch (Throwable $e) {
    // ignorar se sem permissão ALTER; aplicar sql/cnh_digital_prestadores.sql manualmente
}

ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

if (!function_exists('formatarCPF_PHP')) {
    function formatarCPF_PHP($cpf) {
        $cpf = preg_replace("/\D/", '', $cpf ?? '');
        if (strlen($cpf) != 11) return $cpf;
        return substr($cpf, 0, 3) . '.' . substr($cpf, 3, 3) . '.' . substr($cpf, 6, 3) . '-' . substr($cpf, 9, 2);
    }
}
if (!function_exists('formatarCNPJ_PHP')) {
    function formatarCNPJ_PHP($cnpj) {
        $cnpj = preg_replace("/\D/", '', $cnpj ?? '');
        if (strlen($cnpj) != 14) return $cnpj;
        return substr($cnpj, 0, 2) . '.' . substr($cnpj, 2, 3) . '.' . substr($cnpj, 5, 3) . '/' . substr($cnpj, 8, 4) . '-' . substr($cnpj, 12, 2);
    }
}


$prestador_id = $_SESSION['prestador_id'];
$mensagem_sucesso = '';
$mensagem_erro = '';
$aviso_coords = ''; 

$base_upload_dir = 'uploads/';
$cnh_upload_dir = $base_upload_dir . 'cnh/';
$rg_upload_dir = $base_upload_dir . 'rg/';
$ccmei_upload_dir = $base_upload_dir . 'ccmei/';
$docs_upload_dir = $base_upload_dir . 'docs/';

if (!is_dir($cnh_upload_dir)) @mkdir($cnh_upload_dir, 0777, true);
if (!is_dir($rg_upload_dir)) @mkdir($rg_upload_dir, 0777, true);
if (!is_dir($ccmei_upload_dir)) @mkdir($ccmei_upload_dir, 0777, true);
if (!is_dir($docs_upload_dir)) @mkdir($docs_upload_dir, 0777, true);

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
    if (empty($street) || empty($number) || empty($city) || empty($state)) return null;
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

/** Limite por arquivo (abaixo de upload_max_filesize no .htaccess); PDF de RG/CNH podem ser grandes. */
if (!defined('FREEFLEX_MAX_UPLOAD_BYTES_PRESTADOR')) {
    define('FREEFLEX_MAX_UPLOAD_BYTES_PRESTADOR', 25 * 1024 * 1024);
}

function mensagem_erro_upload_php($codigo) {
    switch ((int) $codigo) {
        case UPLOAD_ERR_INI_SIZE:
            return 'O arquivo excede o limite de tamanho permitido pelo servidor (upload_max_filesize). Envie um arquivo menor.';
        case UPLOAD_ERR_FORM_SIZE:
            return 'O arquivo excede o limite do formulário. Envie um arquivo menor.';
        case UPLOAD_ERR_PARTIAL:
            return 'O upload foi interrompido. Tente novamente.';
        case UPLOAD_ERR_NO_TMP_DIR:
            return 'Configuração temporária ausente no servidor. Contate o suporte.';
        case UPLOAD_ERR_CANT_WRITE:
            return 'Não foi possível gravar o arquivo. Tente novamente ou contate o suporte.';
        case UPLOAD_ERR_EXTENSION:
            return 'Upload bloqueado por uma extensão no servidor.';
        default:
            return 'Erro no upload (código ' . (int) $codigo . ').';
    }
}

function processarUpload($fileInputName, $uploadDir, $prefixo, $idUsuario, $allowedExt = ['pdf', 'jpg', 'jpeg', 'png', 'gif']) {
    if (isset($_FILES[$fileInputName]) && $_FILES[$fileInputName]['error'] === UPLOAD_ERR_OK) {
        $size = (int) ($_FILES[$fileInputName]['size'] ?? 0);
        if ($size > FREEFLEX_MAX_UPLOAD_BYTES_PRESTADOR) {
            $maxMb = round(FREEFLEX_MAX_UPLOAD_BYTES_PRESTADOR / (1024 * 1024), 1);
            return ['erro' => "O arquivo '$fileInputName' é muito grande (máximo aproximado: {$maxMb} MB). Comprima o arquivo ou envie outro."];
        }
        $file_info = pathinfo($_FILES[$fileInputName]['name']);
        $ext = strtolower($file_info['extension'] ?? '');

        if (in_array($ext, $allowedExt)) {
            $safe_original_name = preg_replace("/[^a-zA-Z0-9._-]/", "", $file_info['filename']);
            $novo_nome = $prefixo . '_' . $idUsuario . '_' . time() . '_' . $safe_original_name . '.' . $ext;
            $caminho_novo = $uploadDir . $novo_nome;

            if (move_uploaded_file($_FILES[$fileInputName]['tmp_name'], $caminho_novo)) {
                return $caminho_novo; 
            } else {
                return ['erro' => "Erro ao mover o arquivo '$fileInputName'."];
            }
        } else {
            return ['erro' => "Formato de arquivo inválido para '$fileInputName'. Permitidos: " . implode(', ', $allowedExt)];
        }
    
    } elseif (isset($_FILES[$fileInputName]) && $_FILES[$fileInputName]['error'] !== UPLOAD_ERR_NO_FILE) {
        return ['erro' => "Arquivo '$fileInputName': " . mensagem_erro_upload_php($_FILES[$fileInputName]['error'])];
    }
    return null; 
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $contentLength = (int) ($_SERVER['CONTENT_LENGTH'] ?? 0);
    $post_provavelmente_estourado = (empty($_POST) && $contentLength > 0);
    if ($post_provavelmente_estourado) {
        $mensagem_erro = 'Os dados enviados são muito grandes para o servidor (limite de upload/post). Comprima os PDFs, envie menos arquivos de uma vez ou peça ao suporte para aumentar post_max_size e upload_max_filesize no PHP.';
    }
    if (!$post_provavelmente_estourado) {
    $nome = trim($_POST['nome']);
    $email = trim($_POST['email']);
    $telefone = trim($_POST['telefone']);
    $rg_numero = trim($_POST['rg_numero'] ?? ''); 
    $pis_pasep_input = trim($_POST['pis_pasep'] ?? '');
    $pis_pasep_numerico = preg_replace('/[^0-9]/', '', $pis_pasep_input);
    $pis_pasep_numerico = empty($pis_pasep_numerico) ? null : $pis_pasep_numerico; 
    
    $possui_cnh = intval($_POST['possui_cnh'] ?? 0); 
    $possui_rg_doc = intval($_POST['possui_rg'] ?? 0);
    $cnh_digital = ($possui_cnh && !empty($_POST['cnh_digital']) && $_POST['cnh_digital'] === '1') ? 1 : 0;

    $numero_cnh_opcional = $possui_cnh ? trim($_POST['numero_cnh_opcional'] ?? null) : null;
    $sou_mei = isset($_POST['sou_mei']) ? 1 : 0;
    if ($sou_mei) {
        $cnpj_mei_input = trim($_POST['cnpj_mei'] ?? '');
        $cnpj_mei = preg_replace("/\D/", "", $cnpj_mei_input);
        $cnpj_mei = (strlen($cnpj_mei) === 14) ? $cnpj_mei : null;
    } else {
        $cnpj_mei = null;
    }

    $inicio_expediente = trim($_POST['inicio_expediente']);
    $fim_expediente = trim($_POST['fim_expediente']);

    $cep = trim($_POST['cep'] ?? '');
    $endereco = trim($_POST['endereco'] ?? '');
    $numero = trim($_POST['numero'] ?? '');
    $complemento = trim($_POST['complemento'] ?? null);
    $bairro = trim($_POST['bairro'] ?? '');
    $cidade = trim($_POST['cidade'] ?? '');
    $estado = trim($_POST['estado'] ?? '');

    $stmt_paths = $pdo->prepare("SELECT foto_perfil, cnh_digital, cnh_frente_path, cnh_verso_path, rg_frente_path, rg_verso_path, ccmei_path, status_aprovacao FROM prestadores WHERE id = ?");
    $stmt_paths->execute([$prestador_id]);
    $paths_atuais = $stmt_paths->fetch(PDO::FETCH_ASSOC);

    $foto_path_db = $paths_atuais['foto_perfil'] ?? null;
    $cnh_frente_path_db = $paths_atuais['cnh_frente_path'] ?? null;
    $cnh_verso_path_db = $paths_atuais['cnh_verso_path'] ?? null;
    $rg_frente_path_db = $paths_atuais['rg_frente_path'] ?? null;
    $rg_verso_path_db = $paths_atuais['rg_verso_path'] ?? null;
    $ccmei_path_db = $paths_atuais['ccmei_path'] ?? null;
    $status_aprovacao_atual = $paths_atuais['status_aprovacao'];

    if (empty($nome) || empty($email) || empty($telefone) || empty($rg_numero) || empty($cep) || empty($endereco) || empty($numero) || empty($bairro) || empty($cidade) || empty($estado)) {
         $mensagem_erro .= (empty($mensagem_erro) ? '' : '<br>') . "Nome, Email, Telefone, Número do RG e Endereço Completo são obrigatórios.";
    }
    if ($sou_mei && empty($cnpj_mei)) {
         $mensagem_erro .= (empty($mensagem_erro) ? '' : '<br>') . "Se você é MEI, informe o CNPJ completo (14 dígitos).";
    }
    
    if (!$possui_cnh && !$possui_rg_doc) {
        $mensagem_erro .= (empty($mensagem_erro) ? '' : '<br>') . "Você deve indicar se possui CNH ou RG e enviar o respectivo documento (arquivo).";
    }

    if (empty($mensagem_erro)) {
        $upload_foto = processarUpload('foto_perfil', $base_upload_dir, 'perfil', $prestador_id, ['jpg', 'jpeg', 'png', 'gif']);
        if (is_array($upload_foto) && isset($upload_foto['erro'])) {
             $mensagem_erro .= (empty($mensagem_erro) ? '' : '<br>') . $upload_foto['erro'];
        } elseif (is_string($upload_foto)) {
            if ($foto_path_db && file_exists($foto_path_db)) { @unlink($foto_path_db); }
            $foto_path_db = $upload_foto;
        }

        if ($possui_cnh) {
            $upload_cnh_frente = processarUpload('cnh_frente', $cnh_upload_dir, 'cnhfrente', $prestador_id, ['pdf', 'jpg', 'jpeg', 'png']);
            if (is_array($upload_cnh_frente) && isset($upload_cnh_frente['erro'])) {
                 $mensagem_erro .= (empty($mensagem_erro) ? '' : '<br>') . $upload_cnh_frente['erro'];
            } elseif (is_string($upload_cnh_frente)) {
                if ($cnh_frente_path_db && file_exists($cnh_frente_path_db)) { @unlink($cnh_frente_path_db); }
                $cnh_frente_path_db = $upload_cnh_frente;
            } elseif (empty($cnh_frente_path_db)) {
                 $msgCnhF = $cnh_digital
                     ? 'Envie o arquivo da sua CNH digital (PDF ou imagem).'
                     : 'Se possui CNH, o envio da FRENTE (arquivo) é obrigatório.';
                 $mensagem_erro .= (empty($mensagem_erro) ? '' : '<br>') . $msgCnhF;
            }

            if ($cnh_digital) {
                if ($cnh_verso_path_db && file_exists($cnh_verso_path_db)) {
                    @unlink($cnh_verso_path_db);
                }
                $cnh_verso_path_db = null;
            } else {
                $upload_cnh_verso = processarUpload('cnh_verso', $cnh_upload_dir, 'cnhverso', $prestador_id, ['pdf', 'jpg', 'jpeg', 'png']);
                if (is_array($upload_cnh_verso) && isset($upload_cnh_verso['erro'])) {
                     $mensagem_erro .= (empty($mensagem_erro) ? '' : '<br>') . $upload_cnh_verso['erro'];
                } elseif (is_string($upload_cnh_verso)) {
                    if ($cnh_verso_path_db && file_exists($cnh_verso_path_db)) { @unlink($cnh_verso_path_db); }
                    $cnh_verso_path_db = $upload_cnh_verso;
                } elseif (empty($cnh_verso_path_db)) {
                     $mensagem_erro .= (empty($mensagem_erro) ? '' : '<br>') . "Se possui CNH física, o envio do VERSO (arquivo) é obrigatório.";
                }
            }
            if ($rg_frente_path_db && file_exists($rg_frente_path_db)) { @unlink($rg_frente_path_db); } $rg_frente_path_db = null;
            if ($rg_verso_path_db && file_exists($rg_verso_path_db)) { @unlink($rg_verso_path_db); } $rg_verso_path_db = null;

        } elseif ($possui_rg_doc) { 
            $upload_rg_frente = processarUpload('rg_frente', $rg_upload_dir, 'rgfrente', $prestador_id, ['pdf', 'jpg', 'jpeg', 'png']);
            if (is_array($upload_rg_frente) && isset($upload_rg_frente['erro'])) {
                 $mensagem_erro .= (empty($mensagem_erro) ? '' : '<br>') . $upload_rg_frente['erro'];
            } elseif (is_string($upload_rg_frente)) {
                if ($rg_frente_path_db && file_exists($rg_frente_path_db)) { @unlink($rg_frente_path_db); }
                $rg_frente_path_db = $upload_rg_frente;
            } elseif(empty($rg_frente_path_db)) { 
                 $mensagem_erro .= (empty($mensagem_erro) ? '' : '<br>') . "Se selecionou RG, o envio do RG FRENTE (arquivo) é obrigatório.";
            }

            $upload_rg_verso = processarUpload('rg_verso', $rg_upload_dir, 'rgverso', $prestador_id, ['pdf', 'jpg', 'jpeg', 'png']);
            if (is_array($upload_rg_verso) && isset($upload_rg_verso['erro'])) {
                 $mensagem_erro .= (empty($mensagem_erro) ? '' : '<br>') . $upload_rg_verso['erro'];
            } elseif (is_string($upload_rg_verso)) {
                if ($rg_verso_path_db && file_exists($rg_verso_path_db)) { @unlink($rg_verso_path_db); }
                $rg_verso_path_db = $upload_rg_verso;
            } elseif(empty($rg_verso_path_db)) { 
                 $mensagem_erro .= (empty($mensagem_erro) ? '' : '<br>') . "Se selecionou RG, o envio do RG VERSO (arquivo) é obrigatório.";
            }
            if ($cnh_frente_path_db && file_exists($cnh_frente_path_db)) { @unlink($cnh_frente_path_db); } $cnh_frente_path_db = null;
            if ($cnh_verso_path_db && file_exists($cnh_verso_path_db)) { @unlink($cnh_verso_path_db); } $cnh_verso_path_db = null;
            $numero_cnh_opcional = null;
            $cnh_digital = 0;
        }

        if ($sou_mei) {
            $upload_ccmei = processarUpload('ccmei_pdf', $ccmei_upload_dir, 'ccmei', $prestador_id, ['pdf']);
             if (is_array($upload_ccmei) && isset($upload_ccmei['erro'])) {
                 $mensagem_erro .= (empty($mensagem_erro) ? '' : '<br>') . $upload_ccmei['erro'];
            } elseif (is_string($upload_ccmei)) {
                if ($ccmei_path_db && file_exists($ccmei_path_db)) { @unlink($ccmei_path_db); }
                $ccmei_path_db = $upload_ccmei;
            } elseif(empty($ccmei_path_db)) { 
                 $mensagem_erro .= (empty($mensagem_erro) ? '' : '<br>') . "Se é MEI, o envio do CCMEI (PDF) é obrigatório.";
            }
        } else { 
             if ($ccmei_path_db && file_exists($ccmei_path_db)) { @unlink($ccmei_path_db); }
             $ccmei_path_db = null;
        }

        if (isset($_FILES['outros_docs']) && !empty($_FILES['outros_docs']['name'][0])) { 
            $allowed_docs_ext = ['pdf', 'doc', 'docx', 'jpg', 'jpeg', 'png'];
            $stmt_insert_doc = $pdo->prepare("INSERT INTO prestador_documentos (prestador_id, nome_arquivo, caminho_arquivo) VALUES (?, ?, ?)");

            foreach ($_FILES['outros_docs']['name'] as $key => $name) {
                if ($_FILES['outros_docs']['error'][$key] === UPLOAD_ERR_OK) {
                    $size_doc = (int) ($_FILES['outros_docs']['size'][$key] ?? 0);
                    if ($size_doc > FREEFLEX_MAX_UPLOAD_BYTES_PRESTADOR) {
                        $maxMb = round(FREEFLEX_MAX_UPLOAD_BYTES_PRESTADOR / (1024 * 1024), 1);
                        $mensagem_erro .= (empty($mensagem_erro) ? '' : '<br>') . "O documento " . htmlspecialchars($name) . " excede o tamanho máximo (~{$maxMb} MB).";
                        continue;
                    }
                    $file_info_doc = pathinfo($name);
                    $ext_doc = strtolower($file_info_doc['extension'] ?? '');

                    if (in_array($ext_doc, $allowed_docs_ext)) {
                         $safe_original_name_doc = preg_replace("/[^a-zA-Z0-9._-]/", "", $file_info_doc['filename']);
                         $novo_nome_doc = 'doc_' . $prestador_id . '_' . time() . '_' . $key . '_' . $safe_original_name_doc . '.' . $ext_doc;
                         $caminho_novo_doc = $docs_upload_dir . $novo_nome_doc;

                         if (move_uploaded_file($_FILES['outros_docs']['tmp_name'][$key], $caminho_novo_doc)) {
                             $stmt_insert_doc->execute([$prestador_id, $name, $caminho_novo_doc]);
                         } else {
                              $mensagem_erro .= (empty($mensagem_erro) ? '' : '<br>') . "Erro ao mover o documento: " . htmlspecialchars($name);
                         }
                    } else {
                         $mensagem_erro .= (empty($mensagem_erro) ? '' : '<br>') . "Formato inválido para o documento: " . htmlspecialchars($name);
                    }
                } elseif ($_FILES['outros_docs']['error'][$key] !== UPLOAD_ERR_NO_FILE) {
                    $mensagem_erro .= (empty($mensagem_erro) ? '' : '<br>') . "Documento " . htmlspecialchars($name) . ": " . mensagem_erro_upload_php($_FILES['outros_docs']['error'][$key]);
                }
            }
        }

    } 

    $latitude = null;
    $longitude = null;
    if(empty($mensagem_erro)) {
        $coords = get_coordinates_from_address_curl($endereco, $numero, $cidade, $estado);
        if ($coords) {
            $latitude = $coords['lat'];
            $longitude = $coords['lon'];
        } else {
            $aviso_coords = "Atenção: Não foi possível obter as coordenadas geográficas para o endereço informado. O cálculo de distância pode não funcionar corretamente.";
        }
    }

    if (empty($mensagem_erro)) {
         try {
             $novo_status_aprovacao = $status_aprovacao_atual;
             
             $docs_identificacao_ok = false;
             if ($possui_cnh) {
                 if ($cnh_digital) {
                     $docs_identificacao_ok = !empty($cnh_frente_path_db);
                 } else {
                     $docs_identificacao_ok = !empty($cnh_frente_path_db) && !empty($cnh_verso_path_db);
                 }
             } elseif ($possui_rg_doc) { 
                 if (!empty($rg_frente_path_db) && !empty($rg_verso_path_db)) {
                     $docs_identificacao_ok = true;
                 }
             }

             $documentos_obrigatorios_completos = $docs_identificacao_ok;
             if ($sou_mei && empty($ccmei_path_db)) { 
                 $documentos_obrigatorios_completos = false;
             }

             if ($status_aprovacao_atual === 'rejeitado' && $documentos_obrigatorios_completos) {
                 $novo_status_aprovacao = 'pendente';
             } elseif ($status_aprovacao_atual === 'pendente' && $documentos_obrigatorios_completos) {
                 $novo_status_aprovacao = 'pendente'; 
             }

             $stmt_update_sql = "UPDATE prestadores SET
                                    nome = ?, email = ?, telefone = ?, rg_numero = ?, pis_pasep = ?,
                                    possui_cnh = ?, cnh_digital = ?, numero_cnh = ?, cnh_frente_path = ?, cnh_verso_path = ?,
                                    rg_frente_path = ?, rg_verso_path = ?, 
                                    cnpj_mei = ?, ccmei_path = ?,
                                    inicio_expediente = ?, fim_expediente = ?,
                                    foto_perfil = ?,
                                    cep = ?, endereco = ?, numero = ?, complemento = ?,
                                    bairro = ?, cidade = ?, estado = ?,
                                    latitude = ?, longitude = ?,
                                    status_aprovacao = ?
                                 WHERE id = ?";
             $stmt_update = $pdo->prepare($stmt_update_sql);
             
             $params_for_update = [
                $nome, $email, $telefone, $rg_numero, $pis_pasep_numerico,
                $possui_cnh, $cnh_digital, $numero_cnh_opcional, $cnh_frente_path_db, $cnh_verso_path_db,
                $rg_frente_path_db, $rg_verso_path_db, 
                $cnpj_mei, $ccmei_path_db, // CNPJ MEI Limpo
                $inicio_expediente, $fim_expediente,
                $foto_path_db,
                $cep, $endereco, $numero, $complemento, $bairro, $cidade, $estado,
                $latitude, $longitude,
                $novo_status_aprovacao, 
                $prestador_id
             ];
             $stmt_update->execute($params_for_update);

             $_SESSION['prestador_nome'] = $nome;
             $_SESSION['status_aprovacao'] = $novo_status_aprovacao; 
             $mensagem_sucesso = "Perfil atualizado com sucesso.";
             if ($aviso_coords) $mensagem_sucesso .= " " . $aviso_coords;
             if ($novo_status_aprovacao === 'pendente' && $status_aprovacao_atual === 'rejeitado') {
                 $mensagem_sucesso .= " Seu cadastro voltou para análise.";
             }


        } catch (PDOException $e) {
             if ($e->errorInfo[1] == 1062) {
                $mensagem_erro = "Erro ao atualizar perfil: O e-mail ou CPF/CNPJ informado já está em uso por outra conta.";
             } else {
                 $mensagem_erro = "Erro ao atualizar perfil no banco de dados. Detalhes técnicos: " . htmlspecialchars($e->getMessage());
                 error_log("Erro DB perfil prestador (ID: $prestador_id): Exception: " . $e->getMessage() . " | Query: " . ($stmt_update_sql ?? 'N/A') . " | Params: " . json_encode($params_for_update ?? []) . " Trace: " . $e->getTraceAsString());
             }
        }
    } 

    }

} 

$stmt_dados = $pdo->prepare("SELECT p.*, GROUP_CONCAT(pd.id, '::', pd.nome_arquivo, '::', pd.caminho_arquivo SEPARATOR '||') as outros_documentos
                             FROM prestadores p
                             LEFT JOIN prestador_documentos pd ON p.id = pd.prestador_id
                             WHERE p.id = ?
                             GROUP BY p.id");
$stmt_dados->execute([$prestador_id]);
$p = $stmt_dados->fetch(PDO::FETCH_ASSOC);

if (!$p) {
    echo "<div class='alert alert-danger'>Erro: Prestador não encontrado.</div>";
    include 'footer_prestador.php';
    exit;
}
$p['cnh_digital'] = isset($p['cnh_digital']) ? (int) $p['cnh_digital'] : 0;

$outros_docs_array = [];
if (!empty($p['outros_documentos'])) {
    $docs_raw = explode('||', $p['outros_documentos']);
    foreach ($docs_raw as $doc_str) {
        list($doc_id, $doc_nome, $doc_path) = explode('::', $doc_str, 3);
        $outros_docs_array[] = ['id' => $doc_id, 'nome' => $doc_nome, 'path' => $doc_path];
    }
}

$tem_coords_validas = ($p['latitude'] !== null && $p['longitude'] !== null);
$status_aprovacao_atual_db = $p['status_aprovacao']; 
$motivo_rejeicao_db = $p['motivo_rejeicao'];

if (isset($_SESSION['aviso_pendencia'])) {
    $mensagem_erro = $_SESSION['aviso_pendencia'] . (empty($mensagem_erro) ? '' : '<br>' . $mensagem_erro);
    unset($_SESSION['aviso_pendencia']);
}

?>

<!-- Page Heading -->
<h1 class="h3 mb-4 text-gray-800">Meu Perfil</h1>

<?php if (!empty($mensagem_sucesso)): ?>
    <div class="alert alert-success alert-dismissible fade show" role="alert">
      <?= nl2br(htmlspecialchars($mensagem_sucesso)) ?>
      <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
    </div>
<?php endif; ?>
<?php if (!empty($mensagem_erro)): ?>
     <div class="alert alert-danger alert-dismissible fade show" role="alert">
       <?= nl2br(htmlspecialchars($mensagem_erro)) ?>
       <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
     </div>
<?php endif; ?>

<?php if ($status_aprovacao_atual_db === 'pendente'): ?>
    <div class="alert alert-info" role="alert">
        <i class="fas fa-info-circle"></i> Seu cadastro está <strong>pendente de aprovação</strong>. Por favor, envie os documentos solicitados abaixo. A análise será feita pelo administrador.
    </div>
<?php elseif ($status_aprovacao_atual_db === 'rejeitado'): ?>
    <div class="alert alert-danger" role="alert">
        <i class="fas fa-exclamation-triangle"></i> Seu cadastro foi <strong>rejeitado</strong>.
        <?php if (!empty($motivo_rejeicao_db)): ?>
            <br><strong>Motivo:</strong> <?= nl2br(htmlspecialchars($motivo_rejeicao_db)) ?>
        <?php endif; ?>
        <br>Por favor, corrija as pendências e envie os documentos novamente.
    </div>
<?php elseif ($status_aprovacao_atual_db === 'aprovado' && !$tem_coords_validas && empty($mensagem_sucesso) && empty($mensagem_erro) ): ?>
<div class="alert alert-warning" role="alert">
    Atenção: Seu endereço não possui coordenadas geográficas cadastradas. Funções de distância podem não funcionar. Verifique o endereço e salve novamente para tentar obtê-las.
</div>
<?php endif; ?>


<div class="card shadow mb-4">
    <div class="card-header py-3">
        <h6 class="m-0 font-weight-bold text-primary">Informações Pessoais e Contato</h6>
    </div>
    <div class="card-body">
         <form method="POST" enctype="multipart/form-data" id="perfilForm">
             <input type="hidden" name="MAX_FILE_SIZE" value="<?= (int) FREEFLEX_MAX_UPLOAD_BYTES_PRESTADOR ?>">

             <div class="row">
                <div class="col-md-3 text-center mb-3 mb-md-0">
                     <img src="<?= (!empty($p['foto_perfil']) && file_exists($p['foto_perfil'])) ? $p['foto_perfil'] . '?t=' . time() : 'https://placehold.co/150/1cc88a/ffffff?text=' . substr($p['nome'], 0, 1) ?>" alt="Foto" class="img-thumbnail rounded-circle mb-3" style="width: 150px; height: 150px; object-fit: cover;" id="previewFoto">
                     <label for="foto_perfil" class="form-label small">Alterar Foto (JPG, PNG, GIF)</label>
                     <input type="file" name="foto_perfil" id="foto_perfil" class="form-control form-control-sm" accept=".jpg, .jpeg, .png, .gif" onchange="previewImage(event)">
                     <small class="form-text text-muted">Deixe em branco para manter.</small>
                 </div>
                 <div class="col-md-9">
                     <div class="row">
                         <div class="col-md-6 mb-3">
                           <label class="form-label">Nome Completo <span class="text-danger">*</span></label>
                           <input type="text" name="nome" class="form-control" value="<?= htmlspecialchars($p['nome']) ?>" required>
                         </div>
                          <div class="col-md-6 mb-3">
                           <label class="form-label">CPF</label>
                           <input type="text" class="form-control" value="<?= htmlspecialchars(formatarCPF_PHP($p['cpf'])) ?>" disabled readonly>
                            <small class="form-text text-muted">O CPF não pode ser alterado.</small>
                         </div>
                     </div>
                     <div class="row">
                          <div class="col-md-6 mb-3">
                           <label class="form-label">Email <span class="text-danger">*</span></label>
                           <input type="email" name="email" class="form-control" value="<?= htmlspecialchars($p['email']) ?>" required>
                         </div>
                         <div class="col-md-6 mb-3">
                           <label class="form-label">Telefone <span class="text-danger">*</span></label>
                           <input type="text" name="telefone" class="form-control" value="<?= htmlspecialchars($p['telefone']) ?>" required placeholder="(XX) XXXXX-XXXX" maxlength="15" oninput="this.value = formatarTelefone(this.value)">
                         </div>
                     </div>
                     <div class="row">
                        <div class="col-md-6 mb-3">
                           <label class="form-label">Número do RG <span class="text-danger">*</span></label>
                           <input type="text" name="rg_numero" class="form-control" value="<?= htmlspecialchars($p['rg_numero'] ?? '') ?>" required>
                         </div>
                         <div class="col-md-6 mb-3">
                           <label class="form-label">PIS/PASEP (Opcional)</label>
                           <input type="text" name="pis_pasep" class="form-control" value="<?= htmlspecialchars($p['pis_pasep'] ?? '') ?>" placeholder="Ex: 123.45678.90-1">
                         </div>
                     </div>
                 </div>
             </div>

             <hr>
             <h6 class="text-primary mb-3">Endereço <span class="text-danger">*</span></h6>
              <div class="row">
                <div class="col-md-4 mb-3">
                    <label for="cep" class="form-label">CEP</label>
                    <input type="text" class="form-control" id="cep" name="cep" maxlength="9" required value="<?= htmlspecialchars($p['cep'] ?? '') ?>" onblur="buscarCepPerfilPrestador()">
                    <span id="loading-cep-perfil" class="loading-cep">Buscando...</span>
                    <span id="msg-cep-perfil" class="text-danger small"></span>
                </div>
                 <div class="col-md-8 mb-3">
                    <label for="endereco" class="form-label">Endereço (Rua/Av.)</label>
                    <input type="text" class="form-control" id="endereco" name="endereco" required value="<?= htmlspecialchars($p['endereco'] ?? '') ?>">
                </div>
            </div>
            <div class="row">
                <div class="col-md-4 mb-3">
                    <label for="numero" class="form-label">Número</label>
                    <input type="text" class="form-control" id="numero" name="numero" required value="<?= htmlspecialchars($p['numero'] ?? '') ?>" inputmode="numeric" pattern="[0-9]*">
                </div>
                 <div class="col-md-4 mb-3">
                    <label for="complemento" class="form-label">Complemento</label>
                    <input type="text" class="form-control" id="complemento" name="complemento" value="<?= htmlspecialchars($p['complemento'] ?? '') ?>">
                </div>
                <div class="col-md-4 mb-3">
                    <label for="bairro" class="form-label">Bairro</label>
                    <input type="text" class="form-control" id="bairro" name="bairro" required value="<?= htmlspecialchars($p['bairro'] ?? '') ?>">
                </div>
            </div>
             <div class="row">
                <div class="col-md-8 mb-3">
                    <label for="cidade" class="form-label">Cidade</label>
                    <input type="text" class="form-control" id="cidade" name="cidade" required value="<?= htmlspecialchars($p['cidade'] ?? '') ?>">
                </div>
                <div class="col-md-4 mb-3">
                    <label for="estado" class="form-label">Estado (UF)</label>
                    <input type="text" class="form-control" id="estado" name="estado" maxlength="2" required value="<?= htmlspecialchars($p['estado'] ?? '') ?>">
                </div>
            </div>
             <div class="row">
                <div class="col-md-6 mb-3">
                    <label for="latitude_perfil" class="form-label">Latitude</label>
                    <input type="text" class="form-control bg-light" id="latitude_perfil" name="latitude" value="<?= htmlspecialchars($p['latitude'] ?? '') ?>" readonly title="Obtida automaticamente ao salvar o endereço.">
                </div>
                <div class="col-md-6 mb-3">
                    <label for="longitude_perfil" class="form-label">Longitude</label>
                    <input type="text" class="form-control bg-light" id="longitude_perfil" name="longitude" value="<?= htmlspecialchars($p['longitude'] ?? '') ?>" readonly title="Obtida automaticamente ao salvar o endereço.">
                </div>
                <small class="text-muted px-3">As coordenadas são obtidas automaticamente ao salvar um endereço válido. Elas são usadas para cálculo de distância.</small>
            </div>

            <hr>
            <h6 class="text-primary mb-3">Documentação e Expediente</h6>
            <?php $maxMbPrest = round(FREEFLEX_MAX_UPLOAD_BYTES_PRESTADOR / (1024 * 1024), 0); ?>
            <p class="small text-muted mb-3">Cada arquivo (PDF ou imagem) pode ter até aproximadamente <strong><?= (int) $maxMbPrest ?> MB</strong>. PDFs digitalizados muito grandes podem precisar ser comprimidos antes do envio.</p>
            <div class="row">
                 <div class="col-md-6">
                     <h6 class="text-secondary">Documento de Identificação (Arquivo) <span class="text-danger">*</span></h6>
                      <div class="form-check mb-2">
                         <input class="form-check-input" type="radio" name="tipo_identificacao" id="tipo_ident_cnh" value="cnh" onchange="toggleIdentificacaoFields()" <?= $p['possui_cnh'] ? 'checked' : '' ?>>
                         <label class="form-check-label" for="tipo_ident_cnh">Possuo CNH</label>
                         <input type="hidden" name="possui_cnh" id="hidden_possui_cnh" value="<?= $p['possui_cnh'] ? '1' : '0' ?>">
                     </div>
                     <div class="form-check mb-2">
                         <input class="form-check-input" type="radio" name="tipo_identificacao" id="tipo_ident_rg" value="rg" onchange="toggleIdentificacaoFields()" <?= !$p['possui_cnh'] ? 'checked' : '' ?>>
                         <label class="form-check-label" for="tipo_ident_rg">Possuo RG (Sem CNH)</label>
                         <input type="hidden" name="possui_rg" id="hidden_possui_rg" value="<?= !$p['possui_cnh'] ? '1' : '0' ?>">
                     </div>

                     <div id="cnh_fields" style="display: <?= $p['possui_cnh'] ? 'block' : 'none' ?>;">
                         <div class="form-check mb-3">
                             <input class="form-check-input" type="checkbox" name="cnh_digital" value="1" id="cnh_digital_chk" <?= $p['cnh_digital'] ? 'checked' : '' ?> onchange="toggleCnhDigitalUI()">
                             <label class="form-check-label" for="cnh_digital_chk">Minha CNH é <strong>digital</strong> (um único arquivo PDF ou imagem, ex.: exportado do app gov.br)</label>
                         </div>
                         <div class="mb-3" id="wrap_cnh_frente">
                             <label for="cnh_frente" class="form-label" id="label_cnh_frente">CNH - Frente (Arquivo) <span class="text-danger">*</span></label>
                             <input type="file" name="cnh_frente" id="cnh_frente" class="form-control form-control-sm" accept=".pdf,.jpg,.jpeg,.png">
                             <?php if (!empty($p['cnh_frente_path']) && file_exists($p['cnh_frente_path'])): ?>
                                 <small><a href="<?= htmlspecialchars($p['cnh_frente_path']) ?>" target="_blank">Ver atual</a></small>
                             <?php elseif($p['possui_cnh']): ?>
                                <small class="text-danger">Upload obrigatório</small>
                             <?php endif; ?>
                         </div>
                         <div class="mb-3" id="wrap_cnh_verso">
                             <label for="cnh_verso" class="form-label">CNH - Verso (Arquivo) <span class="text-danger">*</span></label>
                             <input type="file" name="cnh_verso" id="cnh_verso" class="form-control form-control-sm" accept=".pdf,.jpg,.jpeg,.png">
                             <?php if (!empty($p['cnh_verso_path']) && file_exists($p['cnh_verso_path'])): ?>
                                  <small><a href="<?= htmlspecialchars($p['cnh_verso_path']) ?>" target="_blank">Ver atual</a></small>
                             <?php elseif($p['possui_cnh'] && !$p['cnh_digital']): ?>
                                <small class="text-danger">Upload obrigatório</small>
                             <?php endif; ?>
                         </div>
                         <div class="mb-3">
                             <label class="form-label" for="numero_cnh_opcional">Número da CNH (Opcional)</label>
                             <input type="text" name="numero_cnh_opcional" id="numero_cnh_opcional" class="form-control" value="<?= htmlspecialchars($p['numero_cnh'] ?? '') ?>">
                              <small class="text-muted">Campo informativo.</small>
                         </div>
                     </div>

                     <div id="rg_fields" style="display: <?= !$p['possui_cnh'] ? 'block' : 'none' ?>;">
                         <div class="mb-3">
                             <label for="rg_frente" class="form-label">RG - Frente (Arquivo) <span class="text-danger">*</span></label>
                             <input type="file" name="rg_frente" id="rg_frente" class="form-control form-control-sm" accept=".pdf,.jpg,.jpeg,.png">
                             <?php if (!empty($p['rg_frente_path']) && file_exists($p['rg_frente_path'])): ?>
                                 <small><a href="<?= htmlspecialchars($p['rg_frente_path']) ?>" target="_blank">Ver atual</a></small>
                             <?php elseif(!$p['possui_cnh']): ?>
                                <small class="text-danger">Upload Obrigatório</small>
                             <?php endif; ?>
                         </div>
                         <div class="mb-3">
                             <label for="rg_verso" class="form-label">RG - Verso (Arquivo) <span class="text-danger">*</span></label>
                             <input type="file" name="rg_verso" id="rg_verso" class="form-control form-control-sm" accept=".pdf,.jpg,.jpeg,.png">
                             <?php if (!empty($p['rg_verso_path']) && file_exists($p['rg_verso_path'])): ?>
                                  <small><a href="<?= htmlspecialchars($p['rg_verso_path']) ?>" target="_blank">Ver atual</a></small>
                             <?php elseif(!$p['possui_cnh']): ?>
                                <small class="text-danger">Upload Obrigatório</small>
                             <?php endif; ?>
                         </div>
                     </div>
                 </div>
                 <div class="col-md-6">
                     <h6 class="text-secondary">MEI</h6>
                     <?php $tem_mei = !empty(trim($p['cnpj_mei'] ?? '')); ?>
                     <div class="form-check mb-2">
                         <input class="form-check-input" type="checkbox" id="sou_mei" name="sou_mei" onchange="toggleMEIFields()" <?= $tem_mei ? 'checked' : '' ?>>
                         <label class="form-check-label" for="sou_mei">Sou MEI</label>
                     </div>
                     <div id="mei_fields" style="display: <?= $tem_mei ? 'block' : 'none' ?>;">
                         <div class="mb-3">
                             <label for="cnpj_mei" class="form-label">CNPJ (MEI) <span class="text-danger">*</span></label>
                             <input type="text" class="form-control" name="cnpj_mei" id="cnpj_mei" value="<?= htmlspecialchars(formatarCNPJ_PHP($p['cnpj_mei'] ?? '')) ?>" oninput="this.value = formatCNPJInput(this.value)" maxlength="18" <?= $tem_mei ? '' : 'disabled' ?>>
                         </div>
                         <div class="mb-3">
                             <label for="ccmei_pdf" class="form-label">CCMEI (Certificado) 
                                <?php if(!empty($p['cnpj_mei'])): ?> <span class="text-danger">*</span> <?php endif; ?>
                             </label>
                             <input type="file" name="ccmei_pdf" id="ccmei_pdf" class="form-control form-control-sm" accept=".pdf">
                             <?php if (!empty($p['ccmei_path']) && file_exists($p['ccmei_path'])): ?>
                                  <small><a href="<?= htmlspecialchars($p['ccmei_path']) ?>" target="_blank">Ver atual</a></small>
                             <?php elseif(!empty($p['cnpj_mei'])): ?>
                                <small class="text-danger">Upload Obrigatório (PDF)</small>
                             <?php endif; ?>
                             <a href="https://solucoes.receita.fazenda.gov.br/servicos/cnpjreva/cnpjreva_solicitacao.asp" target="_blank" class="btn btn-sm btn-outline-secondary mt-2">
                                 <i class="fas fa-external-link-alt"></i> Emitir CCMEI (Receita Federal)
                             </a>
                         </div>
                     </div>
                     <hr class="my-3">
                      <h6 class="text-secondary">Expediente</h6>
                      <div class="row">
                         <div class="col-6 mb-3">
                           <label class="form-label">Início</label>
                           <input type="time" name="inicio_expediente" class="form-control" value="<?= htmlspecialchars($p['inicio_expediente'] ?? '08:00') ?>">
                         </div>
                         <div class="col-6 mb-3">
                           <label class="form-label">Fim</label>
                           <input type="time" name="fim_expediente" class="form-control" value="<?= htmlspecialchars($p['fim_expediente'] ?? '18:00') ?>">
                         </div>
                         <small class="text-muted px-3">Define o horário padrão visível no seu calendário.</small>
                     </div>
                 </div>
            </div>

             <hr>
             <h6 class="text-primary mb-3">Outros Documentos</h6>
             <div id="lista-outros-docs" class="mb-3">
                 <?php if (empty($outros_docs_array)): ?>
                     <p class="text-muted small">Nenhum documento adicional enviado.</p>
                 <?php else: ?>
                     <ul class="list-group list-group-flush">
                         <?php foreach ($outros_docs_array as $doc): ?>
                             <li class="list-group-item d-flex justify-content-between align-items-center" id="doc-<?= $doc['id'] ?>">
                                 <a href="<?= htmlspecialchars($doc['path']) ?>" target="_blank">
                                     <i class="fas fa-file-alt"></i> <?= htmlspecialchars($doc['nome']) ?>
                                 </a>
                                 <button type="button" class="btn btn-sm btn-outline-danger" onclick="removerDocumento(<?= $doc['id'] ?>, '<?= htmlspecialchars($doc['nome'], ENT_QUOTES) ?>')">
                                     <i class="fas fa-trash-alt"></i>
                                 </button>
                             </li>
                         <?php endforeach; ?>
                     </ul>
                 <?php endif; ?>
             </div>
             <div class="mb-3">
                 <label for="outros_docs" class="form-label">Adicionar Documento(s)</label>
                 <input type="file" name="outros_docs[]" id="outros_docs" class="form-control form-control-sm" multiple accept=".pdf,.doc,.docx,.jpg,.jpeg,.png">
                 <small class="form-text text-muted">Você pode selecionar múltiplos arquivos. Formatos permitidos: PDF, DOC, DOCX, JPG, PNG.</small>
             </div>


             <hr>
             <button type="submit" class="btn btn-primary"><i class="fas fa-save"></i> Salvar Alterações</button>
             <a href="painel_prestador.php" class="btn btn-secondary ms-2">Cancelar</a>
           </form>
    </div>
</div>

<style>
    .loading-cep { font-size: 0.8em; color: #6c757d; display: none; }
</style>

<script>
    function formatarTelefone(value) {
        if (!value) return "";
        value = value.replace(/\D/g,'');
        value = value.replace(/(\d{2})(\d)/,"($1) $2");
        value = value.replace(/(\d{5})(\d)/,"$1-$2");
        value = value.replace(/(\d{4})-(\d)(\d{4})/, "$1$2-$3");
        return value;
    }
    
    function formatCNPJInput(value) { // Adicionada função para máscara de CNPJ
        value = value.replace(/\D/g, "");
        value = value.slice(0, 14);
        let maskedValue = value;
        if (value.length > 12) {
            maskedValue = value.replace(/(\d{2})(\d{3})(\d{3})(\d{4})(\d{2})/, "$1.$2.$3/$4-$5");
        } else if (value.length > 8) {
            maskedValue = value.replace(/(\d{2})(\d{3})(\d{3})(\d{1,4})/, "$1.$2.$3/$4");
        } else if (value.length > 5) {
            maskedValue = value.replace(/(\d{2})(\d{3})(\d{1,3})/, "$1.$2.$3");
        } else if (value.length > 2) {
            maskedValue = value.replace(/(\d{2})(\d{1,3})/, "$1.$2");
        }
        return maskedValue;
    }

  function toggleCnhDigitalUI() {
    const chk = document.getElementById('cnh_digital_chk');
    const wrapVerso = document.getElementById('wrap_cnh_verso');
    const lblFrente = document.getElementById('label_cnh_frente');
    const inputVerso = document.getElementById('cnh_verso');
    if (!chk || !wrapVerso || !lblFrente) return;
    if (chk.checked) {
        wrapVerso.style.display = 'none';
        lblFrente.innerHTML = 'CNH digital — arquivo único (PDF ou imagem) <span class="text-danger">*</span>';
        if (inputVerso) { inputVerso.value = ''; inputVerso.removeAttribute('required'); }
    } else {
        wrapVerso.style.display = 'block';
        lblFrente.innerHTML = 'CNH - Frente (Arquivo) <span class="text-danger">*</span>';
    }
  }

  function toggleIdentificacaoFields() {
    const cnhRadio = document.getElementById('tipo_ident_cnh');
    const rgRadio = document.getElementById('tipo_ident_rg');
    const cnhFieldsDiv = document.getElementById('cnh_fields');
    const rgFieldsDiv = document.getElementById('rg_fields');
    const hiddenPossuiCnh = document.getElementById('hidden_possui_cnh');
    const hiddenPossuiRg = document.getElementById('hidden_possui_rg');
    const chkDigital = document.getElementById('cnh_digital_chk');

    if (cnhRadio.checked) {
        cnhFieldsDiv.style.display = 'block';
        rgFieldsDiv.style.display = 'none';
        hiddenPossuiCnh.value = '1';
        hiddenPossuiRg.value = '0';
        document.getElementById('rg_frente').value = '';
        document.getElementById('rg_verso').value = '';
        toggleCnhDigitalUI();
    } else if (rgRadio.checked) {
        cnhFieldsDiv.style.display = 'none';
        rgFieldsDiv.style.display = 'block';
        hiddenPossuiCnh.value = '0';
        hiddenPossuiRg.value = '1';
        document.getElementById('cnh_frente').value = '';
        document.getElementById('cnh_verso').value = '';
        document.getElementById('numero_cnh_opcional').value = '';
        if (chkDigital) { chkDigital.checked = false; }
    }
  }


  function toggleMEIFields() {
      const check = document.getElementById('sou_mei');
      const fieldsDiv = document.getElementById('mei_fields');
      const cnpjInput = document.getElementById('cnpj_mei');
      fieldsDiv.style.display = check.checked ? 'block' : 'none';
      cnpjInput.disabled = !check.checked;
      cnpjInput.required = check.checked;
      if (!check.checked) {
          cnpjInput.value = '';
      }
  }

  document.addEventListener('DOMContentLoaded', () => {
      toggleIdentificacaoFields();
      toggleCnhDigitalUI();
      toggleMEIFields();
  });

  function previewImage(event) {
     const reader = new FileReader();
     reader.onload = function(){
       const output = document.getElementById('previewFoto');
       output.src = reader.result;
     };
     if (event.target.files[0]) {
        reader.readAsDataURL(event.target.files[0]);
     }
   }

   function limparFormularioEnderecoPerfilPrestador(keepCep = false) {
        document.getElementById('endereco').value = '';
        document.getElementById('bairro').value = '';
        document.getElementById('cidade').value = '';
        document.getElementById('estado').value = '';
        document.getElementById('numero').value = '';
        document.getElementById('complemento').value = '';
        if (!keepCep) { document.getElementById('cep').value = ''; }
    }

    async function buscarCepPerfilPrestador() {
        const cepInput = document.getElementById('cep');
        const cep = cepInput.value.replace(/\D/g, '');
        const loadingSpan = document.getElementById('loading-cep-perfil');
        const msgCepSpan = document.getElementById('msg-cep-perfil');
        msgCepSpan.textContent = '';
        
        if (cep.length !== 8) {
            if (cep.length > 0) msgCepSpan.textContent = 'CEP inválido.';
            limparFormularioEnderecoPerfilPrestador(true);
            return;
        }

        loadingSpan.style.display = 'inline';
        limparFormularioEnderecoPerfilPrestador(true);

        try {
            const response = await fetch(`https://brasilapi.com.br/api/cep/v1/${cep}`);
            loadingSpan.style.display = 'none';

            if (!response.ok) {
                throw new Error('CEP não encontrado ou erro na API.');
            }

            const data = await response.json();
            document.getElementById('endereco').value = data.street || '';
            document.getElementById('bairro').value = data.neighborhood || '';
            document.getElementById('cidade').value = data.city || '';
            document.getElementById('estado').value = data.state || '';
            document.getElementById('numero').focus();

        } catch (error) {
            loadingSpan.style.display = 'none';
            msgCepSpan.textContent = 'CEP não encontrado. Preencha o endereço manualmente.';
            console.error('Erro BrasilAPI:', error);
            limparFormularioEnderecoPerfilPrestador(true);
        }
    }

    function removerDocumento(docId, docNome) {
        if (confirm(`Tem certeza que deseja remover o documento "${docNome}"?`)) {
             fetch('remover_documento_prestador.php', {
                 method: 'POST',
                 headers: {
                     'Content-Type': 'application/x-www-form-urlencoded',
                 },
                 body: `doc_id=${docId}` 
             })
             .then(response => response.json())
             .then(data => {
                 if (data.success) {
                     const itemRemover = document.getElementById(`doc-${docId}`);
                     if (itemRemover) {
                         itemRemover.remove();
                     }
                     alert('Documento removido com sucesso!');
                     if(document.querySelectorAll('#lista-outros-docs .list-group-item').length === 0){
                        document.getElementById('lista-outros-docs').innerHTML = '<p class="text-muted small">Nenhum documento adicional enviado.</p>';
                     }
                 } else {
                     alert('Erro ao remover o documento: ' + (data.message || 'Erro desconhecido'));
                 }
             })
             .catch(error => {
                 console.error('Erro na requisição para remover documento:', error);
                 alert('Erro de conexão ao tentar remover o documento.');
             });
        }
    }

</script>

<?php include 'footer_prestador.php'; ?>