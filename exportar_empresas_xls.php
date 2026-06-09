<?php
if (session_status() !== PHP_SESSION_ACTIVE) session_start();
require_once 'conexao.php';

if (!isset($_SESSION['admin_id'])) {
    echo "Acesso negado.";
    exit;
}

$stmt = $pdo->query("SELECT id, nome_fantasia, cnpj, email, telefone, cep, endereco, numero, complemento, bairro, cidade, estado, data_cadastro, status_aprovacao, ativo FROM empresas ORDER BY id ASC");
$empresas = $stmt->fetchAll(PDO::FETCH_ASSOC);

$filename = "empresas_" . date('Ymd_His') . ".xls";

header("Content-Type: application/vnd.ms-excel; charset=utf-8");
header("Content-Disposition: attachment; filename=\"$filename\"");
header("Pragma: no-cache");
header("Expires: 0");

echo '<html xmlns:o="urn:schemas-microsoft-com:office:office" xmlns:x="urn:schemas-microsoft-com:office:excel" xmlns="http://www.w3.org/TR/REC-html40">';
echo '<head><meta http-equiv="content-type" content="application/vnd.ms-excel; charset=UTF-8"></head><body>';
echo "<table border='1'>";
echo "<thead><tr>";
echo "<th>ID</th>";
echo "<th>Nome Fantasia</th>";
echo "<th>CNPJ</th>";
echo "<th>Email</th>";
echo "<th>Telefone</th>";
echo "<th>CEP</th>";
echo "<th>Endereço</th>";
echo "<th>Número</th>";
echo "<th>Complemento</th>";
echo "<th>Bairro</th>";
echo "<th>Cidade</th>";
echo "<th>Estado</th>";
echo "<th>Data Cadastro</th>";
echo "<th>Status Aprovação</th>";
echo "<th>Ativo</th>";
echo "</tr></thead>";
echo "<tbody>";

foreach ($empresas as $empresa) {
    echo "<tr>";
    echo "<td>" . htmlspecialchars($empresa['id'] ?? '') . "</td>";
    echo "<td>" . htmlspecialchars($empresa['nome_fantasia'] ?? '') . "</td>";
    echo "<td style=\"mso-number-format:'\@'\">" . htmlspecialchars($empresa['cnpj'] ?? '') . "</td>";
    echo "<td>" . htmlspecialchars($empresa['email'] ?? '') . "</td>";
    echo "<td style=\"mso-number-format:'\@'\">" . htmlspecialchars($empresa['telefone'] ?? '') . "</td>";
    echo "<td>" . htmlspecialchars($empresa['cep'] ?? '') . "</td>";
    echo "<td>" . htmlspecialchars($empresa['endereco'] ?? '') . "</td>";
    echo "<td>" . htmlspecialchars($empresa['numero'] ?? '') . "</td>";
    echo "<td>" . htmlspecialchars($empresa['complemento'] ?? '') . "</td>";
    echo "<td>" . htmlspecialchars($empresa['bairro'] ?? '') . "</td>";
    echo "<td>" . htmlspecialchars($empresa['cidade'] ?? '') . "</td>";
    echo "<td>" . htmlspecialchars($empresa['estado'] ?? '') . "</td>";
    echo "<td>" . htmlspecialchars(isset($empresa['data_cadastro']) ? date('d/m/Y H:i', strtotime($empresa['data_cadastro'])) : '') . "</td>";
    echo "<td>" . htmlspecialchars($empresa['status_aprovacao'] ?? '') . "</td>";
    echo "<td>" . ($empresa['ativo'] ? 'Sim' : 'Não') . "</td>";
    echo "</tr>";
}

echo "</tbody></table>";
echo "</body></html>";
exit;
?>