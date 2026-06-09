<?php
session_start();
require_once 'conexao.php';
require_once 'config_email.php'; // Suas configurações de SMTP

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\SMTP;
use PHPMailer\PHPMailer\Exception;

if (!class_exists(PHPMailer::class)) {
    if (file_exists(__DIR__ . '/PHPMailer/src/Exception.php')) {
        require __DIR__ . '/PHPMailer/src/Exception.php';
        require __DIR__ . '/PHPMailer/src/PHPMailer.php';
        require __DIR__ . '/PHPMailer/src/SMTP.php';
    } else {
        $_SESSION['mensagem_recuperacao'] = "Erro crítico: PHPMailer não encontrado.";
        $_SESSION['status_recuperacao'] = "erro";
        header("Location: esqueci_senha.php?tipo=" . ($_POST['tipo_usuario'] ?? 'prestador'));
        exit;
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = trim($_POST['email'] ?? '');
    $tipo_usuario = trim($_POST['tipo_usuario'] ?? '');

    if (empty($email) || !filter_var($email, FILTER_VALIDATE_EMAIL) || !in_array($tipo_usuario, ['prestador', 'empresa'])) {
        $_SESSION['mensagem_recuperacao'] = "E-mail inválido ou tipo de usuário não especificado.";
        $_SESSION['status_recuperacao'] = "erro";
        header("Location: esqueci_senha.php?tipo=$tipo_usuario");
        exit;
    }

    $tabela = ($tipo_usuario === 'prestador') ? 'prestadores' : 'empresas';
    $campo_nome = ($tipo_usuario === 'prestador') ? 'nome' : 'nome_fantasia';

    $stmt = $pdo->prepare("SELECT id, $campo_nome FROM $tabela WHERE email = ?");
    $stmt->execute([$email]);
    $usuario = $stmt->fetch(PDO::FETCH_ASSOC);

    if ($usuario) {
        $token = bin2hex(random_bytes(32));
        $expires_at = date('Y-m-d H:i:s', strtotime('+1 hour'));

        $stmt_update = $pdo->prepare("UPDATE $tabela SET reset_token = ?, reset_token_expires_at = ? WHERE id = ?");
        if ($stmt_update->execute([$token, $expires_at, $usuario['id']])) {
            
            $link_redefinicao = "http://" . $_SERVER['HTTP_HOST'] . dirname($_SERVER['PHP_SELF']) . "/redefinir_senha.php?token=$token&tipo=$tipo_usuario";
            
            $mail = new PHPMailer(true);
            try {
                //Configurações do servidor
                $mail->isSMTP();
                $mail->Host       = SMTP_HOST;
                $mail->SMTPAuth   = true;
                $mail->Username   = SMTP_USERNAME;
                $mail->Password   = SMTP_PASSWORD;
                $mail->SMTPSecure = SMTP_SECURE;
                $mail->Port       = SMTP_PORT;
                $mail->CharSet    = 'UTF-8';

                //Remetente e Destinatário
                $mail->setFrom(EMAIL_FROM, EMAIL_FROM_NAME);
                $mail->addAddress($email, $usuario[$campo_nome]);

                //Conteúdo
                $mail->isHTML(true);
                $mail->Subject = 'Redefinição de Senha - FreeFlex';
                $mail->Body    = "<p>Olá " . htmlspecialchars($usuario[$campo_nome]) . ",</p>" .
                                 "<p>Você solicitou a redefinição de senha para sua conta na FreeFlex.</p>" .
                                 "<p>Clique no link abaixo para criar uma nova senha. Este link é válido por 1 hora:</p>" .
                                 "<p><a href=\"$link_redefinicao\">$link_redefinicao</a></p>" .
                                 "<p>Se você não solicitou esta alteração, ignore este e-mail.</p>" .
                                 "<p>Atenciosamente,<br>Equipe FreeFlex</p>";
                $mail->AltBody = "Olá " . htmlspecialchars($usuario[$campo_nome]) . ",\\n\\n" .
                                 "Você solicitou a redefinição de senha para sua conta na FreeFlex.\\n\\n" .
                                 "Acesse o seguinte link para criar uma nova senha (válido por 1 hora):\\n$link_redefinicao\\n\\n" .
                                 "Se você não solicitou esta alteração, ignore este e-mail.\\n\\n" .
                                 "Atenciosamente,\\nEquipe FreeFlex";
                
                $mail->send();
                $_SESSION['mensagem_recuperacao'] = "Se o e-mail estiver cadastrado, você receberá um link para redefinir sua senha.";
                $_SESSION['status_recuperacao'] = "sucesso";
            } catch (Exception $e) {
                error_log("Erro PHPMailer ao enviar email de recuperação para $email: {$mail->ErrorInfo}");
                $_SESSION['mensagem_recuperacao'] = "Não foi possível enviar o e-mail de recuperação. Tente novamente mais tarde. (Erro: Mailer)";
                $_SESSION['status_recuperacao'] = "erro";
            }
        } else {
            $_SESSION['mensagem_recuperacao'] = "Erro ao processar sua solicitação. Tente novamente.";
            $_SESSION['status_recuperacao'] = "erro";
        }
    } else {
        // Mesmo se o e-mail não for encontrado, mostramos uma mensagem genérica por segurança
        $_SESSION['mensagem_recuperacao'] = "Se o e-mail estiver cadastrado, você receberá um link para redefinir sua senha.";
        $_SESSION['status_recuperacao'] = "sucesso"; // Para não dar pistas se o email existe ou não
    }
} else {
    $_SESSION['mensagem_recuperacao'] = "Requisição inválida.";
     $_SESSION['status_recuperacao'] = "erro";
}
header("Location: esqueci_senha.php?tipo=" . ($tipo_usuario ?? 'prestador'));
exit;
?>