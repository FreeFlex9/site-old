<?php
require_once 'header_empresa.php'; // Inclui o cabeçalho padrão
// Conexão e session já estão no header

$empresa_id = $_SESSION['empresa_id'];
$demanda_id_filtro = isset($_GET['demanda_id']) ? intval($_GET['demanda_id']) : 0;

// Buscar todas as demandas da empresa para o filtro (ativas ou recentes)
// Incluindo os novos status
$stmt_demandas = $pdo->prepare("SELECT d.id, s.nome AS servico, d.data, d.quantidade_necessaria, d.quantidade_confirmada FROM demandas d JOIN servicos s ON d.servico_id = s.id WHERE d.empresa_id = ? AND d.status IN ('aberta', 'agendada', 'parcialmente_agendada', 'pendente_aprovacao_admin', 'concluida', 'pendente_aceite_prestador', 'rejeitada_prestador') ORDER BY d.data DESC LIMIT 100"); // Aumentado limite e adicionado status
$stmt_demandas->execute([$empresa_id]);
$demandas_empresa = $stmt_demandas->fetchAll(PDO::FETCH_ASSOC);

// --- Função Haversine para cálculo de distância ---
function haversineGreatCircleDistance($latitudeFrom, $longitudeFrom, $latitudeTo, $longitudeTo, $earthRadius = 6371) {
     if ($latitudeFrom === null || $longitudeFrom === null || $latitudeTo === null || $longitudeTo === null) {
        return null; // Não calcula se faltar coordenada
    }
    // convert from degrees to radians
    $latFrom = deg2rad($latitudeFrom);
    $lonFrom = deg2rad($longitudeFrom);
    $latTo = deg2rad($latitudeTo);
    $lonTo = deg2rad($longitudeTo);

    $latDelta = $latTo - $latFrom;
    $lonDelta = $lonTo - $lonFrom;

    $angle = 2 * asin(sqrt(pow(sin($latDelta / 2), 2) +
        cos($latFrom) * cos($latTo) * pow(sin($lonDelta / 2), 2)));
    return $angle * $earthRadius;
}
// --- Fim Função Haversine ---


// Busca informações da demanda selecionada (se houver filtro) - incluindo coords
$demanda_info = null;
$demanda_lat = null;
$demanda_lon = null;
if ($demanda_id_filtro > 0) {
    $stmt_info = $pdo->prepare("SELECT d.*, s.nome as nome_servico FROM demandas d JOIN servicos s ON d.servico_id = s.id WHERE d.id = ? AND d.empresa_id = ?");
    $stmt_info->execute([$demanda_id_filtro, $empresa_id]);
    $demanda_info = $stmt_info->fetch(PDO::FETCH_ASSOC);
    if ($demanda_info) {
        $demanda_lat = $demanda_info['latitude'];
        $demanda_lon = $demanda_info['longitude'];
    }
}


// Construir query base para propostas (incluindo coords do prestador)
$query = "
    SELECT
        p.id,
        pr.id as prestador_id, /* ID do prestador */
        pr.nome AS nome_prestador,
        pr.email AS prestador_email,
        pr.telefone AS prestador_telefone, /* Adicionado telefone */
        pr.foto_perfil AS prestador_foto, /* Adicionado foto */
        pr.latitude as prestador_latitude, pr.longitude as prestador_longitude, /* Coords Prestador */
        (SELECT AVG(nota) FROM avaliacoes WHERE prestador_id = pr.id) as media_avaliacoes, /* Adicionado média */
        (SELECT COUNT(*) FROM avaliacoes WHERE prestador_id = pr.id) as total_avaliacoes, /* Adicionado total avaliações */
        p.valor_total, /* Valor da proposta individual */
        p.status,
        p.mensagem,
        p.enviado_em, /* Adicionado data envio */
        d.id AS demanda_id,
        d.quantidade_necessaria, d.quantidade_confirmada, /* Quantidades da demanda */
        s.nome AS servico,
        d.data,
        d.hora_inicio,
        d.hora_fim,
        d.local,
        d.status as status_demanda,
        d.latitude as demanda_latitude, d.longitude as demanda_longitude /* Coords Demanda */
    FROM propostas p
    JOIN prestadores pr ON pr.id = p.prestador_id
    JOIN demandas d ON d.id = p.demanda_id
    JOIN servicos s ON s.id = d.servico_id
    WHERE d.empresa_id = :empresa_id";

$params = [':empresa_id' => $empresa_id];

// Adicionar filtro de demanda se selecionado
if ($demanda_id_filtro > 0) {
    $query .= " AND d.id = :demanda_id";
    $params[':demanda_id'] = $demanda_id_filtro;
}

// --- Executa Query Inicial ---
$stmt = $pdo->prepare($query);
$stmt->execute($params);
$propostas = $stmt->fetchAll(PDO::FETCH_ASSOC);
// --- Fim Executa Query Inicial ---


// --- Pós-processamento para Calcular Distância e Ordenar ---
$lista_propostas = [];
$demanda_tem_coords = ($demanda_lat !== null && $demanda_lon !== null);

foreach ($propostas as $p) {
    $distancia_km = null;
    if ($demanda_tem_coords) { // Só calcula se a demanda tiver coords
        $distancia_km = haversineGreatCircleDistance(
            $demanda_lat, $demanda_lon,
            $p['prestador_latitude'], $p['prestador_longitude']
        );
    }
    $p['distancia_km'] = $distancia_km; // Adiciona mesmo se for null
    $lista_propostas[] = $p;
}

// Ordena: Pendente da empresa, Pendente Prestador, depois por Distância (se disponível), depois Data Envio
usort($lista_propostas, function($a, $b) {
    // Prioridade Status
    $status_order = [
        'pendente' => 1,
        'pendente_aceite_prestador' => 2,
        'pendente_aprovacao_admin' => 3,
        'aceita' => 4,
        'rejeitada' => 5,
        'rejeitada_admin' => 5,
        'rejeitada_prestador' => 5
    ];
    $order_a = $status_order[$a['status']] ?? 99;
    $order_b = $status_order[$b['status']] ?? 99;
    if ($order_a !== $order_b) {
        return $order_a <=> $order_b;
    }

    // Prioridade Distância (Menor primeiro, nulos no fim)
    $dist_a = $a['distancia_km'];
    $dist_b = $b['distancia_km'];
    if ($dist_a !== null || $dist_b !== null) { // Só ordena por distância se pelo menos um tiver
        if ($dist_a === null) return 1;
        if ($dist_b === null) return -1;
        $dist_cmp = $dist_a <=> $dist_b;
        if ($dist_cmp !== 0) return $dist_cmp;
    }

    // Desempate por Data de Envio (Mais recente primeiro)
    return strtotime($b['enviado_em']) <=> strtotime($a['enviado_em']);
});
// --- Fim Pós-processamento ---


// Funções de formatação de status (DEMANDA)
function getStatusBadgeClass($status) {
    switch ($status) {
        case 'pendente_aprovacao_admin': return 'bg-info text-dark';
        case 'pendente_aceite_prestador': return 'bg-warning text-dark';
        case 'aberta': return 'bg-primary';
        case 'parcialmente_agendada': return 'bg-info'; // Novo status visual
        case 'agendada': return 'bg-success';
        case 'concluida': return 'bg-secondary';
        case 'cancelada': return 'bg-danger';
        case 'rejeitada_admin': return 'bg-danger';
        case 'rejeitada_prestador': return 'bg-danger';
        default: return 'bg-light text-dark';
    }
}
function formatStatusText($status) {
     switch ($status) {
        case 'pendente_aprovacao_admin': return 'Aguardando Admin';
        case 'pendente_aceite_prestador': return 'Aguardando Prestador';
        case 'aberta': return 'Aberta (Propostas)';
         case 'parcialmente_agendada': return 'Parcialmente Agendada'; // Novo status visual
        case 'agendada': return 'Agendada (Completa)';
        case 'concluida': return 'Concluída';
        case 'cancelada': return 'Cancelada';
        case 'rejeitada_admin': return 'Rejeitada (Admin)';
        case 'rejeitada_prestador': return 'Rejeitada (Prestador)';
        default: return ucfirst($status);
    }
}

// Funções de formatação de status (PROPOSTA)
function getStatusBadgeClassProposta($status) {
    switch ($status) {
        case 'pendente': return 'bg-warning text-dark'; // Aguardando Ação da Empresa
        case 'pendente_aceite_prestador': return 'bg-info text-dark'; // Aguardando Aceite do Prestador
        case 'aceita': return 'bg-success text-white'; // Aprovada e Agendada
        case 'rejeitada': return 'bg-secondary text-white'; // Rejeitada pela Empresa
        case 'pendente_aprovacao_admin': return 'bg-primary text-white'; // Aguardando Admin
        case 'rejeitada_admin': return 'bg-danger text-white'; // Rejeitada pelo Admin
        case 'rejeitada_prestador': return 'bg-danger text-white'; // Rejeitada pelo Prestador
        default: return 'bg-light text-dark';
    }
}

function formatStatusTextProposta($status) {
    switch ($status) {
        case 'pendente': return 'Pendente (Sua Ação)';
        case 'pendente_aceite_prestador': return 'Aguardando Prestador';
        case 'aceita': return 'Aceita (Agendada)';
        case 'rejeitada': return 'Rejeitada (Empresa)';
        case 'pendente_aprovacao_admin': return 'Aguardando Admin';
        case 'rejeitada_admin': return 'Rejeitada (Admin)';
        case 'rejeitada_prestador': return 'Rejeitada (Prestador)';
        default: return ucfirst($status);
    }
}

function exibirEstrelas($nota) {
    $nota_int = round($nota ?? 0);
    $html = '';
    for ($i = 1; $i <= 5; $i++) {
        $html .= '<i class="fas fa-star ' . ($i <= $nota_int ? 'text-warning' : 'text-muted') . '"></i>';
    }
     $html .= ' <small>(' . number_format($nota ?? 0, 1, ',') . ')</small>';
    return $html;
}

?>

<!-- Page Heading -->
<div class="d-sm-flex align-items-center justify-content-between mb-4">
     <h1 class="h3 mb-0 text-gray-800">Propostas Recebidas</h1>
     <a href="minhas_demandas_empresa.php" class="btn btn-sm btn-secondary shadow-sm"><i class="fas fa-arrow-left fa-sm text-white-50"></i> Voltar para Minhas Demandas</a>
</div>


<?php if (!empty($_SESSION['mensagem_sucesso'])): ?>
<div class="alert alert-success alert-dismissible fade show" role="alert">
    <?= htmlspecialchars($_SESSION['mensagem_sucesso']) ?>
    <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
</div>
<?php unset($_SESSION['mensagem_sucesso']); ?>
<?php endif; ?>
<?php if (!empty($_SESSION['erro_proposta'])): ?>
<div class="alert alert-danger alert-dismissible fade show" role="alert">
    <?= htmlspecialchars($_SESSION['erro_proposta']) ?>
    <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
</div>
<?php unset($_SESSION['erro_proposta']); ?>
<?php endif; ?>

<!-- Filtro e Info da Demanda -->
<div class="card shadow mb-4">
     <div class="card-body">
        <form method="GET" class="row g-3 align-items-end mb-3">
            <div class="col-md-8">
                <label for="demanda_id" class="form-label">Filtrar por Demanda:</label>
                <select name="demanda_id" id="demanda_id" class="form-select" onchange="this.form.submit()">
                    <option value="0">Todas as Demandas com Propostas</option>
                    <?php foreach ($demandas_empresa as $demanda): ?>
                        <option value="<?= $demanda['id'] ?>" <?= ($demanda_id_filtro == $demanda['id']) ? 'selected' : '' ?>>
                            <?= $demanda['id'] ?>: <?= htmlspecialchars($demanda['servico']) ?> - <?= date('d/m/Y', strtotime($demanda['data'])) ?> (<?= $demanda['quantidade_confirmada'] ?>/<?= $demanda['quantidade_necessaria'] ?>)
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-md-4">
                <a href="ver_propostas.php" class="btn btn-outline-secondary w-100">Limpar Filtro</a>
            </div>
        </form>

        <?php if ($demanda_info): ?>
        <hr>
        <h5 class="mb-3">Detalhes da Demanda Selecionada (ID: <?= $demanda_info['id'] ?>)</h5>
        <div class="row">
            <div class="col-md-6">
                <p><strong>Serviço:</strong> <?= htmlspecialchars($demanda_info['nome_servico']) ?></p>
                <p><strong>Data:</strong> <?= date('d/m/Y', strtotime($demanda_info['data'])) ?></p>
                <p><strong>Horário:</strong> <?= substr($demanda_info['hora_inicio'], 0, 5) ?> - <?= substr($demanda_info['hora_fim'], 0, 5) ?></p>
                 <p><strong>Prestadores:</strong> <?= $demanda_info['quantidade_confirmada'] ?> / <?= $demanda_info['quantidade_necessaria'] ?> (Confirmados / Necessários)</p>
            </div>
            <div class="col-md-6">
                 <p><strong>Local:</strong> <?= htmlspecialchars($demanda_info['local']) ?>
                     <?php if (!$demanda_tem_coords): ?>
                        <small class="text-warning ms-1" title="Coordenadas não disponíveis para esta demanda. Cálculo de distância pode falhar."><i class="fas fa-exclamation-triangle"></i></small>
                     <?php endif; ?>
                 </p>
                 <?php $valor_por_prestador = $demanda_info['quantidade_necessaria'] > 0 ? ($demanda_info['valor_total'] / $demanda_info['quantidade_necessaria']) : 0; ?>
                 <p><strong>Valor (por prestador):</strong> R$ <?= number_format($valor_por_prestador, 2, ',', '.') ?></p> <!-- Label ajustado -->
                 <p><strong>Status Demanda:</strong> <span class="badge <?= getStatusBadgeClass($demanda_info['status']) ?>"><?= formatStatusText($demanda_info['status']) ?></span></p>
            </div>
            <div class="col-12 mt-2">
                 <p><strong>Descrição:</strong> <?= nl2br(htmlspecialchars($demanda_info['descricao'])) ?></p>
            </div>
        </div>
        <?php endif; ?>
    </div>
</div>


<?php if (count($lista_propostas) === 0): ?>
<div class="alert alert-info">
    <?php if ($demanda_id_filtro > 0): ?>
    Nenhuma proposta encontrada para esta demanda específica.
    <?php else: ?>
    Nenhuma proposta recebida até o momento para as demandas filtradas.
    <?php endif; ?>
</div>
<?php else: ?>
<div class="row">
    <?php foreach ($lista_propostas as $p):
        $foto_prestador_url = (!empty($p['prestador_foto']) && file_exists($p['prestador_foto']))
            ? $p['prestador_foto'] . '?t=' . time()
            : 'https://placehold.co/100/adb5bd/ffffff?text=' . strtoupper(substr($p['nome_prestador'], 0, 1));
        $card_border = 'secondary'; // Default
        if ($p['status'] === 'pendente') $card_border = 'warning';
        elseif ($p['status'] === 'pendente_aceite_prestador') $card_border = 'info';
        elseif ($p['status'] === 'pendente_aprovacao_admin') $card_border = 'primary';
        elseif ($p['status'] === 'aceita') $card_border = 'success';
        elseif (in_array($p['status'], ['rejeitada', 'rejeitada_admin', 'rejeitada_prestador'])) $card_border = 'danger';

        // Formata distância
        $distancia_formatada = $p['distancia_km'] !== null ? number_format($p['distancia_km'], 1, ',', '.') . ' km' : 'N/D';
        $distancia_title = $p['distancia_km'] !== null ? 'Distância aproximada' : 'Distância não disponível (verifique coordenadas)';

        // Verifica se a demanda já atingiu o número necessário de confirmados
        $demanda_cheia = ($p['quantidade_confirmada'] >= $p['quantidade_necessaria']);

    ?>
    <div class="col-lg-6 mb-4">
        <div class="card shadow h-100 border-left-<?= $card_border ?>">
             <div class="card-header py-3 d-flex flex-row align-items-center justify-content-between">
                 <h6 class="m-0 font-weight-bold text-primary">
                    <?php if (!$demanda_id_filtro): // Mostra o serviço/data só se não estiver filtrado ?>
                    <a href="ver_propostas.php?demanda_id=<?= $p['demanda_id'] ?>">
                        Demanda #<?= $p['demanda_id'] ?>: <?= htmlspecialchars($p['servico']) ?>
                    </a>
                    <?php else: ?>
                         Proposta #<?= $p['id'] ?>
                         <?php if($p['status'] == 'pendente_aceite_prestador'): ?>
                            (Solicitação Direta)
                         <?php endif; ?>
                    <?php endif; ?>
                 </h6>
                 <span class="badge <?= getStatusBadgeClassProposta($p['status']) ?> fs-6">
                      <?= formatStatusTextProposta($p['status']) ?>
                 </span>
             </div>
            <div class="card-body">
                <div class="row">
                    <div class="col-md-4 text-center mb-3 mb-md-0">
                        <img src="<?= $foto_prestador_url ?>" alt="Foto Prestador" class="img-thumbnail rounded-circle mb-2" style="width:100px; height:100px; object-fit: cover;">
                        <h6><?= htmlspecialchars($p['nome_prestador']) ?></h6>
                        <div class="mb-1"><?= exibirEstrelas($p['media_avaliacoes']) ?> <small>(<?= $p['total_avaliacoes'] ?> aval.)</small></div>
                        <small class="text-muted d-block" style="font-size: 0.8em;"><?= htmlspecialchars($p['prestador_email']) ?></small>
                         <small class="text-muted d-block" style="font-size: 0.8em;"><?= htmlspecialchars($p['prestador_telefone']) ?></small>
                          <!-- Exibir Distância -->
                         <?php if ($demanda_tem_coords): ?>
                            <p class="card-text mb-0 mt-1" title="<?= $distancia_title ?>">
                                <i class="fas fa-route text-danger"></i>
                                <small><?= $distancia_formatada ?></small>
                            </p>
                         <?php endif; ?>
                    </div>
                    <div class="col-md-8">
                        <!-- O valor da proposta agora é o valor individual -->
                        <p><strong>Valor (Individual):</strong> <span class="fw-bold text-success fs-5">R$ <?= number_format($p['valor_total'], 2, ',', '.') ?></span></p> <!-- Label ajustado -->
                         <p class="mb-1"><strong>Mensagem/Detalhes:</strong></p>
                         <div style="max-height: 100px; overflow-y: auto; background-color:#f8f9fa; padding: 10px; border-radius: 5px; font-size: 0.9em; border: 1px solid #eee;">
                             <?= nl2br(htmlspecialchars($p['mensagem'])) ?>
                         </div>
                         <small class="text-muted d-block mt-2">
                            <?php if($p['status'] == 'pendente_aceite_prestador'): ?>
                                Solicitada em:
                            <?php else: ?>
                                Enviada em:
                            <?php endif; ?>
                             <?= date('d/m/Y H:i', strtotime($p['enviado_em'])) ?>
                         </small>
                    </div>
                </div>
            </div>
            <div class="card-footer text-center bg-light">
                 <?php
                 // Lógica de botões considera status da proposta E se a demanda já está cheia
                 ?>
                 <?php if ($p['status'] === 'pendente'): // Proposta normal aguardando empresa ?>
                    <?php if (!$demanda_cheia): // Só permite pré-aceitar se ainda houver vagas ?>
                      <a href="aceitar_proposta.php?id=<?= $p['id'] ?>" class="btn btn-sm btn-warning me-2" title="Enviar para Aprovação do Admin">
                        <i class="fas fa-check"></i> Pré-Aceitar
                      </a>
                    <?php else: ?>
                       <span class="badge bg-secondary" title="A quantidade necessária de prestadores para esta demanda já foi atingida ou pré-aceita.">Vagas Preenchidas</span>
                    <?php endif; ?>
                      <a href="rejeitar_proposta.php?id=<?= $p['id'] ?>" class="btn btn-sm btn-outline-danger" title="Rejeitar Proposta" onclick="return confirm('Tem certeza que deseja rejeitar esta proposta?')">
                        <i class="fas fa-times"></i> Rejeitar
                      </a>
                 <?php elseif ($p['status'] === 'pendente_aceite_prestador'): // Proposta direta aguardando prestador ?>
                     <span class="text-info fst-italic"><i class="fas fa-user-clock"></i> Aguardando aceite do prestador</span>
                      <!-- Opção de cancelar solicitação (botão desabilitado como exemplo) -->
                      <button class="btn btn-sm btn-outline-danger ms-2 disabled" title="Cancelar Solicitação (Não implementado)">
                        <i class="fas fa-times-circle"></i> Cancelar Solicitação
                      </button>
                 <?php elseif ($p['status'] === 'pendente_aprovacao_admin'): ?>
                    <span class="text-primary fst-italic"><i class="fas fa-user-shield"></i> Aguardando Aprovação do Admin</span>
                     <a href="rejeitar_proposta.php?id=<?= $p['id'] ?>" class="btn btn-sm btn-outline-danger ms-2" title="Cancelar Pré-Aceitação (Rejeitar)" onclick="return confirm('Tem certeza que deseja rejeitar esta proposta mesmo aguardando o Admin?')">
                        <i class="fas fa-times"></i> Rejeitar Mesmo Assim
                     </a>
                 <?php elseif ($p['status'] === 'aceita'): ?>
                    <a href="avaliar_prestador.php?id=<?= $p['id'] ?>" class="btn btn-sm btn-primary me-2" title="Avaliar Prestador (após serviço)">
                        <i class="fas fa-star"></i> Avaliar
                    </a>
                    <small class="text-muted d-block mt-1">(Chat desativado)</small>
                 <?php else: // Rejeitada, Rejeitada Admin, Rejeitada Prestador ?>
                    <span class="text-muted"><i class="fas fa-ban"></i> Proposta Finalizada</span>
                 <?php endif; ?>
            </div>
        </div>
    </div>
    <?php endforeach; ?>
</div>
<?php endif; ?>

<?php include 'footer_empresa.php'; // Inclui o rodapé padrão ?>