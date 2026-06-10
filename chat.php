<?php
// Determina o tipo de usuário e ID
require_once 'session_bootstrap.php';
freeflex_start_session();
require_once 'conexao.php';

$user_id = null;
$tipo_usuario = null;
$header_file = '';
$footer_file = '';
$nome_usuario_logado = ''; // Para identificar remetente

if (isset($_SESSION['empresa_id'])) {
    $user_id = $_SESSION['empresa_id'];
    $tipo_usuario = 'empresa';
    $header_file = 'header_empresa.php';
    $footer_file = 'footer_empresa.php';
    $nome_usuario_logado = $_SESSION['empresa_nome'] ?? 'Empresa';
} elseif (isset($_SESSION['prestador_id'])) {
    $user_id = $_SESSION['prestador_id'];
    $tipo_usuario = 'prestador';
    $header_file = 'header_prestador.php';
    $footer_file = 'footer_prestador.php';
    $nome_usuario_logado = $_SESSION['prestador_nome'] ?? 'Prestador';
} else {
    // Redireciona para login se não estiver logado
    header("Location: login.php");
    exit;
}

// Inclui o header correto ANTES de qualquer output
require_once $header_file;

// --- Lógica de busca de conversas (movida de chat_list.php) ---
$query_chats = "
    SELECT
        p.id as proposta_id,
        d.empresa_id, p.prestador_id,
        CASE
            WHEN :tipo_usuario = 'empresa' THEN pr.nome
            ELSE e.nome_fantasia
        END as nome_contato,
        CASE
            WHEN :tipo_usuario = 'empresa' THEN pr.foto_perfil
            ELSE NULL -- Empresas não têm foto de perfil ainda
        END as foto_contato,
        (SELECT MAX(c.enviada_em) FROM chat c WHERE c.proposta_id = p.id) as ultima_mensagem_em,
         s.nome as nome_servico, -- Adiciona nome do serviço
         d.data as data_servico, -- Adiciona data do serviço
         (SELECT mensagem FROM chat c WHERE c.proposta_id = p.id ORDER BY c.enviada_em DESC LIMIT 1) as ultima_mensagem_texto, -- Última mensagem
         (SELECT COUNT(*) FROM chat c WHERE c.proposta_id = p.id AND c.destinatario_id = :user_id AND c.lida = 0) as mensagens_nao_lidas -- Contagem não lidas (requer campo 'lida') -> Simplificado: sem contagem por agora
    FROM propostas p
    JOIN demandas d ON p.demanda_id = d.id
    JOIN servicos s ON d.servico_id = s.id -- Join para pegar nome do serviço
    LEFT JOIN prestadores pr ON p.prestador_id = pr.id
    LEFT JOIN empresas e ON d.empresa_id = e.id
    WHERE
        EXISTS (SELECT 1 FROM chat c WHERE c.proposta_id = p.id) -- Garante que há mensagens
        AND (
            (:tipo_usuario = 'empresa' AND d.empresa_id = :user_id) OR
            (:tipo_usuario = 'prestador' AND p.prestador_id = :user_id)
        )
         AND p.status = 'aceita' -- Mostra apenas chats de propostas aceitas (pode ajustar)
    ORDER BY ultima_mensagem_em DESC
";

$stmt_chats = $pdo->prepare($query_chats);
$stmt_chats->bindParam(':tipo_usuario', $tipo_usuario, PDO::PARAM_STR);
$stmt_chats->bindParam(':user_id', $user_id, PDO::PARAM_INT);
$stmt_chats->execute();
$conversas = $stmt_chats->fetchAll(PDO::FETCH_ASSOC);
// --- Fim da lógica de busca de conversas ---


// --- Lógica para carregar a conversa ativa ---
$proposta_ativa_id = isset($_GET['proposta_id']) ? intval($_GET['proposta_id']) : ($conversas[0]['proposta_id'] ?? 0); // Pega do GET ou a primeira da lista
$conversa_ativa_info = null;
$nome_destinatario_ativo = 'Ninguém';
$foto_destinatario_ativo_url = 'https://placehold.co/40/secondary/ffffff?text=?';
$id_destinatario_ativo = 0;
$nome_servico_ativo = '';
$data_servico_ativo = '';


if ($proposta_ativa_id > 0) {
    // Encontra os dados da conversa ativa na lista já buscada
    foreach ($conversas as $c) {
        if ($c['proposta_id'] == $proposta_ativa_id) {
            $conversa_ativa_info = $c;
            break;
        }
    }

    // Se encontrou (significa que pertence ao usuário e está na lista)
    if ($conversa_ativa_info) {
        $nome_destinatario_ativo = $conversa_ativa_info['nome_contato'];
        $nome_servico_ativo = $conversa_ativa_info['nome_servico'];
        $data_servico_ativo = date('d/m/Y', strtotime($conversa_ativa_info['data_servico']));

        // Define ID e Foto do destinatário
        if ($tipo_usuario == 'empresa') {
            $id_destinatario_ativo = $conversa_ativa_info['prestador_id'];
            $foto_destinatario_ativo_url = (!empty($conversa_ativa_info['foto_contato']) && file_exists($conversa_ativa_info['foto_contato']))
                ? $conversa_ativa_info['foto_contato'] . '?t=' . time()
                : 'https://placehold.co/40/1cc88a/ffffff?text=' . strtoupper(substr($nome_destinatario_ativo, 0, 1));
        } else { // Prestador logado
            $id_destinatario_ativo = $conversa_ativa_info['empresa_id'];
            $foto_destinatario_ativo_url = 'https://placehold.co/40/0d6efd/ffffff?text=' . strtoupper(substr($nome_destinatario_ativo, 0, 1)); // Placeholder azul para empresa
        }
    } else {
         // Se a proposta_id do GET não pertence ao usuário ou não está na lista (não tem chat, etc.)
         $proposta_ativa_id = 0; // Reseta para não tentar carregar
    }
}
// --- Fim da lógica da conversa ativa ---

?>

<!-- Page Heading -->
<h1 class="h3 mb-4 text-gray-800">Chat</h1>

<div class="card shadow mb-4">
    <div class="row g-0">
        <!-- Coluna da Lista de Conversas -->
        <div class="col-12 col-lg-4 border-end" style="min-height: 600px; max-height: 600px; overflow-y: auto;">
            <div class="p-3 border-bottom">
                <h6 class="m-0 font-weight-bold text-primary">Conversas</h6>
                 <!-- Adicionar campo de busca aqui futuramente -->
            </div>
            <div class="list-group list-group-flush" id="lista-conversas">
                <?php if (empty($conversas)): ?>
                    <div class="p-3 text-center text-muted">Nenhuma conversa encontrada.</div>
                <?php else: ?>
                    <?php foreach ($conversas as $conversa):
                        $proposta_iter_id = $conversa['proposta_id'];
                        $nome_contato_iter = $conversa['nome_contato'];
                        $foto_contato_iter = $conversa['foto_contato'];
                        $nome_servico_iter = $conversa['nome_servico'];
                        $data_servico_iter = date('d/m/Y', strtotime($conversa['data_servico']));
                        $ultima_msg_texto_iter = $conversa['ultima_mensagem_texto'];
                        $ultima_msg_em_iter = $conversa['ultima_mensagem_em'] ? date('d/m H:i', strtotime($conversa['ultima_mensagem_em'])) : '';

                        // Define foto padrão baseada no tipo de usuário logado
                         $foto_url_iter = 'https://placehold.co/50/secondary/ffffff?text=' . strtoupper(substr($nome_contato_iter, 0, 1));
                         if ($tipo_usuario == 'empresa') { // Empresa logada, contato é prestador
                             if (!empty($foto_contato_iter) && file_exists($foto_contato_iter)) {
                                 $foto_url_iter = $foto_contato_iter . '?t=' . time();
                             } else {
                                 $foto_url_iter = 'https://placehold.co/50/1cc88a/ffffff?text=' . strtoupper(substr($nome_contato_iter, 0, 1)); // Verde para prestador
                             }
                         } else { // Prestador logado, contato é empresa
                              $foto_url_iter = 'https://placehold.co/50/0d6efd/ffffff?text=' . strtoupper(substr($nome_contato_iter, 0, 1)); // Azul para empresa
                         }
                    ?>
                    <a href="#"
                       class="list-group-item list-group-item-action conversation-item <?= ($proposta_iter_id == $proposta_ativa_id) ? 'active' : '' ?>"
                       data-proposta-id="<?= $proposta_iter_id ?>"
                       data-destinatario-id="<?= ($tipo_usuario == 'empresa' ? $conversa['prestador_id'] : $conversa['empresa_id']) ?>"
                       data-destinatario-nome="<?= htmlspecialchars($nome_contato_iter) ?>"
                       data-destinatario-foto="<?= $foto_url_iter ?>"
                       data-servico-nome="<?= htmlspecialchars($nome_servico_iter) ?>"
                       data-servico-data="<?= $data_servico_iter ?>"
                       onclick="selecionarConversa(this); return false;">
                        <div class="d-flex align-items-center">
                            <img src="<?= $foto_url_iter ?>" alt="Foto" class="rounded-circle me-3" style="width: 50px; height: 50px; object-fit: cover;">
                            <div class="flex-grow-1" style="min-width: 0;"> <!-- min-width: 0 para truncar texto -->
                                <div class="d-flex justify-content-between">
                                    <h6 class="mb-1 text-truncate"><?= htmlspecialchars($nome_contato_iter) ?></h6>
                                    <small class="text-muted text-nowrap ms-2"><?= $ultima_msg_em_iter ?></small>
                                </div>
                                <small class="d-block text-muted text-truncate">
                                    <?= htmlspecialchars($nome_servico_iter) ?> em <?= $data_servico_iter ?>
                                </small>
                                <small class="d-block text-muted text-truncate mt-1">
                                    <?= htmlspecialchars($ultima_msg_texto_iter ?? '...') ?>
                                </small>
                            </div>
                             <!-- <span class="badge bg-danger rounded-pill ms-2">3</span> Indicador não lidas -->
                        </div>
                    </a>
                    <?php endforeach; ?>
                <?php endif; ?>
            </div>
        </div>

        <!-- Coluna da Conversa Ativa -->
        <div class="col-12 col-lg-8" style="display: flex; flex-direction: column; min-height: 600px;">
             <!-- Cabeçalho da Conversa -->
             <div class="p-3 border-bottom d-flex align-items-center" id="chat-header">
                <img src="<?= $foto_destinatario_ativo_url ?>" id="chat-header-foto" alt="Foto" class="rounded-circle me-3" style="width: 40px; height: 40px; object-fit: cover;">
                <div>
                    <h6 class="m-0 font-weight-bold text-primary" id="chat-header-nome"><?= htmlspecialchars($nome_destinatario_ativo) ?></h6>
                    <small class="text-muted" id="chat-header-servico"><?= $proposta_ativa_id > 0 ? "Ref: Serviço " . htmlspecialchars($nome_servico_ativo) . " em " . $data_servico_ativo : "Selecione uma conversa" ?></small>
                </div>
             </div>

             <!-- Mensagens -->
            <div class="chat-messages flex-grow-1 p-3" id="chat-messages" style="overflow-y: auto; background-color: #f8f9fc;">
                <!-- Mensagens serão carregadas aqui -->
                 <?php if ($proposta_ativa_id == 0): ?>
                    <div class="text-center text-muted h-100 d-flex align-items-center justify-content-center">
                        Selecione uma conversa na lista ao lado para começar.
                    </div>
                 <?php else: ?>
                     <div class="text-center text-muted" id="loading-message">Carregando mensagens...</div>
                 <?php endif; ?>
            </div>

             <!-- Input de Mensagem -->
            <div class="chat-input p-3 border-top bg-light">
                 <form class="d-flex gap-2" id="chat-form" onsubmit="return enviarMensagem();">
                    <input type="hidden" id="proposta_id" value="<?= $proposta_ativa_id ?>">
                    <input type="hidden" id="remetente_id" value="<?= $user_id ?>">
                    <input type="hidden" id="destinatario_id" value="<?= $id_destinatario_ativo ?>">
                    <input type="text" id="mensagem" class="form-control" placeholder="<?= $proposta_ativa_id > 0 ? 'Digite sua mensagem...' : 'Selecione uma conversa' ?>" required autocomplete="off" <?= $proposta_ativa_id == 0 ? 'disabled' : '' ?>>
                    <button class="btn btn-primary" type="submit" <?= $proposta_ativa_id == 0 ? 'disabled' : '' ?>><i class="fas fa-paper-plane"></i></button>
                </form>
            </div>
        </div>
    </div>
</div>

<!-- CSS Interno para Estilo do Chat -->
<style>
    .conversation-item.active {
        background-color: #e9f5ff; /* Fundo azul claro para item ativo */
        border-left: 3px solid #0d6efd;
    }
    .chat-messages { list-style: none; padding: 0; margin: 0; }
    .msg { margin-bottom: 15px; display: flex; flex-direction: column; /* Para nome ficar em cima */ }
    .msg .sender-name {
        font-size: 0.8em;
        color: #666;
        margin-bottom: 3px;
    }
    .msg .content {
        padding: 10px 15px;
        border-radius: 18px;
        max-width: 75%;
        position: relative;
        word-wrap: break-word;
        width: fit-content; /* Ajusta a largura ao conteúdo */
    }
    .msg .timestamp {
        font-size: 0.75em;
        color: #888;
        margin-top: 5px;
        text-align: right; /* Timestamp sempre à direita dentro do balão */
    }

    /* Mensagem do Remetente (Usuário Logado) */
    .msg.remetente { align-items: <?= ($tipo_usuario == 'empresa') ? 'flex-start' : 'flex-end' ?>; } /* Empresa: Esquerda, Prestador: Direita */
    .msg.remetente .sender-name { text-align: <?= ($tipo_usuario == 'empresa') ? 'left' : 'right' ?>; }
    .msg.remetente .content {
        background-color: <?= ($tipo_usuario == 'empresa') ? '#cfe2ff' : '#d1e7dd' ?>; /* Empresa: Azul, Prestador: Verde */
        color: #000;
        border-bottom-left-radius: <?= ($tipo_usuario == 'empresa') ? '5px' : '18px' ?>; /* Ponta esquerda para empresa */
        border-bottom-right-radius: <?= ($tipo_usuario == 'prestador') ? '5px' : '18px' ?>; /* Ponta direita para prestador */
        align-self: <?= ($tipo_usuario == 'empresa') ? 'flex-start' : 'flex-end' ?>; /* Alinha o balão */
    }

    /* Mensagem do Destinatário (Outro usuário) */
    .msg.destinatario { align-items: <?= ($tipo_usuario == 'empresa') ? 'flex-end' : 'flex-start' ?>; } /* Empresa logada: Destinatário (Prestador) na Direita, Prestador logado: Destinatário (Empresa) na Esquerda */
    .msg.destinatario .sender-name { text-align: <?= ($tipo_usuario == 'empresa') ? 'right' : 'left' ?>; }
    .msg.destinatario .content {
        background-color: <?= ($tipo_usuario == 'empresa') ? '#d1e7dd' : '#cfe2ff' ?>; /* Empresa logada: Destinatário (Prestador) Verde, Prestador logado: Destinatário (Empresa) Azul */
        color: #000;
        border-bottom-left-radius: <?= ($tipo_usuario == 'prestador') ? '5px' : '18px' ?>; /* Ponta esquerda para empresa */
        border-bottom-right-radius: <?= ($tipo_usuario == 'empresa') ? '5px' : '18px' ?>; /* Ponta direita para prestador */
        align-self: <?= ($tipo_usuario == 'empresa') ? 'flex-end' : 'flex-start' ?>; /* Alinha o balão */
    }

</style>

<script>
    const chatMessages = document.getElementById('chat-messages');
    const mensagemInput = document.getElementById('mensagem');
    const chatForm = document.getElementById('chat-form');
    const propostaIdInput = document.getElementById('proposta_id');
    const remetenteIdInput = document.getElementById('remetente_id');
    const destinatarioIdInput = document.getElementById('destinatario_id');
    const loadingMessageDiv = document.getElementById('loading-message');

    const chatHeaderFoto = document.getElementById('chat-header-foto');
    const chatHeaderNome = document.getElementById('chat-header-nome');
    const chatHeaderServico = document.getElementById('chat-header-servico');

    let pollingInterval;
    let currentPropostaId = <?= $proposta_ativa_id ?>; // ID da conversa ativa

    function formatarDataHora(isoString) {
        if (!isoString) return '';
        const data = new Date(isoString);
        const dia = String(data.getDate()).padStart(2, '0');
        const mes = String(data.getMonth() + 1).padStart(2, '0');
        const hora = String(data.getHours()).padStart(2, '0');
        const minuto = String(data.getMinutes()).padStart(2, '0');
        return `${dia}/${mes} ${hora}:${minuto}`;
    }

    function escapeHtml(unsafe) {
        if (unsafe === null || unsafe === undefined) return '';
        return unsafe
             .toString()
             .replace(/&/g, "&amp;")
             .replace(/</g, "&lt;")
             .replace(/>/g, "&gt;")
             .replace(/"/g, "&quot;")
             .replace(/'/g, "&#039;");
    }

    function renderizarMensagens(mensagensData) {
        let html = '';
        if (!mensagensData || mensagensData.length === 0) {
            html = '<div class="text-center text-muted">Nenhuma mensagem ainda.</div>';
        } else {
            mensagensData.forEach(msg => {
                // tipo_remetente vem do backend ('remetente' ou 'destinatario' relativo ao usuário logado)
                const classeTipo = msg.tipo_remetente;
                const dataHoraFormatada = formatarDataHora(msg.enviada_em);
                const nomeRemetente = escapeHtml(msg.nome_remetente);

                html += `
                  <div class="msg ${classeTipo}">
                    <div class="sender-name">${nomeRemetente}</div>
                    <div class="content">
                      ${escapeHtml(msg.mensagem)}
                      <div class="timestamp">${dataHoraFormatada}</div>
                    </div>
                  </div>
                `;
            });
        }
        chatMessages.innerHTML = html;
        // Rolar para o final
        chatMessages.scrollTop = chatMessages.scrollHeight;

        // Oculta "Carregando..." se existir
        if (loadingMessageDiv) {
             loadingMessageDiv.style.display = 'none';
        }
    }


    function carregarMensagens(propostaId) {
        if (!propostaId || propostaId <= 0) {
            // chatMessages.innerHTML = '<div class="text-center text-muted">Selecione uma conversa.</div>';
            return;
        }
        // console.log("Carregando mensagens para:", propostaId); // Debug

        fetch('get_chat.php?proposta_id=' + propostaId)
            .then(resp => {
                if (!resp.ok) {
                    throw new Error(`HTTP error! status: ${resp.status}`);
                }
                return resp.json();
            })
            .then(data => {
                // console.log("Mensagens recebidas:", data); // Debug
                if (data.error) {
                     console.error("Erro do servidor:", data.error);
                     chatMessages.innerHTML = `<div class="text-center text-danger">Erro ao carregar mensagens: ${escapeHtml(data.error)}</div>`;
                } else {
                    renderizarMensagens(data.mensagens);
                }
            })
            .catch(error => {
                console.error("Erro ao buscar mensagens:", error);
                chatMessages.innerHTML = '<div class="text-center text-danger">Erro de conexão ao carregar mensagens.</div>';
            });
    }

    function enviarMensagem() {
      if (!currentPropostaId || currentPropostaId <= 0) return false;

      const mensagem = mensagemInput.value.trim();
      if (mensagem === '') return false;

      const form = new FormData();
      form.append('proposta_id', currentPropostaId);
      form.append('remetente_id', remetenteIdInput.value);
      form.append('destinatario_id', destinatarioIdInput.value);
      form.append('mensagem', mensagem);

      // Desabilita input e botão enquanto envia
      mensagemInput.disabled = true;
      document.querySelector('.chat-input button').disabled = true;


      fetch('send_chat.php', { method: 'POST', body: form })
        .then(resp => resp.text())
        .then(text => {
            if (text === 'ok') {
                mensagemInput.value = '';
                carregarMensagens(currentPropostaId); // Carrega imediatamente após enviar
            } else {
                console.error("Erro ao enviar mensagem:", text);
                alert("Não foi possível enviar a mensagem. Tente novamente.");
            }
        })
        .catch(error => {
            console.error("Erro na requisição de envio:", error);
            alert("Erro de conexão ao enviar a mensagem.");
        })
        .finally(() => {
             // Reabilita input e botão
            mensagemInput.disabled = false;
            document.querySelector('.chat-input button').disabled = false;
            mensagemInput.focus(); // Foca no input novamente
        });

      return false; // Impede o submit padrão do formulário
    }

    function selecionarConversa(element) {
        const propostaId = element.dataset.propostaId;
        const destinatarioId = element.dataset.destinatarioId;
        const destinatarioNome = element.dataset.destinatarioNome;
        const destinatarioFoto = element.dataset.destinatarioFoto;
        const servicoNome = element.dataset.servicoNome;
        const servicoData = element.dataset.servicoData;

        // Atualiza o estado global
        currentPropostaId = propostaId;

        // Atualiza os inputs hidden do formulário
        propostaIdInput.value = propostaId;
        destinatarioIdInput.value = destinatarioId;

        // Atualiza o cabeçalho do chat
        chatHeaderFoto.src = destinatarioFoto;
        chatHeaderNome.innerText = destinatarioNome;
        chatHeaderServico.innerText = `Ref: Serviço ${servicoNome} em ${servicoData}`;

        // Habilita formulário de envio
        mensagemInput.disabled = false;
        mensagemInput.placeholder = 'Digite sua mensagem...';
        document.querySelector('.chat-input button').disabled = false;

        // Marca item como ativo na lista
        document.querySelectorAll('.conversation-item.active').forEach(item => item.classList.remove('active'));
        element.classList.add('active');

        // Limpa mensagens antigas e mostra "Carregando..."
        chatMessages.innerHTML = '<div class="text-center text-muted" id="loading-message">Carregando mensagens...</div>';
        const newLoadingDiv = document.getElementById('loading-message'); // Pega a nova div
        if (newLoadingDiv) newLoadingDiv.style.display = 'block';


        // Para o polling antigo e inicia um novo para a conversa selecionada
        if (pollingInterval) clearInterval(pollingInterval);
        carregarMensagens(propostaId); // Carga inicial
        pollingInterval = setInterval(() => carregarMensagens(propostaId), 5000); // Verifica a cada 5 segundos

        // Atualiza URL sem recarregar (opcional)
        const url = new URL(window.location);
        url.searchParams.set('proposta_id', propostaId);
        window.history.pushState({}, '', url);

        mensagemInput.focus();
    }

    // Inicia o polling para a conversa ativa (se houver) e carrega mensagens iniciais
    document.addEventListener('DOMContentLoaded', () => {
        if (currentPropostaId > 0) {
            carregarMensagens(currentPropostaId); // Carga inicial da conversa ativa
            pollingInterval = setInterval(() => carregarMensagens(currentPropostaId), 5000);
            mensagemInput.focus();
        } else {
            // Se nenhuma conversa ativa, desabilita input
             mensagemInput.disabled = true;
             mensagemInput.placeholder = 'Selecione uma conversa';
             document.querySelector('.chat-input button').disabled = true;
        }
    });

     // Limpa o intervalo quando a página é descarregada
     window.addEventListener('beforeunload', () => {
        if (pollingInterval) {
            clearInterval(pollingInterval);
        }
    });

</script>

<?php include $footer_file; ?>
