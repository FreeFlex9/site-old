<?php
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['cpf'], $_POST['senha'])) {
    $_POST['login'] = $_POST['cpf'];
}
require __DIR__ . '/processa_login.php';
