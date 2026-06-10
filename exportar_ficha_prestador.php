<?php
ob_start();
set_time_limit(0);
ignore_user_abort(true);

if (session_status() !== PHP_SESSION_ACTIVE) {
    session_start();
}

require_once 'conexao.php';

define('FPDF_FONTPATH', __DIR__ . '/fpdf/font/');
if (!file_exists(__DIR__ . '/fpdf/fpdf.php')) {
    die('Erro: Biblioteca FPDF nao encontrada. Coloque a biblioteca na pasta /fpdf/ do projeto.');
}
require_once __DIR__ . '/fpdf/fpdf.php';

if (!isset($_SESSION['admin_id'])) {
    die('Acesso negado. Faca login como administrador.');
}

$prestador_id = isset($_GET['id']) ? intval($_GET['id']) : 0;
if ($prestador_id <= 0) {
    die('ID do prestador invalido.');
}

$stmt_prestador = $pdo->prepare(
    "SELECT p.*,
            GROUP_CONCAT(DISTINCT s.nome SEPARATOR ', ') AS servicos_oferecidos,
            GROUP_CONCAT(DISTINCT CONCAT(pd.id, '::', pd.nome_arquivo, '::', pd.caminho_arquivo) SEPARATOR '||') AS outros_documentos_str
     FROM prestadores p
     LEFT JOIN user_servicos us ON p.id = us.prestador_id
     LEFT JOIN servicos s ON us.servico_id = s.id
     LEFT JOIN prestador_documentos pd ON p.id = pd.prestador_id
     WHERE p.id = ?
     GROUP BY p.id"
);
$stmt_prestador->execute([$prestador_id]);
$prestador = $stmt_prestador->fetch(PDO::FETCH_ASSOC);

if (!$prestador) {
    die('Prestador nao encontrado.');
}

$prestador['cnh_digital'] = !empty($prestador['cnh_digital'] ?? 0);
$prestador['possui_cnh'] = !empty($prestador['possui_cnh'] ?? 0);

function safe_utf8_decode($str)
{
    if ($str === null || $str === '') {
        return '';
    }

    if (function_exists('utf8_decode') && !version_compare(PHP_VERSION, '8.2.0', '>=')) {
        return utf8_decode((string) $str);
    }

    if (function_exists('mb_convert_encoding')) {
        return mb_convert_encoding((string) $str, 'ISO-8859-1', 'UTF-8');
    }

    return (string) $str;
}

function formatar_data_cadastro_prestador(array $prestador)
{
    $dataCadastro = $prestador['data_cadastro'] ?? ($prestador['criado_em'] ?? null);
    if (empty($dataCadastro)) {
        return 'N/I';
    }

    $timestamp = strtotime($dataCadastro);
    return $timestamp ? date('d/m/Y H:i', $timestamp) : 'N/I';
}

function criar_nome_seguro($valor, $fallback)
{
    $nome = preg_replace('/[^A-Za-z0-9_-]/', '_', (string) $valor);
    $nome = trim((string) $nome, '_');
    return $nome !== '' ? $nome : $fallback;
}

function coletar_outros_documentos($outrosDocumentosStr)
{
    $documentos = [];
    if (empty($outrosDocumentosStr)) {
        return $documentos;
    }

    foreach (explode('||', $outrosDocumentosStr) as $docStr) {
        $partes = explode('::', $docStr, 3);
        if (count($partes) !== 3) {
            continue;
        }

        $documentos[] = [
            'id' => $partes[0],
            'nome' => $partes[1],
            'path' => $partes[2],
        ];
    }

    return $documentos;
}

class PDF extends FPDF
{
    public function Header()
    {
        $this->SetFont('Arial', 'B', 15);
        $this->Cell(0, 10, 'Ficha Cadastral do Prestador', 0, 1, 'C');
        $this->Ln(5);
    }

    public function Footer()
    {
        $this->SetY(-15);
        $this->SetFont('Arial', 'I', 8);
        $this->Cell(0, 10, safe_utf8_decode('Pagina ') . $this->PageNo() . '/{nb}', 0, 0, 'C');
    }

    public function SectionTitle($title)
    {
        $this->SetFont('Arial', 'B', 12);
        $this->SetFillColor(230, 230, 230);
        $this->Cell(0, 8, safe_utf8_decode($title), 0, 1, 'L', true);
        $this->Ln(2);
    }

    public function Item($label, $value)
    {
        $valor = ($value !== null && $value !== '') ? (string) $value : 'N/I';
        $this->SetFont('Arial', 'B', 10);
        $this->Cell(50, 7, safe_utf8_decode($label . ':'), 0, 0);
        $this->SetFont('Arial', '', 10);
        $this->MultiCell(0, 7, safe_utf8_decode($valor), 0, 'L');
        $this->Ln(1);
    }

    public function FileItem($label, $filePath)
    {
        $this->SetFont('Arial', 'B', 10);
        $this->Cell(50, 7, safe_utf8_decode($label . ':'), 0, 0);
        $this->SetFont('Arial', '', 10);
        if (!empty($filePath) && file_exists($filePath)) {
            $this->Cell(0, 7, safe_utf8_decode(basename($filePath)), 0, 1);
        } else {
            $this->Cell(0, 7, safe_utf8_decode('Nao enviado ou invalido'), 0, 1);
        }
        $this->Ln(1);
    }
}

$outros_docs_array_pdf = coletar_outros_documentos($prestador['outros_documentos_str'] ?? null);

$pdf = new PDF();
$pdf->AliasNbPages();
$pdf->AddPage();
$pdf->SetFont('Arial', '', 10);

if (!empty($prestador['foto_perfil']) && file_exists($prestador['foto_perfil'])) {
    $ext = strtolower(pathinfo($prestador['foto_perfil'], PATHINFO_EXTENSION));
    if (in_array($ext, ['jpg', 'jpeg', 'png'], true)) {
        $pdf->Image($prestador['foto_perfil'], $pdf->GetX() + 150, $pdf->GetY(), 40, 0, strtoupper($ext));
        $pdf->Ln(40);
    }
}

$pdf->SectionTitle('Dados Pessoais');
$pdf->Item('Nome Completo', $prestador['nome'] ?? null);
$pdf->Item('E-mail', $prestador['email'] ?? null);
$pdf->Item('Telefone', $prestador['telefone'] ?? null);
$pdf->Item('CPF', $prestador['cpf'] ?? null);
$pdf->Item('RG (Numero)', $prestador['rg_numero'] ?? null);
$pdf->Item('Data de Cadastro', formatar_data_cadastro_prestador($prestador));
$pdf->Item('Status Aprovacao', isset($prestador['status_aprovacao']) ? ucfirst((string) $prestador['status_aprovacao']) : 'N/I');
if (($prestador['status_aprovacao'] ?? null) === 'rejeitado' && !empty($prestador['motivo_rejeicao'])) {
    $pdf->Item('Motivo Rejeicao', $prestador['motivo_rejeicao']);
}
$pdf->Item('Ativo', !empty($prestador['ativo']) ? 'Sim' : 'Nao');

$pdf->SectionTitle('Endereco');
$pdf->Item('CEP', $prestador['cep'] ?? null);
$pdf->Item('Logradouro', $prestador['endereco'] ?? null);
$pdf->Item('Numero', $prestador['numero'] ?? null);
$pdf->Item('Complemento', $prestador['complemento'] ?? null);
$pdf->Item('Bairro', $prestador['bairro'] ?? null);
$pdf->Item('Cidade', $prestador['cidade'] ?? null);
$pdf->Item('Estado', $prestador['estado'] ?? null);
$pdf->Item('Latitude', $prestador['latitude'] ?? null);
$pdf->Item('Longitude', $prestador['longitude'] ?? null);

$pdf->SectionTitle('Documentacao Profissional');
if ($prestador['possui_cnh']) {
    $pdf->Item('Possui CNH', 'Sim');
    $pdf->Item('CNH digital (arquivo unico)', $prestador['cnh_digital'] ? 'Sim' : 'Nao');
    $pdf->Item('Numero CNH', $prestador['numero_cnh'] ?? null);
    if ($prestador['cnh_digital']) {
        $pdf->FileItem('CNH digital (unico)', $prestador['cnh_frente_path'] ?? null);
    } else {
        $pdf->FileItem('CNH Frente', $prestador['cnh_frente_path'] ?? null);
        $pdf->FileItem('CNH Verso', $prestador['cnh_verso_path'] ?? null);
    }
} else {
    $pdf->Item('Possui CNH', 'Nao');
    $pdf->FileItem('RG Frente', $prestador['rg_frente_path'] ?? null);
    $pdf->FileItem('RG Verso', $prestador['rg_verso_path'] ?? null);
}

if (!empty($prestador['cnpj_mei'])) {
    $pdf->Item('E MEI', 'Sim');
    $pdf->Item('CNPJ (MEI)', $prestador['cnpj_mei']);
    $pdf->FileItem('CCMEI', $prestador['ccmei_path'] ?? null);
} else {
    $pdf->Item('E MEI', 'Nao');
}

$pdf->SectionTitle('Atividades e Expediente');
$pdf->Item('Servicos Oferecidos', $prestador['servicos_oferecidos'] ?: 'Nenhum servico vinculado');
$pdf->Item('Inicio Expediente', !empty($prestador['inicio_expediente']) ? date('H:i', strtotime($prestador['inicio_expediente'])) : 'N/I');
$pdf->Item('Fim Expediente', !empty($prestador['fim_expediente']) ? date('H:i', strtotime($prestador['fim_expediente'])) : 'N/I');

if (!empty($outros_docs_array_pdf)) {
    $pdf->SectionTitle('Outros Documentos Enviados');
    foreach ($outros_docs_array_pdf as $doc_pdf) {
        $nomeDoc = !empty($doc_pdf['nome']) ? $doc_pdf['nome'] : basename((string) ($doc_pdf['path'] ?? ''));
        $pdf->FileItem($nomeDoc, $doc_pdf['path'] ?? null);
    }
}

$safe_prestador_nome = criar_nome_seguro($prestador['nome'] ?? '', 'prestador');
$pdf_filename_base = 'curriculo_' . $safe_prestador_nome . '_' . $prestador['id'] . '.pdf';
$temp_pdf_path = sys_get_temp_dir() . DIRECTORY_SEPARATOR . $pdf_filename_base;
$pdf->Output('F', $temp_pdf_path);

if (!file_exists($temp_pdf_path) || filesize($temp_pdf_path) <= 0) {
    die('Falha ao gerar o PDF da ficha.');
}

$zip = new ZipArchive();
$zip_filename_base = 'ficha_completa_' . $safe_prestador_nome . '_' . $prestador['id'] . '_' . time() . '.zip';
$temp_zip_path = sys_get_temp_dir() . DIRECTORY_SEPARATOR . $zip_filename_base;

if ($zip->open($temp_zip_path, ZipArchive::CREATE | ZipArchive::OVERWRITE) !== true) {
    @unlink($temp_pdf_path);
    die('Falha ao criar o arquivo ZIP.');
}

$zip->addFile($temp_pdf_path, $pdf_filename_base);

$documentos_para_zip = [];
if ($prestador['possui_cnh']) {
    if ($prestador['cnh_digital']) {
        $documentos_para_zip['CNH_Digital'] = $prestador['cnh_frente_path'] ?? null;
    } else {
        $documentos_para_zip['CNH_Frente'] = $prestador['cnh_frente_path'] ?? null;
        $documentos_para_zip['CNH_Verso'] = $prestador['cnh_verso_path'] ?? null;
    }
} else {
    $documentos_para_zip['RG_Frente'] = $prestador['rg_frente_path'] ?? null;
    $documentos_para_zip['RG_Verso'] = $prestador['rg_verso_path'] ?? null;
}
$documentos_para_zip['CCMEI'] = $prestador['ccmei_path'] ?? null;
$documentos_para_zip['Foto_Perfil'] = $prestador['foto_perfil'] ?? null;

foreach ($documentos_para_zip as $label => $path) {
    if (!empty($path) && file_exists($path)) {
        $zip->addFile($path, 'Documentos_Principais/' . $label . '_' . basename($path));
    }
}

foreach ($outros_docs_array_pdf as $doc_item) {
    if (!empty($doc_item['path']) && file_exists($doc_item['path'])) {
        $nomeNoZip = !empty($doc_item['nome']) ? $doc_item['nome'] : basename($doc_item['path']);
        $nomeSeguro = criar_nome_seguro(pathinfo($nomeNoZip, PATHINFO_FILENAME), 'documento');
        $extensao = pathinfo($doc_item['path'], PATHINFO_EXTENSION);
        $arquivoZip = $nomeSeguro . ($extensao ? '.' . $extensao : '');
        $zip->addFile($doc_item['path'], 'Outros_Documentos/' . $arquivoZip);
    }
}

$zip->close();

if (!file_exists($temp_zip_path) || filesize($temp_zip_path) <= 0) {
    @unlink($temp_pdf_path);
    @unlink($temp_zip_path);
    die('Falha ao gerar o arquivo ZIP.');
}

while (ob_get_level() > 0) {
    ob_end_clean();
}

header('Content-Type: application/zip');
header('Content-Disposition: attachment; filename="' . $zip_filename_base . '"');
header('Content-Length: ' . filesize($temp_zip_path));
header('Pragma: no-cache');
header('Expires: 0');
readfile($temp_zip_path);

@unlink($temp_pdf_path);
@unlink($temp_zip_path);
exit;
?>
