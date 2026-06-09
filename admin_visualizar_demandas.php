<?php
require_once 'header_admin.php';

// --- Filtros ---
$filtro_status = $_GET['status'] ?? 'todos';
$filtro_empresa_id = isset($_GET['empresa_id']) ? intval($_GET['empresa_id']) : 0;
$filtro_servico_id = isset($_GET['servico_id']) ? intval($_GET['servico_id']) : 0;

// --- Dados para preencher os filtros ---
$empresas_filtro = $pdo->query("SELECT id, nome_fantasia FROM empresas ORDER BY nome_fantasia ASC")->fetchAll(PDO::FETCH_ASSOC);
$servicos_filtro = $pdo->query("SELECT id, nome FROM servicos ORDER BY nome ASC")->fetchAll(PDO::FETCH_ASSOC);
$status_disponiveis = $pdo->query("SELECT DISTINCT status FROM demandas ORDER BY status")->fetchAll(PDO::FETCH_COLUMN);


// --- Query Base ---
$query = "SELECT
            d.id, s.nome AS servico_nome, e.nome_fantasia, d.data, d.hora_inicio, d.status,
            d.quantidade_necessaria, d.quantidade_confirmada, d.valor_total, d.criado_em,
            (SELECT COUNT(*) FROM propostas p WHERE p.demanda_id = d.id) as total_propostas
          FROM demandas d
          JOIN servicos s ON s.id = d.servico_id
          JOIN empresas e ON e.id = d.empresa_id
          WHERE 1=1"; 
$params = [];

// --- Aplica Filtros ---
if ($filtro_status !== 'todos' && !empty($filtro_status)) {
    $query .= " AND d.status = :status";
    $params[':status'] = $filtro_status;
}
if ($filtro_empresa_id > 0) {
    $query .= " AND d.empresa_id = :empresa_id";
    $params[':empresa_id'] = $filtro_empresa_id;
}
if ($filtro_servico_id > 0) {
    $query .= " AND d.servico_id = :servico_id";
    $params[':servico_id'] = $filtro_servico_id;
}
$query .= " ORDER BY d.criado_em DESC";

$stmt = $pdo->prepare($query);
$stmt->execute($params);
$demandas = $stmt->fetchAll(PDO::FETCH_ASSOC);

// --- Funções de formatação de status (copiadas de `minhas_demandas_empresa.php` para consistência) ---
function getStatusBadgeClass($status) {
    switch ($status) {
        case 'pendente_aprovacao_admin': return 'bg-info text-dark';
        case 'pendente_aceite_prestador': return 'bg-warning text-dark';
        case 'aberta': return 'bg-primary';
        case 'parcialmente_agendada': return 'bg-info';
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
        case 'pendente_aceite_prestador': return 'Aguardando Prestador(es)';
        case 'aberta': return 'Aberta (Propostas)';
        case 'parcialmente_agendada': return 'Parcialmente Agendada';
        case 'agendada': return 'Agendada (Completa)';
        case 'concluida': return 'Concluída';
        case 'cancelada': return 'Cancelada';
        case 'rejeitada_admin': return 'Rejeitada (Admin)';
        case 'rejeitada_prestador': return 'Rejeitada (Prestador)';
        default: return ucfirst($status);
    }
}
?>
<h3 class="mb-4">Visualizar Todas as Demandas</h3>

<div class="card shadow mb-4">
    <div class="card-header py-3">
        <h6 class="m-0 font-weight-bold text-primary">Filtros de Demandas</h6>
    </div>
    <div class="card-body">
        <form method="GET" class="row g-3 align-items-end">
            <div class="col-md-3">
                <label for="status" class="form-label">Status:</label>
                <select name="status" id="status" class="form-select">
                    <option value="todos" <?= $filtro_status == 'todos' ? 'selected' : '' ?>>Todos</option>
                    <?php foreach ($status_disponiveis as $status_item): ?>
                        <option value="<?= htmlspecialchars($status_item) ?>" <?= $filtro_status == $status_item ? 'selected' : '' ?>><?= htmlspecialchars(formatStatusText($status_item)) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-md-3">
                <label for="empresa_id" class="form-label">Empresa:</label>
                <select name="empresa_id" id="empresa_id" class="form-select">
                    <option value="0">Todas</option>
                    <?php foreach ($empresas_filtro as $emp): ?>
                        <option value="<?= $emp['id'] ?>" <?= $filtro_empresa_id == $emp['id'] ? 'selected' : '' ?>><?= htmlspecialchars($emp['nome_fantasia']) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-md-3">
                <label for="servico_id" class="form-label">Serviço:</label>
                <select name="servico_id" id="servico_id" class="form-select">
                    <option value="0">Todos</option>
                    <?php foreach ($servicos_filtro as $serv): ?>
                        <option value="<?= $serv['id'] ?>" <?= $filtro_servico_id == $serv['id'] ? 'selected' : '' ?>><?= htmlspecialchars($serv['nome']) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-md-3">
                <button type="submit" class="btn btn-primary w-100">Filtrar</button>
                <a href="admin_visualizar_demandas.php" class="btn btn-outline-secondary w-100 mt-2">Limpar</a>
            </div>
        </form>
    </div>
</div>

<div class="card shadow mb-4">
    <div class="card-header py-3">
        <h6 class="m-0 font-weight-bold text-primary">Lista de Demandas (<?= count($demandas) ?> encontradas)</h6>
    </div>
    <div class="card-body">
        <?php if (empty($demandas)): ?>
            <div class="alert alert-info">Nenhuma demanda encontrada com os filtros aplicados.</div>
        <?php else: ?>
            <div class="table-responsive">
                <table class="table table-bordered" id="dataTableDemandas" width="100%" cellspacing="0">
                    <thead>
                        <tr>
                            <th>ID</th>
                            <th>Empresa</th>
                            <th>Serviço</th>
                            <th>Data</th>
                            <th>Prestadores</th>
                            <th>Propostas</th>
                            <th>Status</th>
                            <th>Criada em</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($demandas as $d): ?>
                            <tr>
                                <td><?= $d['id'] ?></td>
                                <td><?= htmlspecialchars($d['nome_fantasia']) ?></td>
                                <td><?= htmlspecialchars($d['servico_nome']) ?></td>
                                <td><?= date("d/m/Y", strtotime($d['data'])) ?></td>
                                <td class="text-center">
                                    <span class="badge bg-secondary">
                                        <?= $d['quantidade_confirmada'] ?> / <?= $d['quantidade_necessaria'] ?>
                                    </span>
                                </td>
                                <td class="text-center"><?= $d['total_propostas'] ?></td>
                                <td>
                                    <span class="badge <?= getStatusBadgeClass($d['status']) ?>">
                                        <?= formatStatusText($d['status']) ?>
                                    </span>
                                </td>
                                <td><?= date('d/m/Y H:i', strtotime($d['criado_em'])) ?></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </div>
</div>

<?php require_once 'footer_admin.php'; ?>