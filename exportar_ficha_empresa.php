<?php
if (session_status() !== PHP_SESSION_ACTIVE) session_start();
require_once 'conexao.php';

// --- INÍCIO: Configuração e Inclusão do FPDF ---
define('FPDF_FONTPATH', __DIR__.'/fpdf/font/');
if (!file_exists(__DIR__.'/fpdf/fpdf.php')) {
    die("Erro: Biblioteca FPDF não encontrada. Faça o download em www.fpdf.org e coloque na pasta /fpdf/ do projeto.");
}
require_once __DIR__.'/fpdf/fpdf.php';
// --- FIM: Configuração e Inclusão do FPDF ---

if (!isset($_SESSION['admin_id'])) {
    die("Acesso negado. Faça login como administrador.");
}

$empresa_id = isset($_GET['id']) ? intval($_GET['id']) : 0;

if ($empresa_id <= 0) {
    die("ID da empresa inválido.");
}

// Buscar dados completos da empresa
$stmt_empresa = $pdo->prepare("SELECT * FROM empresas WHERE id = ?");
$stmt_empresa->execute([$empresa_id]);
$empresa = $stmt_empresa->fetch(PDO::FETCH_ASSOC);

if (!$empresa) {
    die("Empresa não encontrada.");
}

// Função helper para substituir utf8_decode() (depreciada no PHP 8.2+)
if (!function_exists('safe_utf8_decode')) {
    function safe_utf8_decode($str) {
        if (function_exists('utf8_decode') && !version_compare(PHP_VERSION, '8.2.0', '>=')) {
            return utf8_decode($str);
        }
        // Alternativa usando mb_convert_encoding
        if (function_exists('mb_convert_encoding')) {
            return mb_convert_encoding($str, 'ISO-8859-1', 'UTF-8');
        }
        // Fallback: retorna a string original se nenhuma função estiver disponível
        return $str;
    }
}

// --- GERAÇÃO DO PDF ---
class PDF extends FPDF
{
    // Cabeçalho simples
    function Header()
    {
        $this->SetFont('Arial','B',15);
        $this->Cell(0,10,safe_utf8_decode('Ficha Cadastral da Empresa'),0,1,'C');
        $this->Ln(5);
    }

    // Rodapé simples
    function Footer()
    {
        $this->SetY(-15);
        $this->SetFont('Arial','I',8);
        $this->Cell(0,10,safe_utf8_decode('Página ').$this->PageNo().'/{nb}',0,0,'C');
    }

    function SectionTitle($title)
    {
        $this->SetFont('Arial','B',12);
        $this->SetFillColor(230,230,230);
        $this->Cell(0,8,safe_utf8_decode($title),0,1,'L',true);
        $this->Ln(2);
    }

    function Item($label, $value)
    {
        $this->SetFont('Arial','B',10);
        $this->Cell(50, 7, safe_utf8_decode($label.':'), 0, 0);
        $this->SetFont('Arial','',10);
        $this->MultiCell(0, 7, safe_utf8_decode($value ?? 'N/I'), 0, 'L'); // N/I = Não Informado
        $this->Ln(1);
    }
    
    function FileItem($label, $filePath)
    {
        $this->SetFont('Arial','B',10);
        $this->Cell(50, 7, safe_utf8_decode($label.':'), 0, 0);
        $this->SetFont('Arial','',10);
        if ($filePath && file_exists($filePath)) {
             $this->Cell(0, 7, safe_utf8_decode(basename($filePath)), 0, 1);
        } else {
            $this->Cell(0, 7, safe_utf8_decode('Não enviado ou inválido'), 0, 1);
        }
        $this->Ln(1);
    }
}

$pdf = new PDF();
$pdf->AliasNbPages();
$pdf->AddPage();
$pdf->SetFont('Arial','',10);

$pdf->SectionTitle('Dados da Empresa');
$pdf->Item('Nome Fantasia', $empresa['nome_fantasia']);
$pdf->Item('CNPJ', $empresa['cnpj']);
$pdf->Item('E-mail', $empresa['email']);
$pdf->Item('Telefone', $empresa['telefone']);
$pdf->Item('Data de Cadastro', date('d/m/Y H:i', strtotime($empresa['data_cadastro'])));
$pdf->Item('Status Aprovação', ucfirst($empresa['status_aprovacao']));
if ($empresa['status_aprovacao'] == 'rejeitado' && !empty($empresa['motivo_rejeicao'])) {
    $pdf->Item(safe_utf8_decode('Motivo Rejeição'), $empresa['motivo_rejeicao']);
}
$pdf->Item('Ativo', $empresa['ativo'] ? 'Sim' : 'Não');

$pdf->SectionTitle(safe_utf8_decode('Endereço'));
$pdf->Item('CEP', $empresa['cep']);
$pdf->Item('Logradouro', $empresa['endereco']);
$pdf->Item(safe_utf8_decode('Número'), $empresa['numero']);
$pdf->Item('Complemento', $empresa['complemento']);
$pdf->Item('Bairro', $empresa['bairro']);
$pdf->Item('Cidade', $empresa['cidade']);
$pdf->Item('Estado', $empresa['estado']);
$pdf->Item('Latitude', $empresa['latitude']);
$pdf->Item('Longitude', $empresa['longitude']);

$pdf->SectionTitle(safe_utf8_decode('Documentação'));
$pdf->FileItem(safe_utf8_decode('Cartão CNPJ'), $empresa['cartao_cnpj_path']);

// Salva o PDF temporariamente
$safe_empresa_nome = preg_replace('/[^A-Za-z0-9_\\-]/', '_', $empresa['nome_fantasia']);
$pdf_filename_base = 'ficha_empresa_' . $safe_empresa_nome . '_' . $empresa['id'] . '.pdf';
$temp_pdf_path = sys_get_temp_dir() . '/' . $pdf_filename_base;
$pdf->Output('F', $temp_pdf_path);


// --- GERAÇÃO DO ZIP ---
$zip = new ZipArchive();
$zip_filename_base = 'ficha_completa_empresa_' . $safe_empresa_nome . '_' . $empresa['id'] . '_' . time() . '.zip';
$temp_zip_path = sys_get_temp_dir() . '/' . $zip_filename_base;

if ($zip->open($temp_zip_path, ZipArchive::CREATE | ZipArchive::OVERWRITE) === TRUE) {
    // Adicionar o PDF ao ZIP
    if (file_exists($temp_pdf_path)) {
        $zip->addFile($temp_pdf_path, $pdf_filename_base);
    }

    // Adicionar documentos
    $documentos_para_zip = [
        'Cartao_CNPJ' => $empresa['cartao_cnpj_path'],
    ];

    foreach ($documentos_para_zip as $label => $path) {
        if (!empty($path) && file_exists($path)) {
            $zip->addFile($path, 'Documentos/' . $label . '_' . basename($path));
        }
    }

    $zip->close();

    // Forçar download do ZIP
    header('Content-Type: application/zip');
    header('Content-Disposition: attachment; filename="' . $zip_filename_base . '"');
    header('Content-Length: ' . filesize($temp_zip_path));
    header('Pragma: no-cache');
    header('Expires: 0');
    readfile($temp_zip_path);

    // Limpar arquivos temporários
    if (file_exists($temp_pdf_path)) {
        @unlink($temp_pdf_path);
    }
    if (file_exists($temp_zip_path)) {
        @unlink($temp_zip_path);
    }
    exit;

} else {
    if (file_exists($temp_pdf_path)) { @unlink($temp_pdf_path); } // Limpa PDF se ZIP falhar
    die('Falha ao criar o arquivo ZIP.');
}

?>