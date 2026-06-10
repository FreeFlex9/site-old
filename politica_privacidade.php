<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Política de Privacidade - FreeFlex</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <style>
        :root {
            --primary: #358c9c;
            --primary-dark: #2a7080;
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
            max-width: 900px;
            margin: -40px auto 40px;
            background: white;
            border-radius: 16px;
            box-shadow: 0 4px 20px rgba(0,0,0,0.1);
            padding: 40px;
        }
        h2 {
            color: var(--primary);
            margin-top: 30px;
            margin-bottom: 15px;
            font-size: 1.4rem;
        }
        h3 {
            color: #333;
            font-size: 1.1rem;
            margin-top: 20px;
        }
        p, li {
            color: #555;
            line-height: 1.8;
        }
        .last-update {
            color: #888;
            font-size: 0.9rem;
            margin-bottom: 30px;
        }
        .footer {
            text-align: center;
            padding: 30px;
            color: #666;
        }
        .btn-primary {
            background-color: var(--primary);
            border-color: var(--primary);
        }
        .btn-primary:hover {
            background-color: var(--primary-dark);
            border-color: var(--primary-dark);
        }
    </style>
</head>
<body>
    <div class="header">
        <img src="uploads/freeflex.png" alt="FreeFlex Logo">
        <h1>Política de Privacidade</h1>
        <p>FreeFlex - Conectando Empresas e Prestadores</p>
    </div>

    <div class="content">
        <p class="last-update">Última atualização: <?= date('d/m/Y') ?></p>

        <p>A <strong>FreeFlex</strong> está comprometida em proteger a privacidade e os dados pessoais de seus usuários. Esta Política de Privacidade descreve como coletamos, usamos, armazenamos e protegemos suas informações pessoais em conformidade com a Lei Geral de Proteção de Dados (LGPD - Lei nº 13.709/2018).</p>

        <h2>1. Dados Coletados</h2>
        <p>Coletamos os seguintes tipos de dados:</p>
        
        <h3>1.1 Dados de Cadastro</h3>
        <ul>
            <li><strong>Prestadores:</strong> Nome completo, CPF, e-mail, telefone, endereço, RG, CNH (opcional), PIS/PASEP, foto de perfil, documentos comprobatórios</li>
            <li><strong>Empresas:</strong> Nome fantasia, razão social, CNPJ, inscrição estadual, e-mail, telefone, endereço, cartão CNPJ</li>
        </ul>

        <h3>1.2 Dados de Uso</h3>
        <ul>
            <li>Histórico de serviços prestados/contratados</li>
            <li>Propostas enviadas e recebidas</li>
            <li>Avaliações e comentários</li>
            <li>Dados de geolocalização (para cálculo de distância entre prestador e local de serviço)</li>
        </ul>

        <h3>1.3 Dados Técnicos</h3>
        <ul>
            <li>Endereço IP</li>
            <li>Tipo de dispositivo e navegador</li>
            <li>Data e hora de acesso</li>
        </ul>

        <h2>2. Finalidade do Tratamento</h2>
        <p>Utilizamos seus dados para:</p>
        <ul>
            <li>Criar e gerenciar sua conta na plataforma</li>
            <li>Conectar prestadores de serviço com empresas</li>
            <li>Processar propostas e agendamentos de serviços</li>
            <li>Calcular distâncias e facilitar a logística</li>
            <li>Enviar notificações sobre demandas e propostas</li>
            <li>Processar avaliações e feedback</li>
            <li>Cumprir obrigações legais e regulatórias</li>
            <li>Melhorar nossos serviços e experiência do usuário</li>
        </ul>

        <h2>3. Base Legal</h2>
        <p>O tratamento de dados pessoais é realizado com base nas seguintes hipóteses legais previstas na LGPD:</p>
        <ul>
            <li><strong>Execução de contrato:</strong> Para prestação dos serviços contratados</li>
            <li><strong>Consentimento:</strong> Quando você aceita os termos de uso e política de privacidade</li>
            <li><strong>Legítimo interesse:</strong> Para melhorar nossos serviços</li>
            <li><strong>Cumprimento de obrigação legal:</strong> Para atender exigências legais</li>
        </ul>

        <h2>4. Compartilhamento de Dados</h2>
        <p>Seus dados podem ser compartilhados com:</p>
        <ul>
            <li><strong>Outros usuários da plataforma:</strong> Informações necessárias para a prestação de serviços (nome, contato, avaliações)</li>
            <li><strong>Prestadores de serviços técnicos:</strong> Hospedagem, e-mail, análise de dados</li>
            <li><strong>Autoridades públicas:</strong> Quando exigido por lei</li>
        </ul>
        <p>Não vendemos ou comercializamos seus dados pessoais a terceiros.</p>

        <h2>5. Armazenamento e Segurança</h2>
        <p>Seus dados são armazenados em servidores seguros com:</p>
        <ul>
            <li>Criptografia de dados sensíveis</li>
            <li>Controle de acesso restrito</li>
            <li>Backup regular</li>
            <li>Monitoramento de segurança</li>
        </ul>
        <p>Os dados são mantidos enquanto sua conta estiver ativa ou conforme necessário para cumprir obrigações legais.</p>

        <h2>6. Seus Direitos</h2>
        <p>De acordo com a LGPD, você tem direito a:</p>
        <ul>
            <li><strong>Acesso:</strong> Solicitar informações sobre seus dados</li>
            <li><strong>Correção:</strong> Corrigir dados incompletos ou desatualizados</li>
            <li><strong>Exclusão:</strong> Solicitar a exclusão de seus dados</li>
            <li><strong>Portabilidade:</strong> Receber seus dados em formato estruturado</li>
            <li><strong>Revogação:</strong> Revogar o consentimento a qualquer momento</li>
            <li><strong>Informação:</strong> Saber com quem seus dados foram compartilhados</li>
        </ul>

        <h2>7. Exclusão de Dados</h2>
        <p>Você pode solicitar a exclusão de sua conta e dados pessoais a qualquer momento através da nossa <a href="solicitar_exclusao.php">página de solicitação de exclusão</a>.</p>
        <p>Após a solicitação, seus dados serão excluídos em até 15 dias úteis, exceto aqueles que devemos manter por obrigação legal.</p>

        <h2>8. Cookies</h2>
        <p>Utilizamos cookies para:</p>
        <ul>
            <li>Manter sua sessão ativa</li>
            <li>Lembrar suas preferências</li>
            <li>Melhorar a experiência de navegação</li>
        </ul>

        <h2>9. Alterações nesta Política</h2>
        <p>Esta política pode ser atualizada periodicamente. Notificaremos sobre mudanças significativas através do e-mail cadastrado ou avisos na plataforma.</p>

        <h2>10. Contato</h2>
        <p>Para exercer seus direitos ou esclarecer dúvidas sobre esta política, entre em contato:</p>
        <ul>
            <li><strong>E-mail:</strong> privacidade@freeflex.com.br</li>
            <li><strong>Plataforma:</strong> <a href="solicitar_exclusao.php">Solicitação de Exclusão de Dados</a></li>
        </ul>

        <div class="text-center mt-5">
            <a href="index.php" class="btn btn-primary">Voltar para a página inicial</a>
        </div>
    </div>

    <div class="footer">
        <p>&copy; <?= date('Y') ?> FreeFlex. Todos os direitos reservados.</p>
    </div>
</body>
</html>

