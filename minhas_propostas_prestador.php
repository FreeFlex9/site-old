<?php
require_once 'header_prestador.php';

$prestador_id = $_SESSION['prestador_id'];

$mensagem_sucesso = $_SESSION['msg_sucesso_proposta'] ?? null;
$mensagem_erro = $_SESSION['msg_erro_proposta'] ?? null;
unset($_SESSION['msg_sucesso_proposta'], $_SESSION['msg_erro_proposta']);

$stmt_prestador_coords = $pdo->prepare("SELECT latitude, longitude FROM prestadores WHERE id = ?");
$stmt_prestador_coords->execute([$prestador_id]);
$dados_prestador = $stmt_prestador_coords->fetch(PDO::FETCH_ASSOC);
$prestador_lat = $dados_prestador['latitude'] ?? null;
$prestador_lon = $dados_prestador['longitude'] ?? null;
$prestador_tem_coords = ($prestador_lat !== null && $prestador_lon !== null);

function haversineGreatCircleDistance($latitudeFrom, $longitudeFrom, $latitudeTo, $longitudeTo, $earthRadius = 6371) {
    if ($latitudeFrom === null || $longitudeFrom === null || $latitudeTo === null || $longitudeTo === null) {
        return null;
    }
    $latFrom = deg2rad($latitudeFrom);
    $lonFrom = deg2rad($longitudeFrom);
    $latTo = deg2rad($latitudeTo);
    $lonTo = deg2rad($longitudeTo);
    $latDelta = $latTo - $latFrom;
    $lonDelta = $lonTo - $lonFrom;
    $angle = 2 * asin(sqrt(pow(sin($latDelta / 2), 2) + cos($latFrom) * cos($latTo) * pow(sin($lonDelta / 2), 2)));
    return $angle * $earthRadius;
}

$filtro_status = $_GET['status'] ?? 'todos';
$filtro_empresa_id = isset($_GET['empresa_id']) ? intval($_GET['empresa_id']) : 0;

$stmt_empresas = $pdo->prepare("SELECT DISTINCT e.id, e.nome_fantasia FROM propostas p JOIN demandas d ON p.demanda_id = d.id JOIN empresas e ON d.empresa_id = e.id WHERE p.prestador_id = ? ORDER BY e.nome_fantasia ASC");
$stmt_empresas->execute([$prestador_id]);
$empresas_filtro = $stmt_empresas->fetchAll(PDO::FETCH_ASSOC);

$query = "SELECT
            p.id, p.status, p.valor_total AS valor_proposta_individual, p.enviado_em, p.mensagem,
            d.data, d.hora_inicio, d.hora_fim, d.local, d.id AS demanda_id,
            d.quantidade_necessaria, d.quantidade_confirmada,
            d.latitude AS demanda_latitude, d.longitude AS demanda_longitude, d.status AS demanda_status,
            s.nome AS servico, s.valor_hora AS servico_valor_hora,
            e.id AS empresa_id, e.nome_fantasia,
            us.valor_repasse AS valor_repasse_prestador,
            CASE WHEN p.status = 'pendente_aceite_prestador' THEN 'recebida' ELSE 'enviada' END AS origem_proposta
        FROM propostas p
        JOIN demandas d ON d.id = p.demanda_id
        JOIN servicos s ON s.id = d.servico_id
        JOIN empresas e ON e.id = d.empresa_id
        LEFT JOIN user_servicos us ON us.prestador_id = p.prestador_id AND us.servico_id = d.servico_id
        WHERE p.prestador_id = :prestador_id";

$params = [':prestador_id' => $prestador_id];

if ($filtro_status !== 'todos' && $filtro_status !== '') {
    if ($filtro_status === 'pendentes') {
        $query .= " AND p.status IN ('pendente', 'pendente_aceite_prestador', 'pendente_aprovacao_admin')";
    } else {
        $query .= " AND p.status = :status";
        $params[':status'] = $filtro_status;
    }
}
if ($filtro_empresa_id > 0) {
    $query .= " AND d.empresa_id = :empresa_id";
    $params[':empresa_id'] = $filtro_empresa_id;
}

$query .= " ORDER BY FIELD(p.status, 'pendente_aceite_prestador', 'pendente', 'pendente_aprovacao_admin'), d.data ASC, d.hora_inicio ASC, p.enviado_em DESC";
$stmt = $pdo->prepare($query);
$stmt->execute($params);
$propostas = $stmt->fetchAll(PDO::FETCH_ASSOC);

function getStatusBadgeClassPrestador($status) {
    switch ($status) {
        case 'pendente': return 'bg-warning text-dark';
        case 'pendente_aceite_prestador': return 'bg-info text-dark';
        case 'aceita': return 'bg-success text-white';
        case 'rejeitada': return 'bg-secondary text-white';
        case 'pendente_aprovacao_admin': return 'bg-primary text-white';
        case 'rejeitada_admin': return 'bg-danger text-white';
        case 'rejeitada_prestador': return 'bg-danger text-white';
        default: return 'bg-light text-dark';
    }
}

function formatStatusTextPrestador($status) {
    switch ($status) {
        case 'pendente': return 'Aguardando Empresa';
        case 'pendente_aceite_prestador': return 'Aguardando Seu Aceite';
        case 'aceita': return 'Aceita (Agendado)';
        case 'rejeitada': return 'Rejeitada (Empresa)';
        case 'pendente_aprovacao_admin': return 'Aguardando Aprovacao Admin';
        case 'rejeitada_admin': return 'Rejeitada (Admin)';
        case 'rejeitada_prestador': return 'Rejeitada por Voce';
        default: return ucfirst($status);
    }
}

function calcularValorTotalEstimado($valor_hora_repasse, $hora_inicio, $hora_fim) {
    if (!$valor_hora_repasse || !$hora_inicio || !$hora_fim) return 0;
    try {
        $inicio = new DateTime($hora_inicio);
        $fim = new DateTime($hora_fim);
        $diff = $fim->diff($inicio);
        $horas = $diff->h + ($diff->days * 24);
        return floatval($valor_hora_repasse) * $horas;
    } catch (Exception $e) {
        return 0;
    }
}
?>
<style>
@media (max-width: 768px) {
    #dataTablePropostas thead { display: none; }
    #dataTablePropostas tr { display: block; margin-bottom: 1.25rem; border: 1px solid #e3e6f0; border-radius: 0.35rem; background-color: #fff; box-shadow: 0 .15rem 1.75rem 0 rgba(58,59,69,.15); }
    #dataTablePropostas td { display: flex; justify-content: space-between; align-items: center; text-align: right; padding: 0.75rem; position: relative; border-bottom: 1px solid #f8f9fc; }
    #dataTablePropostas td:last-child { border-bottom: 0; }
    #dataTablePropostas td::before { content: attr(data-label); font-weight: bold; text-align: left; margin-right: 1rem; color: #5a5c69; flex-shrink: 0; width: 40%; }
    #dataTablePropostas td[data-label="Acoes"] { flex-direction: column; align-items: stretch; }
    #dataTablePropostas td[data-label="Acoes"] .btn { margin-bottom: 0.5rem; width: 100%; }
    #dataTablePropostas td[data-label="Acoes"] .btn:last-child { margin-bottom: 0; }
    #dataTablePropostas td[data-label="Acoes"]::before { display: none; }
}
</style>

<h1 class="h3 mb-4 text-gray-800">Minhas Propostas e Solicitacoes</h1>

<?php if ($mensagem_sucesso): ?>
<div class="alert alert-success alert-dismissible fade show" role="alert">
    <?= htmlspecialchars($mensagem_sucesso) ?>
    <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
</div>
<?php endif; ?>
<?php if ($mensagem_erro): ?>
<div class="alert alert-danger alert-dismissible fade show" role="alert">
    <?= htmlspecialchars($mensagem_erro) ?>
    <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
</div>
<?php endif; ?>

<?php if (!$prestador_tem_coords): ?>
<div class="alert alert-warning small mb-4" role="alert">
    <i class="fas fa-exclamation-triangle"></i> Atualize seu <a href="perfil_prestador.php" class="alert-link">perfil</a> com um endereco valido para obter coordenadas e visualizar distancias.
</div>
<?php endif; ?>

<div class="card shadow mb-4">
    <div class="card-body">
        <form method="GET" class="row g-3 align-items-end">
            <div class="col-md-5">
                <label for="status" class="form-label">Filtrar por Status:</label>
                <select name="status" id="status" class="form-select">
                    <option value="todos" <?= $filtro_status == 'todos' ? 'selected' : '' ?>>Todos</option>
                    <option value="pendentes" <?= $filtro_status == 'pendentes' ? 'selected' : '' ?>>Todos Pendentes</option>
                    <option value="pendente_aceite_prestador" <?= $filtro_status == 'pendente_aceite_prestador' ? 'selected' : '' ?>>Aguardando Seu Aceite</option>
                    <option value="aceita" <?= $filtro_status == 'aceita' ? 'selected' : '' ?>>Aceitas (Agendadas)</option>
                    <option value="rejeitada_prestador" <?= $filtro_status == 'rejeitada_prestador' ? 'selected' : '' ?>>Rejeitadas por Voce</option>
                </select>
            </div>
            <div class="col-md-5">
                <label for="empresa_id" class="form-label">Filtrar por Empresa:</label>
                <select name="empresa_id" id="empresa_id" class="form-select">
                    <option value="0">Todas as Empresas</option>
                    <?php foreach ($empresas_filtro as $emp): ?>
                        <option value="<?= $emp['id'] ?>" <?= $filtro_empresa_id == $emp['id'] ? 'selected' : '' ?>><?= htmlspecialchars($emp['nome_fantasia']) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-md-2">
                <button type="submit" class="btn btn-primary w-100">Filtrar</button>
            </div>
        </form>
    </div>
</div>

<?php if (count($propostas) === 0): ?>
    <div class="alert alert-info">Nenhuma proposta encontrada com os filtros aplicados. <a href="buscar_servicos_prestador.php">Buscar servicos</a>.</div>
<?php else: ?>
    <div class="card shadow mb-4">
        <div class="card-header py-3">
            <h6 class="m-0 font-weight-bold text-primary">Historico de Propostas e Solicitacoes</h6>
        </div>
        <div class="card-body">
            <div class="table-responsive">
                <table class="table table-bordered table-hover" id="dataTablePropostas" width="100%" cellspacing="0">
                  <thead class="table-light">
                    <tr>
                      <th>Origem</th>
                      <th>Demanda (Vagas)</th>
                      <th>Empresa</th>
                      <th>Data / Hora</th>
                      <th>Local / Distancia</th>
                      <th>Seu Valor (R$)</th>
                      <th>Status Proposta</th>
                      <th>Data Acao</th>
                      <th>Acoes</th>
                    </tr>
                  </thead>
                  <tbody>
                    <?php foreach ($propostas as $p):
                        $valor_total_estimado = calcularValorTotalEstimado($p['valor_repasse_prestador'], $p['hora_inicio'], $p['hora_fim']);
                        $origem_icone = $p['origem_proposta'] === 'recebida' ? 'fa-arrow-down text-info' : 'fa-arrow-up text-primary';
                        $origem_texto = $p['origem_proposta'] === 'recebida' ? 'Recebida' : 'Enviada';
                        $distancia_km = $prestador_tem_coords
                            ? haversineGreatCircleDistance($prestador_lat, $prestador_lon, $p['demanda_latitude'], $p['demanda_longitude'])
                            : null;
                        $distancia_formatada = $distancia_km !== null ? number_format($distancia_km, 1, ',', '.') . ' km' : 'N/D';
                    ?>
                    <tr>
                      <td data-label="Origem" class="text-center">
                          <i class="fas <?= $origem_icone ?>" title="<?= $origem_texto ?>"></i>
                          <small class="d-block"><?= $origem_texto ?></small>
                      </td>
                      <td data-label="Demanda (Vagas)">
                         #<?= $p['demanda_id'] ?><br>
                         <span class="badge bg-secondary"><?= $p['quantidade_confirmada'] ?> / <?= $p['quantidade_necessaria'] ?></span>
                      </td>
                      <td data-label="Empresa"><?= htmlspecialchars($p['nome_fantasia']) ?></td>
                      <td data-label="Data / Hora"><?= date('d/m/Y', strtotime($p['data'])) ?><br><small><?= substr($p['hora_inicio'], 0, 5) ?>-<?= substr($p['hora_fim'], 0, 5) ?></small></td>
                      <td data-label="Local / Distancia">
                          <?= htmlspecialchars($p['local']) ?><br>
                          <small class="text-muted"><i class="fas fa-route"></i> <?= $distancia_formatada ?></small>
                      </td>
                      <td data-label="Seu Valor (R$)" class="text-success fw-bold">
                           <?= number_format($valor_total_estimado, 2, ',', '.') ?>
                      </td>
                      <td data-label="Status Proposta">
                          <span class="badge <?= getStatusBadgeClassPrestador($p['status']) ?> fs-6">
                              <?= formatStatusTextPrestador($p['status']) ?>
                          </span>
                      </td>
                      <td data-label="Data Acao"><?= date('d/m/Y H:i', strtotime($p['enviado_em'])) ?></td>
                      <td data-label="Acoes" class="text-center">
                        <?php if ($p['status'] === 'pendente_aceite_prestador'): ?>
                            <form action="responder_proposta_direta.php" method="POST" class="d-inline-block me-1">
                                <input type="hidden" name="proposta_id" value="<?= $p['id'] ?>">
                                <button type="submit" name="acao" value="aceitar" class="btn btn-sm btn-success">
                                    <i class="fas fa-check"></i> Aceitar
                                </button>
                            </form>
                            <form action="responder_proposta_direta.php" method="POST" class="d-inline-block">
                                <input type="hidden" name="proposta_id" value="<?= $p['id'] ?>">
                                <button type="submit" name="acao" value="rejeitar" class="btn btn-sm btn-danger" onclick="return confirm('Tem certeza que deseja rejeitar esta solicitacao?')">
                                    <i class="fas fa-times"></i> Rejeitar
                                </button>
                            </form>
                        <?php elseif ($p['status'] === 'aceita'): ?>
                            <span class="badge bg-success text-white"><i class="fas fa-check-circle"></i> Agendado</span>
                        <?php elseif ($p['status'] === 'pendente'): ?>
                            <span class="text-muted fst-italic">Aguardando...</span>
                        <?php elseif ($p['status'] === 'pendente_aprovacao_admin'): ?>
                            <span class="text-muted fst-italic">Aguard. Admin</span>
                        <?php else: ?>
                            <span class="text-muted"><i class="fas fa-ban"></i> Finalizada</span>
                        <?php endif; ?>

                        <?php if (!in_array($p['demanda_status'], ['aberta', 'pendente_aceite_prestador', 'pendente_aprovacao_admin', 'parcialmente_agendada', 'agendada'], true) && !in_array($p['status'], ['aceita', 'pendente_aprovacao_admin', 'pendente_aceite_prestador'], true)): ?>
                        <form action="excluir_proposta_prestador.php" method="POST" class="mt-1" onsubmit="return confirm('Tem certeza que deseja excluir esta proposta?');">
                            <input type="hidden" name="proposta_id" value="<?= $p['id'] ?>">
                            <button type="submit" class="btn btn-sm btn-outline-danger">
                                <i class="fas fa-trash-alt"></i> Excluir
                            </button>
                        </form>
                        <?php endif; ?>
                      </td>
                    </tr>
                    <?php endforeach; ?>
                  </tbody>
                </table>
            </div>
        </div>
    </div>
<?php endif; ?>

<?php include 'footer_prestador.php'; ?>
