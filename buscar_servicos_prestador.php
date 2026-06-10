<?php
require_once 'header_prestador.php';

ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

$prestador_id = $_SESSION['prestador_id'];
$mensagem_sucesso = $_SESSION['mensagem_sucesso'] ?? null;
unset($_SESSION['mensagem_sucesso']);

$stmt_prestador = $pdo->prepare("SELECT possui_cnh, latitude, longitude FROM prestadores WHERE id = ?");
$stmt_prestador->execute([$prestador_id]);
$dados_prestador = $stmt_prestador->fetch(PDO::FETCH_ASSOC);
if (!$dados_prestador) {
    echo '<div class="alert alert-danger">Erro ao carregar dados do prestador.</div>';
    include 'footer_prestador.php';
    exit;
}

$prestador_possui_cnh = $dados_prestador['possui_cnh'];
$prestador_lat = $dados_prestador['latitude'];
$prestador_lon = $dados_prestador['longitude'];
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

$stmt_user_servicos = $pdo->prepare(
    "SELECT s.id, s.nome, us.valor_repasse
     FROM user_servicos us
     JOIN servicos s ON us.servico_id = s.id
     WHERE us.prestador_id = ?
     ORDER BY s.nome ASC"
);
$stmt_user_servicos->execute([$prestador_id]);
$servicos_prestador_lista = $stmt_user_servicos->fetchAll(PDO::FETCH_ASSOC);

$servicos_com_repasse_prestador = [];
foreach ($servicos_prestador_lista as $serv) {
    $servicos_com_repasse_prestador[$serv['id']] = $serv['valor_repasse'];
}

$filtro_servico_id = isset($_GET['servico_id']) ? intval($_GET['servico_id']) : 0;
$filtro_empresa = isset($_GET['empresa']) ? trim($_GET['empresa']) : '';
$filtro_texto = isset($_GET['texto']) ? trim($_GET['texto']) : '';
$filtro_distancia = isset($_GET['distancia']) ? floatval($_GET['distancia']) : 0;
$filtro_minhas_atividades = isset($_GET['minhas_atividades_apenas']) ? 1 : 0;
$ordenar_por = isset($_GET['ordenar']) ? $_GET['ordenar'] : 'data';

$query_demandas = "SELECT
                      d.id, d.servico_id, s.nome AS servico, d.data, d.hora_inicio, d.hora_fim,
                      d.local, d.descricao, e.nome_fantasia, d.valor_total AS valor_bruto_demanda,
                      s.precisa_cnh, d.quantidade_necessaria, d.quantidade_confirmada,
                      d.latitude AS demanda_latitude, d.longitude AS demanda_longitude
                    FROM demandas d
                    JOIN servicos s ON s.id = d.servico_id
                    JOIN empresas e ON e.id = d.empresa_id
                    WHERE d.status IN ('aberta', 'parcialmente_agendada')
                    AND CONCAT(d.data, ' ', d.hora_inicio) >= NOW()
                    AND d.quantidade_confirmada < d.quantidade_necessaria
                    AND d.id NOT IN (SELECT demanda_id FROM propostas WHERE prestador_id = ?)";

$params_demandas = [$prestador_id];

if ($filtro_servico_id > 0) {
    $query_demandas .= " AND d.servico_id = ?";
    $params_demandas[] = $filtro_servico_id;
}
if ($filtro_empresa !== '') {
    $query_demandas .= " AND e.nome_fantasia LIKE ?";
    $params_demandas[] = '%' . $filtro_empresa . '%';
}
if ($filtro_texto !== '') {
    $query_demandas .= " AND (
        s.nome LIKE ?
        OR d.local LIKE ?
        OR d.descricao LIKE ?
        OR e.nome_fantasia LIKE ?
    )";
    $buscaTextoLike = '%' . $filtro_texto . '%';
    $params_demandas[] = $buscaTextoLike;
    $params_demandas[] = $buscaTextoLike;
    $params_demandas[] = $buscaTextoLike;
    $params_demandas[] = $buscaTextoLike;
}

if ($filtro_minhas_atividades) {
    $ids_servicos_prestador = array_keys($servicos_com_repasse_prestador);
    if (!empty($ids_servicos_prestador)) {
        $placeholders = implode(',', array_fill(0, count($ids_servicos_prestador), '?'));
        $query_demandas .= " AND d.servico_id IN ($placeholders)";
        $params_demandas = array_merge($params_demandas, $ids_servicos_prestador);
    } else {
        $query_demandas .= " AND 1=0";
    }
}

if (!$prestador_possui_cnh) {
    $query_demandas .= " AND s.precisa_cnh = 0";
}

$stmt_demandas = $pdo->prepare($query_demandas);
$stmt_demandas->execute($params_demandas);
$demandas = $stmt_demandas->fetchAll(PDO::FETCH_ASSOC);

$demandas_processadas = [];
foreach ($demandas as $d) {
    $distancia_km = null;
    if ($prestador_tem_coords && $d['demanda_latitude'] !== null) {
        $distancia_km = haversineGreatCircleDistance(
            $prestador_lat,
            $prestador_lon,
            $d['demanda_latitude'],
            $d['demanda_longitude']
        );
    }

    $d['distancia_km'] = $distancia_km;

    if ($filtro_distancia <= 0 || ($distancia_km !== null && $distancia_km <= $filtro_distancia)) {
        $demandas_processadas[] = $d;
    }
}

if ($ordenar_por === 'distancia' && $prestador_tem_coords) {
    usort($demandas_processadas, function ($a, $b) {
        if ($a['distancia_km'] === null && $b['distancia_km'] === null) return 0;
        if ($a['distancia_km'] === null) return 1;
        if ($b['distancia_km'] === null) return -1;
        return $a['distancia_km'] <=> $b['distancia_km'];
    });
} else {
    usort($demandas_processadas, function ($a, $b) {
        $cmp = strtotime($a['data']) <=> strtotime($b['data']);
        if ($cmp === 0) {
            $cmp = strtotime($a['hora_inicio']) <=> strtotime($b['hora_inicio']);
        }
        return $cmp;
    });
}

function calcularValorTotalRepasseBusca($valor_hora_repasse, $hora_inicio, $hora_fim) {
    if (!$valor_hora_repasse || !$hora_inicio || !$hora_fim) return 0;
    try {
        $inicio = new DateTime($hora_inicio);
        $fim = new DateTime($hora_fim);
        $diff = $fim->diff($inicio);
        $horas = $diff->h + ($diff->days * 24);
        if ($diff->i > 0) {
            $horas += $diff->i / 60.0;
        }
        return floatval($valor_hora_repasse) * $horas;
    } catch (Exception $e) {
        return 0;
    }
}
?>

<h1 class="h3 mb-4 text-gray-800">Buscar Servicos Disponiveis</h1>

<?php if ($mensagem_sucesso): ?>
<div class="alert alert-success alert-dismissible fade show" role="alert">
    <?= htmlspecialchars($mensagem_sucesso) ?>
    <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
</div>
<?php endif; ?>

<div class="card shadow mb-4">
    <div class="card-header py-3">
        <h6 class="m-0 font-weight-bold text-primary">Filtros de Busca</h6>
    </div>
    <div class="card-body">
        <form method="GET" class="row g-3 align-items-end">
            <div class="col-md-3">
                <label for="servico_id" class="form-label">Filtrar por Atividade</label>
                <select name="servico_id" id="servico_id" class="form-select">
                    <option value="0">Todas as Atividades</option>
                    <?php $todos_servicos = $pdo->query("SELECT id, nome FROM servicos ORDER BY nome ASC")->fetchAll(PDO::FETCH_ASSOC); ?>
                    <?php foreach ($todos_servicos as $s): ?>
                        <option value="<?= $s['id'] ?>" <?= ($filtro_servico_id == $s['id']) ? 'selected' : '' ?>>
                            <?= htmlspecialchars($s['nome']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-md-3">
                <label for="empresa" class="form-label">Empresa</label>
                <input type="text" name="empresa" id="empresa" class="form-control" value="<?= htmlspecialchars($filtro_empresa) ?>" placeholder="Nome da empresa">
            </div>
            <div class="col-md-2">
                <label for="texto" class="form-label">Busca Livre</label>
                <input type="text" name="texto" id="texto" class="form-control" value="<?= htmlspecialchars($filtro_texto) ?>" placeholder="Local, servico, descricao...">
            </div>
            <div class="col-md-2">
                <label for="distancia" class="form-label">Raio (KM)</label>
                <select name="distancia" id="distancia" class="form-select" <?= !$prestador_tem_coords ? 'disabled' : '' ?>>
                    <option value="0" <?= $filtro_distancia == 0 ? 'selected' : '' ?>>Qualquer</option>
                    <option value="5" <?= $filtro_distancia == 5 ? 'selected' : '' ?>>Ate 5 km</option>
                    <option value="10" <?= $filtro_distancia == 10 ? 'selected' : '' ?>>Ate 10 km</option>
                    <option value="25" <?= $filtro_distancia == 25 ? 'selected' : '' ?>>Ate 25 km</option>
                    <option value="50" <?= $filtro_distancia == 50 ? 'selected' : '' ?>>Ate 50 km</option>
                    <option value="100" <?= $filtro_distancia == 100 ? 'selected' : '' ?>>Ate 100 km</option>
                </select>
                <?php if (!$prestador_tem_coords): ?>
                    <small class="form-text text-warning">Atualize seu perfil para usar este filtro.</small>
                <?php endif; ?>
            </div>
            <div class="col-md-2">
                <label for="ordenar" class="form-label">Ordenar Por</label>
                <select name="ordenar" id="ordenar" class="form-select">
                    <option value="data" <?= $ordenar_por == 'data' ? 'selected' : '' ?>>Data (Mais proxima)</option>
                    <option value="distancia" <?= $ordenar_por == 'distancia' ? 'selected' : '' ?> <?= !$prestador_tem_coords ? 'disabled' : '' ?>>Proximidade</option>
                </select>
                <?php if (!$prestador_tem_coords && $ordenar_por == 'distancia'): ?>
                    <small class="form-text text-warning">Atualize seu perfil para usar esta ordenacao.</small>
                <?php endif; ?>
            </div>
            <div class="col-md-2">
                <button type="submit" class="btn btn-primary w-100"><i class="fas fa-filter"></i> Filtrar</button>
                <a href="buscar_servicos_prestador.php" class="btn btn-outline-secondary w-100 mt-2">Limpar</a>
            </div>
            <div class="col-md-2 align-self-center">
                <div class="form-check">
                    <input class="form-check-input" type="checkbox" name="minhas_atividades_apenas" value="1" id="minhas_atividades_apenas" <?= $filtro_minhas_atividades ? 'checked' : '' ?>>
                    <label class="form-check-label" for="minhas_atividades_apenas">
                        Apenas minhas atividades
                    </label>
                </div>
            </div>
        </form>
        <?php if (!$prestador_tem_coords): ?>
            <div class="alert alert-warning small mt-3 mb-0">
               <i class="fas fa-exclamation-triangle"></i> Atualize seu <a href="perfil_prestador.php" class="alert-link">perfil</a> com um endereco valido para usar filtros de distancia e proximidade.
            </div>
        <?php endif; ?>
    </div>
</div>

<?php if (count($demandas_processadas) === 0): ?>
    <div class="alert alert-info">
         Nenhuma demanda encontrada com os filtros aplicados.
         <?php if (!$prestador_possui_cnh): ?>
            <br><small>Lembre-se: demandas que exigem CNH nao sao exibidas porque voce nao informou possuir uma em seu <a href="perfil_prestador.php">perfil</a>.</small>
         <?php endif; ?>
         <?php if ($prestador_tem_coords && $filtro_distancia > 0): ?>
            <br><small>Verifique se ha demandas dentro do raio de <?= $filtro_distancia ?> km selecionado.</small>
         <?php endif; ?>
    </div>
<?php else: ?>
    <p class="text-muted mb-4">
        Abaixo estao as demandas publicadas por empresas. Candidate-se aquelas que correspondem as suas <a href="minhas_atividades.php">atividades cadastradas</a>.
    </p>
    <div class="row">
      <?php foreach ($demandas_processadas as $d):
            $pode_se_candidatar = array_key_exists($d['servico_id'], $servicos_com_repasse_prestador);
            $valor_repasse_hora = $servicos_com_repasse_prestador[$d['servico_id']] ?? null;
            $valor_total_estimado = calcularValorTotalRepasseBusca($valor_repasse_hora, $d['hora_inicio'], $d['hora_fim']);
            $distancia_formatada = $d['distancia_km'] !== null ? number_format($d['distancia_km'], 1, ',', '.') . ' km' : 'N/D';
            $distancia_title = $d['distancia_km'] !== null ? 'Distancia aproximada' : 'Distancia nao disponivel';
      ?>
        <div class="col-md-6 col-lg-4 mb-4">
          <div class="card shadow-sm h-100">
            <div class="card-header py-3 d-flex justify-content-between align-items-center">
                 <h6 class="m-0 font-weight-bold text-primary text-truncate" title="<?= htmlspecialchars($d['servico']) ?>">
                     <?= htmlspecialchars($d['servico']) ?>
                 </h6>
                 <div>
                     <?php if ($d['precisa_cnh']): ?>
                         <span class="badge bg-info text-dark ms-1" title="Requer CNH"><i class="fas fa-id-card"></i></span>
                     <?php endif; ?>
                     <span class="badge bg-light text-dark border" title="Vagas Preenchidas / Total Necessario">
                         <i class="fas fa-users"></i> <?= $d['quantidade_confirmada'] ?> / <?= $d['quantidade_necessaria'] ?>
                     </span>
                 </div>
            </div>
            <div class="card-body">
              <p class="card-text">
                <strong><i class="fas fa-building"></i> Empresa:</strong> <?= htmlspecialchars($d['nome_fantasia']) ?><br>
                <strong><i class="fas fa-calendar-alt"></i> Data:</strong> <?= date('d/m/Y', strtotime($d['data'])) ?><br>
                <strong><i class="fas fa-clock"></i> Horario:</strong> <?= substr($d['hora_inicio'], 0, 5) ?> - <?= substr($d['hora_fim'], 0, 5) ?><br>
                <strong><i class="fas fa-map-marker-alt"></i> Local:</strong> <?= htmlspecialchars($d['local']) ?>
                <span class="ms-2" title="<?= $distancia_title ?>"><i class="fas fa-route text-muted"></i> <small><?= $distancia_formatada ?></small></span>
                <br>
                <?php if ($pode_se_candidatar && $valor_total_estimado > 0): ?>
                     <strong class="text-success"><i class="fas fa-hand-holding-usd"></i> Seu Valor: R$ <?= number_format($valor_total_estimado, 2, ',', '.') ?></strong>
                <?php elseif ($pode_se_candidatar): ?>
                    <small class="text-danger ms-2">(Erro ao calcular valor)</small>
                <?php endif; ?>
                <br>
                <strong><i class="fas fa-info-circle"></i> Descricao:</strong><br>
                <small class="d-block border p-2 bg-light rounded" style="max-height: 80px; overflow-y: auto;">
                    <?= nl2br(htmlspecialchars($d['descricao'])) ?>
                </small>
              </p>
            </div>
            <div class="card-footer text-center">
               <?php if ($pode_se_candidatar): ?>
                   <a href="enviar_proposta.php?demanda_id=<?= $d['id'] ?>" class="btn btn-success btn-sm w-100">
                       <i class="fas fa-paper-plane"></i> Enviar Proposta
                   </a>
               <?php else: ?>
                    <a href="minhas_atividades.php" class="btn btn-outline-secondary btn-sm w-100" title="Voce precisa adicionar este servico em Minhas Atividades para poder se candidatar.">
                        <i class="fas fa-plus-circle"></i> Adicionar Atividade para Aplicar
                    </a>
               <?php endif; ?>
            </div>
          </div>
        </div>
      <?php endforeach; ?>
    </div>
<?php endif; ?>

<?php include 'footer_prestador.php'; ?>
