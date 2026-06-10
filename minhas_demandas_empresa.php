<?php
require_once 'header_empresa.php';

$empresa_id = $_SESSION['empresa_id'];

$filtro_status = $_GET['status'] ?? 'todos';
$filtro_servico_id = isset($_GET['servico_id']) ? intval($_GET['servico_id']) : 0;
$ordenar_por = $_GET['ordenar_por'] ?? 'recentes';

$servicos_filtro = $pdo->query("SELECT id, nome FROM servicos ORDER BY nome ASC")->fetchAll(PDO::FETCH_ASSOC);
$status_disponiveis = $pdo->query("SELECT DISTINCT status FROM demandas WHERE empresa_id = $empresa_id ORDER BY status")->fetchAll(PDO::FETCH_COLUMN);

$query = "SELECT
            d.id, s.nome AS servico, d.data, d.hora_inicio, d.hora_fim, d.local, d.valor_total, d.status, d.criado_em,
            d.quantidade_necessaria, d.quantidade_confirmada,
            (SELECT COUNT(*) FROM propostas p WHERE p.demanda_id = d.id) AS total_propostas,
            (SELECT COUNT(*) FROM propostas p WHERE p.demanda_id = d.id AND p.status = 'pendente') AS propostas_pendentes,
            (SELECT COUNT(*) FROM propostas p WHERE p.demanda_id = d.id AND p.status = 'pendente_aprovacao_admin') AS propostas_aguardando_admin,
            (SELECT COUNT(*) FROM propostas p WHERE p.demanda_id = d.id AND p.status = 'pendente_aceite_prestador') AS propostas_aguardando_prestador,
            (SELECT COUNT(*) FROM propostas p WHERE p.demanda_id = d.id AND p.status = 'aceita') AS propostas_aceitas
        FROM demandas d
        JOIN servicos s ON s.id = d.servico_id
        WHERE d.empresa_id = :empresa_id";

$params = [':empresa_id' => $empresa_id];

if ($filtro_status !== 'todos' && $filtro_status !== '') {
    $query .= " AND d.status = :status";
    $params[':status'] = $filtro_status;
}
if ($filtro_servico_id > 0) {
    $query .= " AND d.servico_id = :servico_id";
    $params[':servico_id'] = $filtro_servico_id;
}

$order_clause = " ORDER BY d.criado_em DESC";
if ($ordenar_por === 'antigas') {
    $order_clause = " ORDER BY d.data ASC, d.criado_em ASC";
} elseif ($ordenar_por === 'status') {
    $order_clause = " ORDER BY FIELD(d.status, 'pendente_aceite_prestador', 'aberta', 'pendente_aprovacao_admin', 'parcialmente_agendada', 'agendada', 'concluida', 'cancelada'), d.data DESC";
}
$query .= $order_clause;

$stmt = $pdo->prepare($query);
$stmt->execute($params);
$demandas = $stmt->fetchAll(PDO::FETCH_ASSOC);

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
        case 'concluida': return 'Concluida';
        case 'cancelada': return 'Cancelada';
        case 'rejeitada_admin': return 'Rejeitada (Admin)';
        case 'rejeitada_prestador': return 'Rejeitada (Prestador)';
        default: return ucfirst($status);
    }
}
?>

<h1 class="h3 mb-4 text-gray-800">Minhas Demandas</h1>

<?php if (!empty($_SESSION['msg_contratacao'])): ?>
    <div class="alert alert-<?= $_SESSION['msg_contratacao_tipo'] ?? 'info' ?> alert-dismissible fade show" role="alert">
        <?= htmlspecialchars($_SESSION['msg_contratacao']) ?>
        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
    </div>
<?php
    unset($_SESSION['msg_contratacao'], $_SESSION['msg_contratacao_tipo']);
endif; ?>

<?php if (!empty($_SESSION['mensagem_sucesso'])): ?>
    <div class="alert alert-success alert-dismissible fade show" role="alert">
        <?= htmlspecialchars($_SESSION['mensagem_sucesso']) ?>
        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
    </div>
    <?php unset($_SESSION['mensagem_sucesso']); ?>
<?php endif; ?>

<div class="card shadow mb-4">
    <div class="card-body">
        <form method="GET" class="row g-3 align-items-end">
            <div class="col-md-3">
                <label for="status" class="form-label">Filtrar por Status:</label>
                <select name="status" id="status" class="form-select">
                    <option value="todos" <?= $filtro_status == 'todos' ? 'selected' : '' ?>>Todos</option>
                    <?php foreach ($status_disponiveis as $status_item): ?>
                        <option value="<?= htmlspecialchars($status_item) ?>" <?= $filtro_status == $status_item ? 'selected' : '' ?>><?= htmlspecialchars(formatStatusText($status_item)) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-md-4">
                <label for="servico_id" class="form-label">Filtrar por Servico:</label>
                <select name="servico_id" id="servico_id" class="form-select">
                    <option value="0">Todos os Servicos</option>
                    <?php foreach ($servicos_filtro as $serv): ?>
                        <option value="<?= $serv['id'] ?>" <?= $filtro_servico_id == $serv['id'] ? 'selected' : '' ?>><?= htmlspecialchars($serv['nome']) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-md-3">
                <label for="ordenar_por" class="form-label">Ordenar Por:</label>
                <select name="ordenar_por" id="ordenar_por" class="form-select">
                     <option value="recentes" <?= $ordenar_por == 'recentes' ? 'selected' : '' ?>>Mais Recentes</option>
                     <option value="antigas" <?= $ordenar_por == 'antigas' ? 'selected' : '' ?>>Data do Servico (Proximas)</option>
                     <option value="status" <?= $ordenar_por == 'status' ? 'selected' : '' ?>>Status (Prioridade)</option>
                </select>
            </div>
            <div class="col-md-2">
                <button type="submit" class="btn btn-primary w-100">Filtrar</button>
            </div>
        </form>
    </div>
</div>

<?php if (count($demandas) === 0): ?>
  <div class="alert alert-info">Nenhuma demanda encontrada com os filtros aplicados. <a href="criar_demanda.php">Criar nova demanda</a>.</div>
<?php else: ?>
  <div class="card shadow mb-4">
    <div class="card-header py-3">
      <h6 class="m-0 font-weight-bold text-primary">Historico de Demandas e Solicitacoes</h6>
    </div>
    <div class="card-body">
      <div class="table-responsive">
        <table class="table table-bordered table-hover" id="dataTableDemandas" width="100%" cellspacing="0">
          <thead class="table-light">
            <tr>
              <th>ID / Servico</th>
              <th>Data / Horario</th>
              <th>Prestadores (Conf./Nec.)</th>
              <th>Valor (R$)</th>
              <th>Status Demanda</th>
              <th>Status Propostas</th>
              <th>Acoes</th>
            </tr>
          </thead>
          <tbody>
            <?php foreach ($demandas as $d): ?>
            <tr>
              <td>
                  <?= $d['id'] ?><br>
                  <small><?= htmlspecialchars($d['servico']) ?></small>
              </td>
              <td><?= date('d/m/Y', strtotime($d['data'])) ?><br><small><?= substr($d['hora_inicio'], 0, 5) ?> - <?= substr($d['hora_fim'], 0, 5) ?></small></td>
              <td class="text-center">
                  <span class="badge bg-<?= ($d['quantidade_confirmada'] >= $d['quantidade_necessaria']) ? 'success' : 'warning' ?> fs-6">
                     <?= $d['quantidade_confirmada'] ?> / <?= $d['quantidade_necessaria'] ?>
                  </span>
              </td>
              <td><?= number_format($d['valor_total'], 2, ',', '.') ?></td>
              <td>
                  <span class="badge <?= getStatusBadgeClass($d['status']) ?> fs-6">
                      <?= formatStatusText($d['status']) ?>
                  </span>
              </td>
              <td>
                  <span class="badge bg-secondary"><?= $d['total_propostas'] ?> Total</span><br>
                  <?php if ($d['propostas_pendentes'] > 0): ?>
                      <span class="badge bg-warning text-dark mt-1"><?= $d['propostas_pendentes'] ?> Sua Acao</span>
                  <?php endif; ?>
                  <?php if ($d['propostas_aguardando_prestador'] > 0): ?>
                      <span class="badge bg-info text-dark mt-1"><?= $d['propostas_aguardando_prestador'] ?> Aguard. Prestador</span>
                  <?php endif; ?>
                  <?php if ($d['propostas_aguardando_admin'] > 0): ?>
                      <span class="badge bg-primary mt-1"><?= $d['propostas_aguardando_admin'] ?> Aguard. Admin</span>
                  <?php endif; ?>
                  <?php if ($d['propostas_aceitas'] > 0 && $d['propostas_aceitas'] < $d['quantidade_necessaria']): ?>
                      <span class="badge bg-success mt-1"><?= $d['propostas_aceitas'] ?> Aceitas</span>
                  <?php endif; ?>
              </td>
              <td>
                 <?php if (!in_array($d['status'], ['cancelada', 'concluida', 'rejeitada_prestador', 'rejeitada_admin'])): ?>
                     <a href="ver_propostas.php?demanda_id=<?= $d['id'] ?>" class="btn btn-sm btn-primary mb-1" title="Ver Detalhes e Propostas">
                         <i class="fas fa-eye"></i> Ver Propostas
                     </a>
                 <?php else: ?>
                     <span class="badge bg-secondary"><i class="fas fa-ban"></i> Finalizada</span>
                 <?php endif; ?>

                 <?php if (in_array($d['status'], ['aberta', 'pendente_aceite_prestador', 'parcialmente_agendada', 'pendente_aprovacao_admin'])): ?>
                    <a href="cancelar_demanda.php?id=<?= $d['id'] ?>" class="btn btn-sm btn-outline-danger mt-1" title="Cancelar Demanda" onclick="return confirm('Tem certeza que deseja cancelar esta demanda?');">
                        <i class="fas fa-times-circle"></i> Cancelar
                    </a>
                 <?php elseif ($d['status'] == 'agendada'): ?>
                     <span class="badge bg-success mt-1 d-block"><i class="fas fa-check-double"></i> Agendada Completa</span>
                 <?php endif; ?>

                 <?php if ($d['status'] !== 'concluida'): ?>
                 <form action="excluir_demanda_empresa.php" method="POST" class="mt-1" onsubmit="return confirm('Tem certeza que deseja excluir esta demanda? Se houver vinculo ativo ela sera cancelada em vez de excluida.');">
                    <input type="hidden" name="demanda_id" value="<?= $d['id'] ?>">
                    <button type="submit" class="btn btn-sm btn-danger">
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

<?php include 'footer_empresa.php'; ?>
