<?php
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['cnpj'], $_POST['senha'])) {
    $_POST['login'] = $_POST['cnpj'];
}
require __DIR__ . '/processa_login.php';
