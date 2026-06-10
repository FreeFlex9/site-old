<?php
// Habilitar exibição de erros para depuração (remover em produção final)
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

date_default_timezone_set('America/Sao_Paulo');

$host     = '127.0.0.1';
$user     = 'root';
$password = 'root';
$database = 'freeflex';
$charset  = 'utf8mb4';

// CORREÇÃO: era $db (indefinido), agora usa $database
$dsn = "mysql:host=$host;dbname=$database;charset=$charset";

$options = [
    PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    PDO::ATTR_EMULATE_PREPARES   => false,
];

try {
    // CORREÇÃO: era $pass (indefinido), agora usa $password
    $pdo = new PDO($dsn, $user, $password, $options);
} catch (PDOException $e) {
    die("Erro de conexão com o banco de dados: " . $e->getMessage());
}
?>
