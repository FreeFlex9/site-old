<?php
// Habilitar exibição de erros para depuração (remover em produção final)
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

date_default_timezone_set('America/Sao_Paulo');

$host = '127.0.0.1';
$user = 'root';
$password = '';
$database = 'freeflex'; 
$charset = 'utf8mb4';

$dsn = "mysql:host=$host;dbname=$db;charset=$charset";
$options = [
    PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    PDO::ATTR_EMULATE_PREPARES   => false,
];

try {
    $pdo = new PDO($dsn, $user, $pass, $options);
} catch (PDOException $e) {
    // Exibe erro amigável se a conexão falhar, evitando tela branca total sem info em alguns casos
    die("Erro de conexão com o banco de dados: " . $e->getMessage());
}
?>