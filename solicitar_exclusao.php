<?php
session_start();
require_once 'conexao.php';

$mensagem_sucesso = '';
$mensagem_erro = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $tipo = $_POST['tipo'] ?? '';
    $documento = preg_replace('/\D/', '', $_POST['documento'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $motivo = trim($_POST['motivo'] ?? '');
    $confirmacao = isset($_POST['confirmacao']);

    if (empty($tipo) || empty($documento) || empty($email)) {
        $mensagem_erro = 'Preencha todos os campos obrigatórios.';
    } elseif (!$confirmacao) {
        $mensagem_erro = 'Você precisa confirmar que entende as consequências da exclusão.';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $mensagem_erro = 'E-mail inválido.';
    } else {
        try {
            // Verificar se o usuário existe
            if ($tipo === 'prestador') {
                $stmt = $pdo->prepare("SELECT id, nome, email FROM prestadores WHERE cpf = ? AND email = ?");
            } else {
                $stmt = $pdo->prepare("SELECT id, nome_fantasia as nome, email FROM empresas WHERE cnpj = ? AND email = ?");
            }
            $stmt->execute([$documento, $email]);
            $usuario = $stmt->fetch(PDO::FETCH_ASSOC);

            if (!$usuario) {
                $mensagem_erro = 'Usuário não encontrado. Verifique os dados informados.';
            } else {
                // Verificar se já existe uma solicitação pendente
                $stmt_check = $pdo->prepare("SELECT id FROM solicitacoes_exclusao WHERE tipo_usuario = ? AND usuario_id = ? AND status = 'pendente'");
                $stmt_check->execute([$tipo, $usuario['id']]);
                
                if ($stmt_check->fetch()) {
                    $mensagem_erro = 'Já existe uma solicitação de exclusão pendente para esta conta.';
                } else {
                    // Criar tabela se não existir
                    $pdo->exec("CREATE TABLE IF NOT EXISTS solicitacoes_exclusao (
                        id INT AUTO_INCREMENT PRIMARY KEY,
                        tipo_usuario ENUM('prestador', 'empresa') NOT NULL,
                        usuario_id INT NOT NULL,
                        email VARCHAR(255) NOT NULL,
                        motivo TEXT,
                        status ENUM('pendente', 'processando', 'concluida', 'cancelada') DEFAULT 'pendente',
                        data_solicitacao DATETIME DEFAULT CURRENT_TIMESTAMP,
                        data_processamento DATETIME NULL,
                        INDEX idx_usuario (tipo_usuario, usuario_id),
                        INDEX idx_status (status)
                    )");

                    // Inserir solicitação
                    $stmt_insert = $pdo->prepare("INSERT INTO solicitacoes_exclusao (tipo_usuario, usuario_id, email, motivo) VALUES (?, ?, ?, ?)");
                    $stmt_insert->execute([$tipo, $usuario['id'], $email, $motivo]);

                    $mensagem_sucesso = 'Solicitação de exclusão registrada com sucesso! Você receberá um e-mail de confirmação em até 15 dias úteis.';
                }
            }
        } catch (PDOException $e) {
            $mensagem_erro = 'Erro ao processar solicitação. Tente novamente mais tarde.';
            error_log("Erro solicitação exclusão: " . $e->getMessage());
        }
    }
}
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Solicitar Exclusão de Conta - FreeFlex</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <style>
        :root {
            --primary: #358c9c;
            --primary-dark: #2a7080;
            --danger: #dc3545;
        }
        body {
            background-color: #f8f9fa;
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
        }
        .header {
            background: linear-gradient(135deg, var(--primary) 0%, var(--primary-dark) 100%);
            color: white;
            padding: 60px 0;
            text-align: center;
        }
        .header img {
            max-width: 80px;
            margin-bottom: 20px;
        }
        .content {
            max-width: 600px;
            margin: -40px auto 40px;
            background: white;
            border-radius: 16px;
            box-shadow: 0 4px 20px rgba(0,0,0,0.1);
            padding: 40px;
        }
        .warning-box {
            background-color: #fff3cd;
            border: 1px solid #ffc107;
            border-radius: 8px;
            padding: 20px;
            margin-bottom: 30px;
        }
        .warning-box h5 {
            color: #856404;
            margin-bottom: 10px;
        }
        .warning-box ul {
            color: #856404;
            margin-bottom: 0;
        }
        .form-label {
            font-weight: 500;
            color: #333;
        }
        .btn-danger {
            background-color: var(--danger);
            border-color: var(--danger);
        }
        .btn-outline-secondary {
            color: #666;
            border-color: #ccc;
        }
        .footer {
            text-align: center;
            padding: 30px;
            color: #666;
        }
        .tipo-selector {
            display: flex;
            gap: 10px;
            margin-bottom: 20px;
        }
        .tipo-selector .btn {
            flex: 1;
            padding: 15px;
            border-radius: 10px;
        }
        .tipo-selector .btn.active {
            background-color: var(--primary);
            border-color: var(--primary);
            color: white;
        }
        .tipo-selector .btn:not(.active) {
            background-color: #f8f9fa;
            border-color: #ddd;
            color: #666;
        }
    </style>
</head>
<body>
    <div class="header">
        <img src="uploads/freeflex.png" alt="FreeFlex Logo">
        <h1>Solicitar Exclusão de Conta</h1>
        <p>Exerça seu direito à exclusão de dados</p>
    </div>

    <div class="content">
        <?php if ($mensagem_sucesso): ?>
            <div class="alert alert-success">
                <h5>✓ Solicitação Enviada!</h5>
                <?= htmlspecialchars($mensagem_sucesso) ?>
            </div>
            <div class="text-center mt-4">
                <a href="index.php" class="btn btn-primary">Voltar para a página inicial</a>
            </div>
        <?php else: ?>
            
            <?php if ($mensagem_erro): ?>
                <div class="alert alert-danger"><?= htmlspecialchars($mensagem_erro) ?></div>
            <?php endif; ?>

            <div class="warning-box">
                <h5>⚠️ Atenção</h5>
                <p>Ao solicitar a exclusão da sua conta, os seguintes dados serão permanentemente removidos:</p>
                <ul>
                    <li>Dados de cadastro (nome, documento, contato)</li>
                    <li>Histórico de serviços e propostas</li>
                    <li>Avaliações recebidas e enviadas</li>
                    <li>Documentos enviados</li>
                </ul>
                <p class="mb-0"><strong>Esta ação não pode ser desfeita.</strong></p>
            </div>

            <form method="POST" id="formExclusao">
                <div class="mb-4">
                    <label class="form-label">Tipo de Conta *</label>
                    <div class="tipo-selector">
                        <button type="button" class="btn tipo-btn active" data-tipo="prestador" onclick="selecionarTipo('prestador')">
                            👷 Prestador
                        </button>
                        <button type="button" class="btn tipo-btn" data-tipo="empresa" onclick="selecionarTipo('empresa')">
                            🏢 Empresa
                        </button>
                    </div>
                    <input type="hidden" name="tipo" id="tipo" value="prestador">
                </div>

                <div class="mb-3">
                    <label for="documento" class="form-label" id="labelDocumento">CPF *</label>
                    <input type="text" class="form-control" id="documento" name="documento" required 
                           placeholder="000.000.000-00" maxlength="18">
                </div>

                <div class="mb-3">
                    <label for="email" class="form-label">E-mail cadastrado *</label>
                    <input type="email" class="form-control" id="email" name="email" required 
                           placeholder="seu@email.com">
                </div>

                <div class="mb-4">
                    <label for="motivo" class="form-label">Motivo da exclusão (opcional)</label>
                    <textarea class="form-control" id="motivo" name="motivo" rows="3" 
                              placeholder="Conte-nos por que está solicitando a exclusão..."></textarea>
                </div>

                <div class="mb-4">
                    <div class="form-check">
                        <input class="form-check-input" type="checkbox" id="confirmacao" name="confirmacao" required>
                        <label class="form-check-label" for="confirmacao">
                            Confirmo que entendo que esta ação é <strong>irreversível</strong> e que todos os meus dados serão permanentemente excluídos.
                        </label>
                    </div>
                </div>

                <div class="d-grid gap-2">
                    <button type="submit" class="btn btn-danger btn-lg">
                        Solicitar Exclusão da Conta
                    </button>
                    <a href="index.php" class="btn btn-outline-secondary">Cancelar</a>
                </div>
            </form>

            <div class="mt-4 text-center">
                <small class="text-muted">
                    Sua solicitação será processada em até 15 dias úteis, conforme previsto na LGPD.<br>
                    <a href="politica_privacidade.php">Leia nossa Política de Privacidade</a>
                </small>
            </div>
        <?php endif; ?>
    </div>

    <div class="footer">
        <p>&copy; <?= date('Y') ?> FreeFlex. Todos os direitos reservados.</p>
    </div>

    <script>
        function selecionarTipo(tipo) {
            document.querySelectorAll('.tipo-btn').forEach(btn => {
                btn.classList.remove('active');
            });
            document.querySelector(`[data-tipo="${tipo}"]`).classList.add('active');
            document.getElementById('tipo').value = tipo;
            
            const labelDoc = document.getElementById('labelDocumento');
            const inputDoc = document.getElementById('documento');
            
            if (tipo === 'prestador') {
                labelDoc.textContent = 'CPF *';
                inputDoc.placeholder = '000.000.000-00';
                inputDoc.maxLength = 14;
            } else {
                labelDoc.textContent = 'CNPJ *';
                inputDoc.placeholder = '00.000.000/0000-00';
                inputDoc.maxLength = 18;
            }
            inputDoc.value = '';
        }

        // Máscara para CPF/CNPJ
        document.getElementById('documento').addEventListener('input', function(e) {
            let value = e.target.value.replace(/\D/g, '');
            const tipo = document.getElementById('tipo').value;
            
            if (tipo === 'prestador') {
                // Máscara CPF
                if (value.length > 11) value = value.slice(0, 11);
                if (value.length > 9) {
                    value = value.replace(/(\d{3})(\d{3})(\d{3})(\d{1,2})/, '$1.$2.$3-$4');
                } else if (value.length > 6) {
                    value = value.replace(/(\d{3})(\d{3})(\d{1,3})/, '$1.$2.$3');
                } else if (value.length > 3) {
                    value = value.replace(/(\d{3})(\d{1,3})/, '$1.$2');
                }
            } else {
                // Máscara CNPJ
                if (value.length > 14) value = value.slice(0, 14);
                if (value.length > 12) {
                    value = value.replace(/(\d{2})(\d{3})(\d{3})(\d{4})(\d{1,2})/, '$1.$2.$3/$4-$5');
                } else if (value.length > 8) {
                    value = value.replace(/(\d{2})(\d{3})(\d{3})(\d{1,4})/, '$1.$2.$3/$4');
                } else if (value.length > 5) {
                    value = value.replace(/(\d{2})(\d{3})(\d{1,3})/, '$1.$2.$3');
                } else if (value.length > 2) {
                    value = value.replace(/(\d{2})(\d{1,3})/, '$1.$2');
                }
            }
            
            e.target.value = value;
        });
    </script>
</body>
</html>

