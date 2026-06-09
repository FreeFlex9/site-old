<?php
if (session_status() !== PHP_SESSION_ACTIVE) session_start();
require_once 'conexao.php';

if (!isset($_SESSION['admin_id'])) {
    echo "Acesso negado.";
    exit;
}

$stmt = $pdo->query("SELECT id, nome, cpf, email, telefone, cnpj_mei, cep, endereco, numero, complemento, bairro, cidade, estado, data_cadastro, status_aprovacao, ativo FROM prestadores ORDER BY id ASC");
$prestadores = $stmt->fetchAll(PDO::FETCH_ASSOC);

$filename = "prestadores_" . date('Ymd_His') . ".xls";

header("Content-Type: application/vnd.ms-excel; charset=utf-8");
header("Content-Disposition: attachment; filename=\"$filename\"");
header("Pragma: no-cache");
header("Expires: 0");

echo '<html xmlns:o="urn:schemas-microsoft-com:office:office" xmlns:x="urn:schemas-microsoft-com:office:excel" xmlns="http://www.w3.org/TR/REC-html40">';
echo '<head><meta http-equiv="content-type" content="application/vnd.ms-excel; charset=UTF-8"></head><body>';
echo "<table border='1'>";
echo "<thead><tr>";
echo "<th>ID</th>";
echo "<th>Nome</th>";
echo "<th>CPF</th>";
echo "<th>Email</th>";
echo "<th>Telefone</th>";
echo "<th>CNPJ (MEI)</th>";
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

foreach ($prestadores as $prestador) {
    echo "<tr>";
    echo "<td>" . htmlspecialchars($prestador['id'] ?? '') . "</td>";
    echo "<td>" . htmlspecialchars($prestador['nome'] ?? '') . "</td>";
    echo "<td style=\"mso-number-format:'\@'\">" . htmlspecialchars($prestador['cpf'] ?? '') . "</td>";
    echo "<td>" . htmlspecialchars($prestador['email'] ?? '') . "</td>";
    echo "<td style=\"mso-number-format:'\@'\">" . htmlspecialchars($prestador['telefone'] ?? '') . "</td>";
    echo "<td style=\"mso-number-format:'\@'\">" . htmlspecialchars($prestador['cnpj_mei'] ?? '') . "</td>";
    echo "<td>" . htmlspecialchars($prestador['cep'] ?? '') . "</td>";
    echo "<td>" . htmlspecialchars($prestador['endereco'] ?? '') . "</td>";
    echo "<td>" . htmlspecialchars($prestador['numero'] ?? '') . "</td>";
    echo "<td>" . htmlspecialchars($prestador['complemento'] ?? '') . "</td>";
    echo "<td>" . htmlspecialchars($prestador['bairro'] ?? '') . "</td>";
    echo "<td>" . htmlspecialchars($prestador['cidade'] ?? '') . "</td>";
    echo "<td>" . htmlspecialchars($prestador['estado'] ?? '') . "</td>";
    echo "<td>" . htmlspecialchars(isset($prestador['data_cadastro']) ? date('d/m/Y H:i', strtotime($prestador['data_cadastro'])) : '') . "</td>";
    echo "<td>" . htmlspecialchars($prestador['status_aprovacao'] ?? '') . "</td>";
    echo "<td>" . ($prestador['ativo'] ? 'Sim' : 'Não') . "</td>";
    echo "</tr>";
}

echo "</tbody></table>";
echo "</body></html>";
exit;
?>