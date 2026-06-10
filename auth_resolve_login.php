<?php
/**
 * Resolução unificada de login (prestador ou empresa) por e-mail, CPF ou CNPJ.
 * Usado por api_auth.php e processa_login.php.
 *
 * @param PDO $pdo
 * @param string $login_raw CPF, CNPJ ou e-mail (como digitado)
 * @param string $senha
 * @return array{ok:bool, tipo?:string, user?:array, nome_display?:string, message?:string}
 */
function resolveUsuarioLogin(PDO $pdo, string $login_raw, string $senha): array
{
    $login_trim = trim($login_raw);
    if ($login_trim === '' || $senha === '') {
        return ['ok' => false, 'message' => 'Preencha todos os campos.'];
    }

    $msg_generico_doc = 'CPF, CNPJ ou senha incorretos.';
    $msg_generico_email = 'E-mail ou senha incorretos.';
    $msg_generico_geral = 'CPF, CNPJ, e-mail ou senha incorretos.';

    if (strpos($login_trim, '@') !== false) {
        return resolvePorEmail($pdo, $login_trim, $senha, $msg_generico_email);
    }

    $d = preg_replace('/[^0-9]/', '', $login_trim);
    if ($d === '') {
        return ['ok' => false, 'message' => 'Informe CPF, CNPJ ou e-mail.'];
    }

    return resolvePorDocumento($pdo, $d, $senha, $msg_generico_doc, $msg_generico_geral);
}

function resolvePorEmail(PDO $pdo, string $login_trim, string $senha, string $msg_generico): array
{
    $email = strtolower($login_trim);
    $stmtP = $pdo->prepare('SELECT id, nome, senha, ativo FROM prestadores WHERE LOWER(TRIM(email)) = ? LIMIT 1');
    $stmtP->execute([$email]);
    $p = $stmtP->fetch(PDO::FETCH_ASSOC) ?: null;

    $stmtE = $pdo->prepare('SELECT id, nome_fantasia, senha, ativo FROM empresas WHERE LOWER(TRIM(email)) = ? LIMIT 1');
    $stmtE->execute([$email]);
    $e = $stmtE->fetch(PDO::FETCH_ASSOC) ?: null;

    if (!$p && !$e) {
        return ['ok' => false, 'message' => $msg_generico];
    }

    if ($p && $e) {
        $vp = password_verify($senha, $p['senha']);
        $ve = password_verify($senha, $e['senha']);
        if ($vp && $ve) {
            return [
                'ok' => false,
                'message' => 'Este e-mail existe como prestador e como empresa; use CPF ou CNPJ para entrar.',
            ];
        }
        if ($vp && !$ve) {
            if ((int)($p['ativo'] ?? 0) !== 1) {
                return [
                    'ok' => false,
                    'message' => 'Sua conta de prestador esta inativa. Entre em contato com o suporte.',
                ];
            }
            return [
                'ok' => true,
                'tipo' => 'prestador',
                'user' => $p,
                'nome_display' => $p['nome'] ?? '',
            ];
        }
        if (!$vp && $ve) {
            if ((int)($e['ativo'] ?? 0) !== 1) {
                return [
                    'ok' => false,
                    'message' => 'Sua conta de empresa está inativa. Entre em contato com o administrador.',
                ];
            }
            return [
                'ok' => true,
                'tipo' => 'empresa',
                'user' => $e,
                'nome_display' => $e['nome_fantasia'] ?? '',
            ];
        }
        return ['ok' => false, 'message' => $msg_generico];
    }

    if ($p) {
        if (!password_verify($senha, $p['senha'])) {
            return ['ok' => false, 'message' => $msg_generico];
        }
        if ((int)($p['ativo'] ?? 0) !== 1) {
            return [
                'ok' => false,
                'message' => 'Sua conta de prestador esta inativa. Entre em contato com o suporte.',
            ];
        }
        return [
            'ok' => true,
            'tipo' => 'prestador',
            'user' => $p,
            'nome_display' => $p['nome'] ?? '',
        ];
    }

    if (!password_verify($senha, $e['senha'])) {
        return ['ok' => false, 'message' => $msg_generico];
    }
    if ((int)($e['ativo'] ?? 0) !== 1) {
        return [
            'ok' => false,
            'message' => 'Sua conta de empresa está inativa. Entre em contato com o administrador.',
        ];
    }
    return [
        'ok' => true,
        'tipo' => 'empresa',
        'user' => $e,
        'nome_display' => $e['nome_fantasia'] ?? '',
    ];
}

function resolvePorDocumento(PDO $pdo, string $d, string $senha, string $msg_doc, string $msg_geral): array
{
    $len = strlen($d);
    $candidates = [];

    if ($len === 11) {
        $stmt = $pdo->prepare('SELECT id, nome, senha, ativo FROM prestadores WHERE cpf = ? LIMIT 1');
        $stmt->execute([$d]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        if ($row) {
            $candidates[] = ['tipo' => 'prestador', 'user' => $row];
        }
    } elseif ($len === 14) {
        $stmt = $pdo->prepare('SELECT id, nome_fantasia, senha, ativo FROM empresas WHERE cnpj = ? LIMIT 1');
        $stmt->execute([$d]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        if ($row) {
            $candidates[] = ['tipo' => 'empresa', 'user' => $row];
        }
    } else {
        $stmt = $pdo->prepare('SELECT id, nome, senha, ativo FROM prestadores WHERE cpf = ? LIMIT 1');
        $stmt->execute([$d]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        if ($row) {
            $candidates[] = ['tipo' => 'prestador', 'user' => $row];
        }
        $stmt = $pdo->prepare('SELECT id, nome_fantasia, senha, ativo FROM empresas WHERE cnpj = ? LIMIT 1');
        $stmt->execute([$d]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        if ($row) {
            $candidates[] = ['tipo' => 'empresa', 'user' => $row];
        }
    }

    if (count($candidates) === 0) {
        return ['ok' => false, 'message' => $msg_geral];
    }

    if (count($candidates) === 1) {
        $tipo = $candidates[0]['tipo'];
        $user = $candidates[0]['user'];
        if (!password_verify($senha, $user['senha'])) {
            return ['ok' => false, 'message' => $msg_doc];
        }
        if ($tipo === 'prestador' && (int)($user['ativo'] ?? 0) !== 1) {
            return [
                'ok' => false,
                'message' => 'Sua conta de prestador esta inativa. Entre em contato com o suporte.',
            ];
        }
        if ($tipo === 'empresa' && (int)($user['ativo'] ?? 0) !== 1) {
            return [
                'ok' => false,
                'message' => 'Sua conta de empresa está inativa. Entre em contato com o administrador.',
            ];
        }
        $nome = $tipo === 'prestador' ? ($user['nome'] ?? '') : ($user['nome_fantasia'] ?? '');
        return [
            'ok' => true,
            'tipo' => $tipo,
            'user' => $user,
            'nome_display' => $nome,
        ];
    }

    $vp = password_verify($senha, $candidates[0]['user']['senha']);
    $ve = password_verify($senha, $candidates[1]['user']['senha']);
    if ($vp && $ve) {
        return [
            'ok' => false,
            'message' => 'Ambiguidade no cadastro; entre em contato com o suporte.',
        ];
    }
    if ($vp && !$ve) {
        $u = $candidates[0]['user'];
        if ((int)($u['ativo'] ?? 0) !== 1) {
            return [
                'ok' => false,
                'message' => 'Sua conta de prestador esta inativa. Entre em contato com o suporte.',
            ];
        }
        return [
            'ok' => true,
            'tipo' => $candidates[0]['tipo'],
            'user' => $u,
            'nome_display' => $candidates[0]['tipo'] === 'prestador'
                ? ($u['nome'] ?? '')
                : ($u['nome_fantasia'] ?? ''),
        ];
    }
    if (!$vp && $ve) {
        $u = $candidates[1]['user'];
        if ((int)($u['ativo'] ?? 0) !== 1) {
            return [
                'ok' => false,
                'message' => 'Sua conta de empresa está inativa. Entre em contato com o administrador.',
            ];
        }
        return [
            'ok' => true,
            'tipo' => $candidates[1]['tipo'],
            'user' => $u,
            'nome_display' => $u['nome_fantasia'] ?? '',
        ];
    }
    return ['ok' => false, 'message' => $msg_doc];
}
