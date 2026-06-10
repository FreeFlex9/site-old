<?php
require_once 'session_bootstrap.php';
freeflex_start_session();
header('Location: login.php', true, 302);
exit;
