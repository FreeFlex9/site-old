<?php
/**
 * Executar uma vez (CLI ou browser com admin) para criar a tabela smtp_settings.
 * Opcional: a página admin_config_email.php também cria a tabela se não existir.
 */
require_once __DIR__ . '/conexao.php';

$sql = "CREATE TABLE IF NOT EXISTS smtp_settings (
  id INT UNSIGNED NOT NULL PRIMARY KEY,
  smtp_host VARCHAR(255) NOT NULL DEFAULT '',
  smtp_port INT UNSIGNED NOT NULL DEFAULT 587,
  smtp_secure VARCHAR(10) NOT NULL DEFAULT 'tls',
  smtp_username VARCHAR(255) NOT NULL DEFAULT '',
  smtp_password VARCHAR(512) NOT NULL DEFAULT '',
  email_from VARCHAR(255) NOT NULL DEFAULT '',
  email_from_name VARCHAR(255) NOT NULL DEFAULT 'FreeFlex Notificações',
  updated_at TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci";

$pdo->exec($sql);
$pdo->exec("INSERT IGNORE INTO smtp_settings (id, smtp_host) VALUES (1, '')");

echo "Tabela smtp_settings OK.\n";
