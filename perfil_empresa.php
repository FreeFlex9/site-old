<?php
require_once 'header_empresa.php'; 

if (!function_exists('formatarCNPJ_PHP')) {
    function formatarCNPJ_PHP($cnpj) {
        $cnpj = preg_replace("/\D/", '', $cnpj ?? '');
        if (strlen($cnpj) != 14) return $cnpj;
        return substr($cnpj, 0, 2) . '.' . substr($cnpj, 2, 3) . '.' . substr($cnpj, 5, 3) . '/' . substr($cnpj, 8, 4) . '-' . substr($cnpj, 12, 2);
    }
}

$empresa_id = $_SESSION['empresa_id'];
$mensagem_sucesso = '';
$mensagem_erro = '';
$aviso_coords = ''; 

$base_upload_dir = 'uploads/';
$cartao_cnpj_upload_dir = $base_upload_dir . 'cartao_cnpj/';
if (!is_dir($cartao_cnpj_upload_dir)) @mkdir($cartao_cnpj_upload_dir, 0777, true);

if (!defined('FREEFLEX_MAX_UPLOAD_BYTES_EMPRESA')) {
    define('FREEFLEX_MAX_UPLOAD_BYTES_EMPRESA', 10 * 1024 * 1024);
}

if (!function_exists('mensagem_erro_upload_php')) {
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
}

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

function processarUploadEmpresa($fileInputName, $uploadDir, $prefixo, $idUsuario, $allowedExt = ['pdf', 'jpg', 'jpeg', 'png']) {
    if (isset($_FILES[$fileInputName]) && $_FILES[$fileInputName]['error'] === UPLOAD_ERR_OK) {
        $size = (int) ($_FILES[$fileInputName]['size'] ?? 0);
        if ($size > FREEFLEX_MAX_UPLOAD_BYTES_EMPRESA) {
            $maxMb = round(FREEFLEX_MAX_UPLOAD_BYTES_EMPRESA / (1024 * 1024), 1);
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
        $mensagem_erro = 'Os dados enviados são muito grandes para o servidor (limite de upload). Reduza o tamanho dos arquivos ou entre em contato com o suporte.';
    }
    if (!$post_provavelmente_estourado) {
    $nome = trim($_POST['nome_fantasia'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $telefone = trim($_POST['telefone'] ?? '');

    $cep = trim($_POST['cep'] ?? '');
    $endereco = trim($_POST['endereco'] ?? '');
    $numero = trim($_POST['numero'] ?? '');
    $complemento = trim($_POST['complemento'] ?? null);
    $bairro = trim($_POST['bairro'] ?? '');
    $cidade = trim($_POST['cidade'] ?? '');
    $estado = trim($_POST['estado'] ?? '');

    $stmt_path_cnpj = $pdo->prepare("SELECT cartao_cnpj_path, status_aprovacao FROM empresas WHERE id = ?");
    $stmt_path_cnpj->execute([$empresa_id]);
    $dados_empresa_db = $stmt_path_cnpj->fetch(PDO::FETCH_ASSOC);
    $cartao_cnpj_path_db = $dados_empresa_db['cartao_cnpj_path'] ?? null;
    $status_aprovacao_atual = $dados_empresa_db['status_aprovacao'];

    if (empty($nome) || empty($email) || empty($telefone) || empty($cep) || empty($endereco) || empty($numero) || empty($bairro) || empty($cidade) || empty($estado)) {
        $mensagem_erro = "Nome Fantasia, Email, Telefone e todos os campos de endereço (exceto complemento) são obrigatórios.";
    } else {
        $upload_cartao_cnpj = processarUploadEmpresa('cartao_cnpj', $cartao_cnpj_upload_dir, 'cnpj', $empresa_id);
        if (is_array($upload_cartao_cnpj) && isset($upload_cartao_cnpj['erro'])) {
             $mensagem_erro .= (empty($mensagem_erro) ? '' : '<br>') . $upload_cartao_cnpj['erro'];
        } elseif (is_string($upload_cartao_cnpj)) {
            if ($cartao_cnpj_path_db && file_exists($cartao_cnpj_path_db)) { @unlink($cartao_cnpj_path_db); }
            $cartao_cnpj_path_db = $upload_cartao_cnpj;
        } elseif (empty($cartao_cnpj_path_db) && ($status_aprovacao_atual === 'pendente' || $status_aprovacao_atual === 'rejeitado')) {
            $mensagem_erro .= (empty($mensagem_erro) ? '' : '<br>') . "O envio do Cartão CNPJ é obrigatório para aprovação.";
        }

        if (empty($mensagem_erro)) { 
            $latitude = null;
            $longitude = null;
            $coords = get_coordinates_from_address_curl($endereco, $numero, $cidade, $estado);
            if ($coords) {
                $latitude = $coords['lat'];
                $longitude = $coords['lon'];
            } else {
                 $aviso_coords = "Atenção: Não foi possível obter as coordenadas geográficas para o endereço informado. O cálculo de distância pode não funcionar corretamente.";
            }

            try {
                $novo_status_aprovacao = $status_aprovacao_atual;
                if ($status_aprovacao_atual === 'rejeitado' && !empty($cartao_cnpj_path_db)) {
                    $novo_status_aprovacao = 'pendente';
                }

                $stmt = $pdo->prepare("UPDATE empresas SET
                                        nome_fantasia = ?, email = ?, telefone = ?,
                                        cep = ?, endereco = ?, numero = ?, complemento = ?,
                                        bairro = ?, cidade = ?, estado = ?,
                                        latitude = ?, longitude = ?, cartao_cnpj_path = ?, status_aprovacao = ?
                                     WHERE id = ?");
                $stmt->execute([
                    $nome, $email, $telefone,
                    $cep, $endereco, $numero, $complemento, $bairro, $cidade, $estado,
                    $latitude, $longitude, $cartao_cnpj_path_db, $novo_status_aprovacao,
                    $empresa_id
                ]);

                $_SESSION['empresa_nome'] = $nome;
                $_SESSION['status_aprovacao'] = $novo_status_aprovacao; 
                $mensagem_sucesso = "Perfil atualizado com sucesso.";
                 if ($aviso_coords) $mensagem_sucesso .= " " . $aviso_coords; 
                 if ($novo_status_aprovacao === 'pendente' && $status_aprovacao_atual === 'rejeitado') {
                    $mensagem_sucesso .= " Seu cadastro voltou para análise.";
                 }


            } catch (PDOException $e) {
                 if ($e->errorInfo[1] == 1062) {
                    $mensagem_erro = "Erro ao atualizar perfil: O e-mail informado já está em uso por outra conta.";
                 } else {
                     $mensagem_erro = "Erro ao atualizar perfil no banco de dados. Tente novamente.";
                     error_log("Erro DB perfil empresa: " . $e->getMessage());
                 }
            }
        } 
    } 
    }

} 

$stmt = $pdo->prepare("SELECT nome_fantasia, cnpj, email, telefone,
                            cep, endereco, numero, complemento, bairro, cidade, estado,
                            latitude, longitude, cartao_cnpj_path, status_aprovacao, motivo_rejeicao
                       FROM empresas WHERE id = ?");
$stmt->execute([$empresa_id]);
$empresa = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$empresa) {
    echo "<div class='alert alert-danger'>Erro: Empresa não encontrada.</div>";
    include 'footer_empresa.php';
    exit;
}

$tem_coords_validas = ($empresa['latitude'] !== null && $empresa['longitude'] !== null);
$status_aprovacao_atual_db = $empresa['status_aprovacao'];
$motivo_rejeicao_db = $empresa['motivo_rejeicao'];

if (isset($_SESSION['aviso_pendencia'])) {
    $mensagem_erro = $_SESSION['aviso_pendencia'] . (empty($mensagem_erro) ? '' : '<br>' . $mensagem_erro);
    unset($_SESSION['aviso_pendencia']);
}

?>

<!-- Page Heading -->
<h1 class="h3 mb-4 text-gray-800">Perfil da Empresa</h1>

<?php if (!empty($mensagem_sucesso)): ?>
<div class="alert alert-success alert-dismissible fade show" role="alert">
  <?= htmlspecialchars($mensagem_sucesso) ?>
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
        <i class="fas fa-info-circle"></i> Seu cadastro está <strong>pendente de aprovação</strong>. Por favor, envie o Cartão CNPJ abaixo. A análise será feita pelo administrador.
    </div>
<?php elseif ($status_aprovacao_atual_db === 'rejeitado'): ?>
    <div class="alert alert-danger" role="alert">
        <i class="fas fa-exclamation-triangle"></i> Seu cadastro foi <strong>rejeitado</strong>.
        <?php if (!empty($motivo_rejeicao_db)): ?>
            <br><strong>Motivo:</strong> <?= nl2br(htmlspecialchars($motivo_rejeicao_db)) ?>
        <?php endif; ?>
        <br>Por favor, corrija as pendências e envie os documentos novamente.
    </div>
<?php elseif ($status_aprovacao_atual_db === 'aprovado' && !$tem_coords_validas && empty($mensagem_sucesso) && empty($mensagem_erro)): ?>
<div class="alert alert-warning" role="alert">
    Atenção: Seu endereço não possui coordenadas geográficas cadastradas. Funções de distância podem não funcionar. Verifique o endereço e salve novamente para tentar obtê-las.
</div>
<?php endif; ?>


<div class="card shadow mb-4">
    <div class="card-header py-3">
        <h6 class="m-0 font-weight-bold text-primary">Informações da Empresa</h6>
    </div>
    <div class="card-body">
        <form method="POST" id="perfilEmpresaForm" enctype="multipart/form-data">
            <div class="row">
                <div class="col-md-6 mb-3">
                    <label class="form-label">Nome Fantasia <span class="text-danger">*</span></label>
                    <input type="text" name="nome_fantasia" class="form-control" value="<?= htmlspecialchars($empresa['nome_fantasia']) ?>" required>
                </div>
                <div class="col-md-6 mb-3">
                    <label class="form-label">CNPJ</label>
                    <input type="text" class="form-control" value="<?= htmlspecialchars(formatarCNPJ_PHP($empresa['cnpj'])) ?>" disabled readonly>
                     <small class="form-text text-muted">O CNPJ não pode ser alterado.</small>
                </div>
            </div>
            <div class="row">
                <div class="col-md-6 mb-3">
                    <label class="form-label">Email <span class="text-danger">*</span></label>
                    <input type="email" name="email" class="form-control" value="<?= htmlspecialchars($empresa['email']) ?>" required>
                </div>
                <div class="col-md-6 mb-3">
                    <label class="form-label">Telefone <span class="text-danger">*</span></label>
                    <input type="text" name="telefone" class="form-control" value="<?= htmlspecialchars($empresa['telefone']) ?>" required placeholder="(XX) XXXXX-XXXX" maxlength="15" oninput="this.value = formatarTelefone(this.value)">
                </div>
            </div>

            <hr>
            <h6 class="text-primary mb-3">Endereço <span class="text-danger">*</span></h6>
            <div class="row">
                <div class="col-md-4 mb-3">
                    <label for="cep_perfil" class="form-label">CEP</label>
                    <input type="text" class="form-control" id="cep_perfil" name="cep" maxlength="9" required value="<?= htmlspecialchars($empresa['cep'] ?? '') ?>" onblur="buscarCepPerfilEmpresa()">
                    <span id="loading-cep-perfil" class="loading-cep">Buscando...</span>
                    <span id="msg-cep-perfil" class="text-danger small"></span>
                </div>
                 <div class="col-md-8 mb-3">
                    <label for="endereco_perfil" class="form-label">Endereço (Rua/Av.)</label>
                    <input type="text" class="form-control" id="endereco_perfil" name="endereco" required value="<?= htmlspecialchars($empresa['endereco'] ?? '') ?>">
                </div>
            </div>
            <div class="row">
                <div class="col-md-4 mb-3">
                    <label for="numero_perfil" class="form-label">Número</label>
                    <input type="text" class="form-control" id="numero_perfil" name="numero" required value="<?= htmlspecialchars($empresa['numero'] ?? '') ?>" inputmode="numeric" pattern="[0-9]*">
                </div>
                 <div class="col-md-4 mb-3">
                    <label for="complemento_perfil" class="form-label">Complemento</label>
                    <input type="text" class="form-control" id="complemento_perfil" name="complemento" value="<?= htmlspecialchars($empresa['complemento'] ?? '') ?>">
                </div>
                <div class="col-md-4 mb-3">
                    <label for="bairro_perfil" class="form-label">Bairro</label>
                    <input type="text" class="form-control" id="bairro_perfil" name="bairro" required value="<?= htmlspecialchars($empresa['bairro'] ?? '') ?>">
                </div>
            </div>
             <div class="row">
                <div class="col-md-8 mb-3">
                    <label for="cidade_perfil" class="form-label">Cidade</label>
                    <input type="text" class="form-control" id="cidade_perfil" name="cidade" required value="<?= htmlspecialchars($empresa['cidade'] ?? '') ?>">
                </div>
                <div class="col-md-4 mb-3">
                    <label for="estado_perfil" class="form-label">Estado (UF)</label>
                    <input type="text" class="form-control" id="estado_perfil" name="estado" maxlength="2" required value="<?= htmlspecialchars($empresa['estado'] ?? '') ?>">
                </div>
            </div>
             <div class="row">
                <div class="col-md-6 mb-3">
                    <label for="latitude_perfil" class="form-label">Latitude</label>
                    <input type="text" class="form-control bg-light" id="latitude_perfil" name="latitude" value="<?= htmlspecialchars($empresa['latitude'] ?? '') ?>" readonly title="Obtida automaticamente ao salvar o endereço.">
                </div>
                <div class="col-md-6 mb-3">
                    <label for="longitude_perfil" class="form-label">Longitude</label>
                    <input type="text" class="form-control bg-light" id="longitude_perfil" name="longitude" value="<?= htmlspecialchars($empresa['longitude'] ?? '') ?>" readonly title="Obtida automaticamente ao salvar o endereço.">
                </div>
                 <small class="text-muted px-3">As coordenadas são obtidas automaticamente ao salvar um endereço válido. Elas são usadas para cálculo de distância.</small>
            </div>
            
            <hr>
            <h6 class="text-primary mb-3">Documentação da Empresa</h6>
            <div class="mb-3">
                <label for="cartao_cnpj" class="form-label">Cartão CNPJ (PDF, JPG, PNG) 
                    <?php if ($status_aprovacao_atual_db === 'pendente' || $status_aprovacao_atual_db === 'rejeitado'): ?>
                        <span class="text-danger">* Obrigatório para aprovação</span>
                    <?php endif; ?>
                </label>
                <input type="file" name="cartao_cnpj" id="cartao_cnpj" class="form-control" accept=".pdf,.jpg,.jpeg,.png">
                <?php if (!empty($empresa['cartao_cnpj_path']) && file_exists($empresa['cartao_cnpj_path'])): ?>
                    <small class="d-block mt-1">Atual: <a href="<?= htmlspecialchars($empresa['cartao_cnpj_path']) ?>" target="_blank">Ver Cartão CNPJ</a></small>
                <?php elseif ($status_aprovacao_atual_db === 'pendente' || $status_aprovacao_atual_db === 'rejeitado'): ?>
                    <small class="d-block mt-1 text-danger">Nenhum Cartão CNPJ enviado. O envio é obrigatório.</small>
                <?php endif; ?>
                <small class="form-text text-muted">Envie o comprovante de inscrição e de situação cadastral do CNPJ.</small>
                 <a href="https://solucoes.receita.fazenda.gov.br/servicos/cnpjreva/cnpjreva_solicitacao.asp" target="_blank" class="btn btn-sm btn-outline-secondary mt-2">
                     <i class="fas fa-external-link-alt"></i> Emitir Comprovante (Receita Federal)
                 </a>
            </div>


            <hr>
            <button type="submit" class="btn btn-primary"><i class="fas fa-save"></i> Salvar Alterações</button>
            <a href="painel_empresa.php" class="btn btn-secondary ms-2">Cancelar</a>
        </form>
    </div>
</div>

<style>
    .loading-cep {
        font-size: 0.8em;
        color: #6c757d;
        display: none; 
    }
</style>

<script>
    function formatarTelefone(value) {
        if (!value) return "";
        value = value.replace(/\D/g,'');
        value = value.replace(/(\d{2})(\d)/,"($1) $2");
        value = value.replace(/(\d)(\d{4})$/,"$1-$2");
        return value;
    }

    function limparFormularioEnderecoPerfilEmpresa(keepCep = false) {
        document.getElementById('endereco_perfil').value = '';
        document.getElementById('bairro_perfil').value = '';
        document.getElementById('cidade_perfil').value = '';
        document.getElementById('estado_perfil').value = '';
        document.getElementById('numero_perfil').value = '';
        document.getElementById('complemento_perfil').value = '';
         if (!keepCep) {
            document.getElementById('cep_perfil').value = '';
        }
    }

    async function buscarCepPerfilEmpresa() {
        const cepInput = document.getElementById('cep_perfil');
        const cep = cepInput.value.replace(/\D/g, ''); 
        const loadingSpan = document.getElementById('loading-cep-perfil');
        const msgCepSpan = document.getElementById('msg-cep-perfil');
        msgCepSpan.textContent = ''; 

        if (cep.length !== 8) {
            if (cep.length > 0) msgCepSpan.textContent = 'CEP inválido.';
            limparFormularioEnderecoPerfilEmpresa(true);
            return;
        }

        loadingSpan.style.display = 'inline'; 
        limparFormularioEnderecoPerfilEmpresa(true);

        try {
            const response = await fetch(`https://brasilapi.com.br/api/cep/v1/${cep}`);
            loadingSpan.style.display = 'none';

            if (!response.ok) {
                throw new Error('CEP não encontrado ou erro na API.');
            }
            
            const data = await response.json();
            document.getElementById('endereco_perfil').value = data.street || '';
            document.getElementById('bairro_perfil').value = data.neighborhood || '';
            document.getElementById('cidade_perfil').value = data.city || '';
            document.getElementById('estado_perfil').value = data.state || '';
            document.getElementById('numero_perfil').focus();

        } catch(error) {
            loadingSpan.style.display = 'none';
            msgCepSpan.textContent = 'CEP não encontrado. Preencha o endereço manualmente.';
            console.error('Erro BrasilAPI:', error);
            limparFormularioEnderecoPerfilEmpresa(true);
        }
    }

</script>


<?php include 'footer_empresa.php'; ?>