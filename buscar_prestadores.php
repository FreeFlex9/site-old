<?php
require_once 'header_empresa.php'; // Inclui o cabeçalho padrão
// Conexão e session já no header

$empresa_id = $_SESSION['empresa_id'];

// --- Busca dados da EMPRESA (incluindo coordenadas) ---
$stmt_empresa = $pdo->prepare("SELECT cep, endereco, numero, complemento, bairro, cidade, estado, latitude, longitude FROM empresas WHERE id = ?");
$stmt_empresa->execute([$empresa_id]);
$dados_empresa = $stmt_empresa->fetch(PDO::FETCH_ASSOC);
$endereco_empresa_completo = ($dados_empresa && !empty($dados_empresa['cep']) && !empty($dados_empresa['endereco']) && !empty($dados_empresa['numero']) && !empty($dados_empresa['bairro']) && !empty($dados_empresa['cidade']) && !empty($dados_empresa['estado']));
// Coordenadas da empresa
$empresa_lat = $dados_empresa['latitude'] ?? null;
$empresa_lon = $dados_empresa['longitude'] ?? null;
$empresa_tem_coords = ($empresa_lat !== null && $empresa_lon !== null);
// --- Fim Busca Dados Empresa ---

// Carrega lista de serviços para filtro e modal
$servicos = $pdo->query("SELECT id, nome, valor_hora FROM servicos ORDER BY nome ASC")->fetchAll(PDO::FETCH_ASSOC);

// Carrega demandas ABERTAS ou PARCIALMENTE AGENDADAS da empresa para vincular
$stmt_demandas_vincular = $pdo->prepare("SELECT d.id, s.nome as servico_nome, d.data, d.quantidade_necessaria, d.quantidade_confirmada
                                        FROM demandas d
                                        JOIN servicos s ON d.servico_id = s.id
                                        WHERE d.empresa_id = ?
                                          AND d.status IN ('aberta', 'parcialmente_agendada')
                                          AND d.quantidade_confirmada < d.quantidade_necessaria
                                        ORDER BY d.data DESC, d.id DESC");
$stmt_demandas_vincular->execute([$empresa_id]);
$demandas_para_vincular = $stmt_demandas_vincular->fetchAll(PDO::FETCH_ASSOC);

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


// Busca prestadores
$filtro_servico = isset($_GET['servico_id']) ? intval($_GET['servico_id']) : 0;
$filtro_nome = isset($_GET['nome']) ? trim($_GET['nome']) : '';
$filtro_distancia = isset($_GET['distancia']) ? floatval($_GET['distancia']) : 0; // Filtro de distância reativado
$ordenar_por = isset($_GET['ordenar']) ? $_GET['ordenar'] : 'nome'; // Opção de ordenação (incluindo distancia)


// --- Query Base (inclui coordenadas do prestador) ---
$query = "SELECT
            pr.id, pr.nome, pr.email, pr.telefone, pr.foto_perfil, pr.possui_cnh,
            pr.latitude, pr.longitude, /* Coords do Prestador */
            AVG(av.nota) as media_avaliacoes,
            COUNT(DISTINCT av.id) as total_avaliacoes,
            GROUP_CONCAT(DISTINCT s.nome SEPARATOR ', ') as servicos_prestados";

$query .= " FROM prestadores pr
            LEFT JOIN user_servicos us ON us.prestador_id = pr.id
            LEFT JOIN servicos s ON us.servico_id = s.id
            LEFT JOIN avaliacoes av ON av.prestador_id = pr.id
            WHERE pr.ativo = 1 AND pr.status_aprovacao = 'aprovado'"; // Somente prestadores ativos E APROVADOS

$params = [];
if ($filtro_servico > 0) {
    // Garante que o prestador OFERECE o serviço filtrado
    $query .= " AND pr.id IN (SELECT prestador_id FROM user_servicos WHERE servico_id = :servico_id)";
    $params[':servico_id'] = $filtro_servico;
}
if (!empty($filtro_nome)) {
    $query .= " AND pr.nome LIKE :nome";
    $params[':nome'] = '%' . $filtro_nome . '%';
}

$query .= " GROUP BY pr.id";

// --- Executa Query Inicial ---
$stmt = $pdo->prepare($query);
$stmt->execute($params);
$prestadores = $stmt->fetchAll(PDO::FETCH_ASSOC);
// --- Fim Executa Query Inicial ---


// --- Pós-processamento para Calcular e Filtrar/Ordenar por Distância ---
$prestadores_processados = [];
if ($empresa_tem_coords) { // Só processa distância se a empresa tiver coords
    foreach ($prestadores as $p) {
        $distancia_km = haversineGreatCircleDistance(
            $empresa_lat, $empresa_lon,
            $p['latitude'], $p['longitude']
        );
        $p['distancia_km'] = $distancia_km; // Adiciona distância ao array

        // Aplica filtro de distância, se definido
        if ($filtro_distancia <= 0 || ($distancia_km !== null && $distancia_km <= $filtro_distancia)) {
            $prestadores_processados[] = $p;
        }
    }

    // Ordenação (agora pode incluir distância)
    if ($ordenar_por === 'distancia') {
        usort($prestadores_processados, function($a, $b) {
            // Trata casos onde a distância pode ser nula (falta de coords do prestador)
            if ($a['distancia_km'] === null && $b['distancia_km'] === null) return 0; // Ambos nulos, mantém ordem
            if ($a['distancia_km'] === null) return 1; // Nulos vão para o final
            if ($b['distancia_km'] === null) return -1; // Nulos vão para o final
            return $a['distancia_km'] <=> $b['distancia_km']; // Ordena por distância
        });
    } elseif ($ordenar_por === 'avaliacao') {
        usort($prestadores_processados, function($a, $b) {
            // Ordena por média DESC, depois total DESC, depois nome ASC
            $cmp = ($b['media_avaliacoes'] ?? 0) <=> ($a['media_avaliacoes'] ?? 0);
            if ($cmp === 0) $cmp = ($b['total_avaliacoes'] ?? 0) <=> ($a['total_avaliacoes'] ?? 0);
            if ($cmp === 0) $cmp = $a['nome'] <=> $b['nome'];
            return $cmp;
        });
    } else { // Padrão: ordenar por nome
        usort($prestadores_processados, function($a, $b) {
            return $a['nome'] <=> $b['nome'];
        });
    }

} else {
     // Se a empresa não tem coords, não calcula distância e usa a lista original
    $prestadores_processados = $prestadores;
     // Ordenação sem distância
     if ($ordenar_por === 'avaliacao') {
         usort($prestadores_processados, function($a, $b) {
             $cmp = ($b['media_avaliacoes'] ?? 0) <=> ($a['media_avaliacoes'] ?? 0);
             if ($cmp === 0) $cmp = ($b['total_avaliacoes'] ?? 0) <=> ($a['total_avaliacoes'] ?? 0);
             if ($cmp === 0) $cmp = $a['nome'] <=> $b['nome'];
             return $cmp;
         });
     } else { // Padrão: nome
         usort($prestadores_processados, function($a, $b) {
            return $a['nome'] <=> $b['nome'];
         });
     }
}
// --- Fim Pós-processamento ---


function exibirEstrelasBusca($nota) {
    $nota_int = round($nota ?? 0);
    $html = '';
    for ($i = 1; $i <= 5; $i++) {
        $html .= '<i class="fas fa-star ' . ($i <= $nota_int ? 'text-warning' : 'text-muted') . '"></i>';
    }
    return $html;
}
?>

<!-- Page Heading -->
<h1 class="h3 mb-4 text-gray-800">Buscar Prestadores</h1>

<div class="card shadow mb-4">
    <div class="card-header py-3">
        <h6 class="m-0 font-weight-bold text-primary">Filtros e Contratação Direta</h6>
    </div>
    <div class="card-body">
        <form method="GET" class="row g-3 align-items-end" id="formBuscaPrestadores">
            <div class="col-md-3">
                <label for="nome" class="form-label">Nome do Prestador</label>
                <input type="text" name="nome" id="nome" class="form-control" value="<?= htmlspecialchars($filtro_nome) ?>" placeholder="Digite o nome...">
            </div>
            <div class="col-md-3">
                <label for="servico_id" class="form-label">Serviço Necessário</label>
                <select name="servico_id" id="servico_id" class="form-select">
                    <option value="0">Qualquer Serviço</option>
                    <?php foreach ($servicos as $s): ?>
                        <option value="<?= $s['id'] ?>" <?= $filtro_servico == $s['id'] ? 'selected' : '' ?>>
                            <?= htmlspecialchars($s['nome']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
             <!-- Filtro de Raio (KM) Reativado -->
             <div class="col-md-2">
                <label for="distancia" class="form-label">Raio (KM)</label>
                <select name="distancia" id="distancia" class="form-select" <?= !$empresa_tem_coords ? 'disabled' : '' ?>>
                    <option value="0" <?= $filtro_distancia == 0 ? 'selected' : '' ?>>Qualquer</option>
                    <option value="5" <?= $filtro_distancia == 5 ? 'selected' : '' ?>>Até 5 km</option>
                    <option value="10" <?= $filtro_distancia == 10 ? 'selected' : '' ?>>Até 10 km</option>
                    <option value="25" <?= $filtro_distancia == 25 ? 'selected' : '' ?>>Até 25 km</option>
                    <option value="50" <?= $filtro_distancia == 50 ? 'selected' : '' ?>>Até 50 km</option>
                </select>
                 <?php if (!$empresa_tem_coords): // Mensagem abaixo do select se desabilitado ?>
                    <small class="form-text text-warning">Atualize seu perfil para usar este filtro.</small>
                <?php endif; ?>
            </div>
             <div class="col-md-2">
                <label for="ordenar" class="form-label">Ordenar Por</label>
                <select name="ordenar" id="ordenar" class="form-select">
                     <option value="nome" <?= $ordenar_por == 'nome' ? 'selected' : '' ?>>Nome</option>
                     <!-- Ordenar por distancia Reativado -->
                     <option value="distancia" <?= $ordenar_por == 'distancia' ? 'selected' : '' ?> <?= !$empresa_tem_coords ? 'disabled' : '' ?>>Proximidade</option>
                     <option value="avaliacao" <?= $ordenar_por == 'avaliacao' ? 'selected' : '' ?>>Melhor Avaliação</option>
                </select>
                 <?php if (!$empresa_tem_coords && $ordenar_por == 'distancia'): // Mensagem abaixo do select se desabilitado e selecionado ?>
                    <small class="form-text text-warning">Atualize seu perfil para usar esta ordenação.</small>
                <?php endif; ?>
            </div>
            <div class="col-md-2">
                <button type="submit" class="btn btn-primary w-100"><i class="fas fa-search"></i> Buscar</button>
                 <a href="buscar_prestadores.php" class="btn btn-outline-secondary w-100 mt-2">Limpar</a>
            </div>
        </form>
         <!-- Aviso geral sobre filtro de distancia -->
         <?php if (!$empresa_tem_coords): ?>
            <div class="alert alert-warning small mt-3 mb-0">
               <i class="fas fa-exclamation-triangle"></i> Atualize o <a href="perfil_empresa.php" class="alert-link">perfil da sua empresa</a> com um endereço válido para que as coordenadas sejam obtidas e você possa usar os filtros de distância e proximidade.
            </div>
        <?php endif; ?>
    </div>
</div>


<?php if (count($prestadores_processados) === 0 && (isset($_GET['servico_id']) || isset($_GET['nome']) || isset($_GET['distancia'])) ): ?>
    <div class="alert alert-info">
        Nenhum prestador encontrado com os filtros aplicados.
    </div>
<?php elseif (count($prestadores_processados) > 0): ?>

    <!-- Formulário para Contratação Direta Múltipla -->
    <form action="contratar_direto.php" method="POST" id="formContratacaoMultipla">
        <input type="hidden" name="empresa_id" value="<?= $empresa_id ?>">
         <!-- Inputs hidden para a ação (criar vs vincular) e ID da demanda existente -->
        <input type="hidden" name="acao_contratacao" id="acao_contratacao" value="criar_nova"> <!-- Valor padrão -->
        <input type="hidden" name="demanda_existente_id" id="demanda_existente_id">

        <div class="card shadow mb-4">
            <div class="card-header py-3 d-flex justify-content-between align-items-center">
                 <h6 class="m-0 font-weight-bold text-success">Selecione Prestadores para Contratação Direta</h6>
                 <button type="button" class="btn btn-sm btn-success" data-bs-toggle="modal" data-bs-target="#contratarDiretoMultiploModal" onclick="return validarSelecaoMultipla();"> <!-- Return para impedir modal se inválido -->
                     <i class="fas fa-calendar-plus"></i> Contratar Selecionados
                 </button>
            </div>
            <div class="card-body">
                 <div class="alert alert-secondary small">
                     <i class="fas fa-info-circle"></i> Marque os prestadores desejados e clique em "Contratar Selecionados". Você poderá criar uma nova demanda ou vincular a uma existente. A solicitação será enviada individualmente para cada prestador e aguardará o aceite e aprovação do administrador.
                 </div>

                <div class="row">
                    <?php foreach ($prestadores_processados as $p):
                         // Formata distância
                        $distancia_formatada = $p['distancia_km'] !== null ? number_format($p['distancia_km'], 1, ',', '.') . ' km' : 'N/D';
                        $distancia_title = $p['distancia_km'] !== null ? 'Distância aproximada' : 'Distância não disponível (verifique coordenadas do prestador ou da sua empresa)';
                        $foto_url_p = (!empty($p['foto_perfil']) && file_exists($p['foto_perfil'])) ? $p['foto_perfil'] . '?t=' . time() : 'https://placehold.co/100/1cc88a/ffffff?text=' . substr($p['nome'], 0, 1);
                    ?>
                        <div class="col-md-6 col-lg-4 mb-4">
                            <div class="card shadow-sm h-100">
                                <div class="card-body">
                                    <div class="d-flex justify-content-between align-items-start">
                                         <div class="text-center flex-grow-1">
                                            <img src="<?= $foto_url_p ?>" alt="Foto Prestador" class="img-thumbnail rounded-circle mb-3" style="width:100px; height:100px; object-fit: cover;">
                                            <h5 class="card-title mb-1"><?= htmlspecialchars($p['nome']) ?></h5>
                                            <p class="card-text mb-1">
                                                <?= exibirEstrelasBusca($p['media_avaliacoes']) ?>
                                                <small>(<?= $p['total_avaliacoes'] ?> avaliações)</small>
                                            </p>
                                             <p class="card-text mb-1"><small class="text-muted"><?= htmlspecialchars($p['email']) ?> | <?= htmlspecialchars($p['telefone']) ?></small></p>

                                             <!-- Distância (Garantindo que é exibida) -->
                                             <?php if ($empresa_tem_coords): ?>
                                                <p class="card-text mb-1" title="<?= $distancia_title ?>">
                                                    <i class="fas fa-map-marker-alt text-danger"></i>
                                                    <small><?= $distancia_formatada ?></small>
                                                </p>
                                             <?php else: ?>
                                                 <p class="card-text mb-1 text-muted" title="Atualize o perfil da sua empresa com endereço para ver a distância.">
                                                     <i class="fas fa-map-marker-alt"></i>
                                                     <small>Dist. N/D</small>
                                                 </p>
                                             <?php endif; ?>


                                             <!-- CNH e Serviços -->
                                             <?php if ($p['possui_cnh']): ?>
                                                <span class="badge bg-info text-dark mt-1 mb-1"><i class="fas fa-id-card"></i> Possui CNH</span>
                                             <?php endif; ?>
                                              <p class="card-text mt-1" style="font-size: 0.85em;">
                                                <strong>Serviços:</strong> <?= htmlspecialchars($p['servicos_prestados'] ?: 'Nenhum serviço vinculado') ?>
                                              </p>
                                         </div>
                                          <!-- Checkbox de Seleção -->
                                          <div class="form-check ms-2">
                                               <input class="form-check-input prestador-checkbox" type="checkbox" name="prestador_ids[]" value="<?= $p['id'] ?>" id="check_<?= $p['id'] ?>" style="transform: scale(1.5);">
                                               <label class="form-check-label" for="check_<?= $p['id'] ?>" title="Selecionar este prestador"></label>
                                          </div>
                                    </div>
                                </div>
                                <div class="card-footer text-center bg-light border-top-0">
                                     <a href="calendario_prestador.php?id=<?= $p['id'] ?>" class="btn btn-outline-secondary btn-sm w-100" title="Ver disponibilidade individual (não contrata por aqui)">
                                         <i class="fas fa-calendar-alt"></i> Ver Calendário
                                     </a>
                                </div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            </div>
        </div>

         <!-- Modal de Contratação Direta Múltipla -->
        <div class="modal fade" id="contratarDiretoMultiploModal" tabindex="-1" aria-labelledby="contratarDiretoMultiploModalLabel" aria-hidden="true">
          <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <div class="modal-header">
                  <h5 class="modal-title" id="contratarDiretoMultiploModalLabel">Detalhes da Contratação Direta</h5>
                  <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <p>Você está solicitando a contratação dos <strong id="modal_quantidade_selecionada">0</strong> prestador(es) selecionados.</p>
                     <p><strong>Prestadores Selecionados:</strong> <span id="modal_nomes_selecionados" class="text-muted">Nenhum</span></p>
                     <hr>

                     <!-- Opção: Nova Demanda vs Vincular -->
                     <div class="mb-3">
                         <label class="form-label">Tipo de Contratação:</label>
                         <div class="form-check">
                             <input class="form-check-input" type="radio" name="tipo_contratacao" id="tipo_contratacao_nova" value="criar_nova" checked onchange="toggleCamposContratacao()">
                             <label class="form-check-label" for="tipo_contratacao_nova">
                                 Criar Nova Demanda com estes prestadores
                             </label>
                         </div>
                         <div class="form-check">
                              <input class="form-check-input" type="radio" name="tipo_contratacao" id="tipo_contratacao_vincular" value="vincular_existente" onchange="toggleCamposContratacao()" <?= empty($demandas_para_vincular) ? 'disabled' : '' ?>>
                              <label class="form-check-label" for="tipo_contratacao_vincular">
                                  Vincular a uma Demanda Existente
                              </label>
                              <?php if (empty($demandas_para_vincular)): ?>
                                   <small class="text-muted d-block">Nenhuma demanda aberta ou parcial encontrada para vincular.</small>
                              <?php endif; ?>
                         </div>
                     </div>

                     <!-- Campos para Vincular a Demanda Existente -->
                     <div id="campos_vincular_demanda" class="mb-3" style="display: none;">
                        <label for="modal_demanda_id_vincular" class="form-label">Selecione a Demanda Existente <span class="text-danger">*</span></label>
                         <select name="demanda_id_vincular" id="modal_demanda_id_vincular" class="form-select">
                             <option value="">Selecione...</option>
                             <?php foreach($demandas_para_vincular as $dem_vinc):
                                  $vagas_disponiveis = $dem_vinc['quantidade_necessaria'] - $dem_vinc['quantidade_confirmada'];
                                  ?>
                                 <option value="<?= $dem_vinc['id'] ?>" data-vagas-necessarias="<?= $dem_vinc['quantidade_necessaria'] ?>" data-vagas-confirmadas="<?= $dem_vinc['quantidade_confirmada'] ?>">
                                     #<?= $dem_vinc['id'] ?>: <?= htmlspecialchars($dem_vinc['servico_nome']) ?> (<?= date('d/m/Y', strtotime($dem_vinc['data'])) ?>) - <?= $vagas_disponiveis ?> vaga(s) restante(s)
                                 </option>
                             <?php endforeach; ?>
                         </select>
                         <div id="aviso_vagas_vincular" class="text-danger small mt-1"></div>
                         <p class="mt-2 small text-muted">Ao vincular, o serviço, data, horário e local serão os mesmos da demanda selecionada. Serão enviadas solicitações apenas para os prestadores marcados nesta tela.</p>
                     </div>


                    <!-- Campos para Criar Nova Demanda (padrão visível) -->
                     <div id="campos_nova_demanda">
                         <hr>
                         <h6 class="text-primary mb-3">Detalhes da Nova Demanda</h6>
                         <div class="row">
                             <div class="col-md-6 mb-3">
                                 <label for="modal_servico_id" class="form-label">Serviço Desejado <span class="text-danger">*</span></label>
                                 <select name="servico_id" id="modal_servico_id" class="form-select" required onchange="calcularValorContratoDiretoMultiplo()">
                                     <option value="" data-valor-hora="0">Selecione o serviço...</option>
                                     <?php foreach ($servicos as $s): ?>
                                         <option value="<?= $s['id'] ?>" data-valor-hora="<?= $s['valor_hora'] // Corrigido: Pega valor hora ?>">
                                             <?= htmlspecialchars($s['nome']) ?> (R$ <?= number_format($s['valor_hora']??0, 2, ',', '.') ?>/h) <!-- Label ajustado -->
                                         </option>
                                     <?php endforeach; ?>
                                 </select>
                                  <small class="form-text text-danger">Verifique se TODOS os prestadores selecionados oferecem este serviço.</small>
                             </div>
                             <div class="col-md-6 mb-3">
                                 <label for="modal_data" class="form-label">Data <span class="text-danger">*</span></label>
                                 <input type="date" name="data" id="modal_data" class="form-control" min="<?= date('Y-m-d') ?>" required>
                             </div>
                         </div>

                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label for="modal_hora_inicio" class="form-label">Hora Início <span class="text-danger">*</span></label>
                                <select name="hora_inicio" id="modal_hora_inicio" class="form-select" required onchange="calcularValorContratoDiretoMultiplo()">
                                    <option value="">Selecione...</option>
                                    <?php
                                        $start = strtotime('08:00'); $end = strtotime('18:00');
                                        while($start <= $end){
                                            $time_option = date('H:i', $start);
                                            echo "<option value=\"$time_option\">$time_option</option>";
                                            $start = strtotime('+30 minutes', $start);
                                        }
                                    ?>
                                </select>
                            </div>
                            <div class="col-md-6 mb-3">
                                <label for="modal_duracao" class="form-label">Duração do Serviço <span class="text-danger">*</span></label>
                                <select name="duracao" id="modal_duracao" class="form-select" required onchange="calcularValorContratoDiretoMultiplo()">
                                    <option value="">Selecione...</option>
                                    <option value="4">4 horas</option>
                                    <option value="6">6 horas</option>
                                    <option value="8">8 horas</option>
                                </select>
                                 <div id="modal_hora_fim_calculada" class="small text-muted mt-1"></div>
                            </div>
                        </div>

                        <hr>
                        <h6 class="text-primary mb-3">Local de Realização <span class="text-danger">*</span></h6>
                        <div class="form-check mb-3">
                            <input class="form-check-input" type="checkbox" id="modal_usar_endereco_empresa" onchange="preencherEnderecoEmpresaModal()" <?= $endereco_empresa_completo ? '' : 'disabled' ?>>
                            <label class="form-check-label" for="modal_usar_endereco_empresa">
                                Usar endereço da empresa cadastrado
                            </label>
                            <?php if (!$endereco_empresa_completo): ?>
                                <small class="text-danger d-block">Cadastre o endereço completo no <a href="perfil_empresa.php">perfil da empresa</a> para usar esta opção.</small>
                            <?php endif; ?>
                        </div>

                        <div class="row">
                            <div class="col-md-4 mb-3">
                                <label for="modal_cep_demanda" class="form-label">CEP <span class="text-danger">*</span></label>
                                <input type="text" class="form-control" id="modal_cep_demanda" name="cep" maxlength="9" required onblur="buscarCepModal()">
                                <span id="modal-loading-cep" class="loading-cep small">Buscando...</span>
                                <span id="modal-msg-cep" class="text-danger small"></span>
                            </div>
                             <div class="col-md-8 mb-3">
                                <label for="modal_endereco_demanda" class="form-label">Endereço (Rua/Av.) <span class="text-danger">*</span></label>
                                <input type="text" class="form-control" id="modal_endereco_demanda" name="endereco" required>
                            </div>
                        </div>
                        <div class="row">
                            <div class="col-md-4 mb-3">
                                <label for="modal_numero_demanda" class="form-label">Número <span class="text-danger">*</span></label>
                                <input type="text" class="form-control" id="modal_numero_demanda" name="numero" required inputmode="numeric" pattern="[0-9]*">
                            </div>
                             <div class="col-md-4 mb-3">
                                <label for="modal_complemento_demanda" class="form-label">Complemento</label>
                                <input type="text" class="form-control" id="modal_complemento_demanda" name="complemento">
                            </div>
                            <div class="col-md-4 mb-3">
                                <label for="modal_bairro_demanda" class="form-label">Bairro <span class="text-danger">*</span></label>
                                <input type="text" class="form-control" id="modal_bairro_demanda" name="bairro" required>
                            </div>
                        </div>
                         <div class="row">
                            <div class="col-md-8 mb-3">
                                <label for="modal_cidade_demanda" class="form-label">Cidade <span class="text-danger">*</span></label>
                                <input type="text" class="form-control" id="modal_cidade_demanda" name="cidade" required>
                            </div>
                            <div class="col-md-4 mb-3">
                                <label for="modal_estado_demanda" class="form-label">Estado (UF) <span class="text-danger">*</span></label>
                                <input type="text" class="form-control" id="modal_estado_demanda" name="estado" maxlength="2" required>
                            </div>
                        </div>
                        <!-- O campo 'local' original pode ser removido ou mantido oculto e preenchido via JS/backend -->
                        <input type="hidden" name="local" id="modal_local_hidden">

                      <hr>

                      <div class="mb-3">
                        <label for="modal_descricao" class="form-label">Descrição/Observações <span class="text-danger">*</span></label>
                        <textarea name="descricao" id="modal_descricao" class="form-control" rows="3" required placeholder="Detalhes importantes sobre o serviço"></textarea>
                      </div>

                      <div class="text-end">
                          <strong>Valor Estimado (Geral): <span id="modal_valor_total" class="text-primary fw-bold">R$ 0,00</span></strong>
                          <small class="d-block text-muted">(Valor/h x Duração x Nº selecionados)</small> <!-- Texto ajustado -->
                      </div>

                    </div> <!-- Fim #campos_nova_demanda -->

                </div>
                <div class="modal-footer">
                  <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancelar</button>
                  <button type="submit" class="btn btn-success" id="btnConfirmarContratacaoMultipla"><i class="fas fa-check"></i> Enviar Solicitações</button>
                </div>
            </div>
          </div>
        </div>
    </form>

<?php else: // Nenhum filtro aplicado, mostra aviso inicial ?>
    <div class="alert alert-secondary">Utilize os filtros acima para buscar prestadores. Você pode selecionar múltiplos prestadores para contratação direta.</div>
<?php endif; ?>

<style>
    .loading-cep { display: none; } /* Esconde span de loading por padrão */
</style>

<script>
// Guarda os dados do endereço da empresa (passados pelo PHP)
const empresaEnderecoModal = <?= json_encode($dados_empresa ?: []) ?>;

function toggleCamposContratacao() {
    const tipoSelecionado = document.querySelector('input[name="tipo_contratacao"]:checked').value;
    const camposNovaDemanda = document.getElementById('campos_nova_demanda');
    const camposVincularDemanda = document.getElementById('campos_vincular_demanda');
    const acaoContratacaoInput = document.getElementById('acao_contratacao');
    const demandaExistenteInput = document.getElementById('demanda_existente_id');
    const modalValorTotal = document.getElementById('modal_valor_total');
    const btnConfirmar = document.getElementById('btnConfirmarContratacaoMultipla');
    const avisoVagasVincular = document.getElementById('aviso_vagas_vincular');

    acaoContratacaoInput.value = tipoSelecionado;
    avisoVagasVincular.textContent = ''; // Limpa aviso

    if (tipoSelecionado === 'criar_nova') {
        camposNovaDemanda.style.display = 'block';
        camposVincularDemanda.style.display = 'none';
        demandaExistenteInput.value = ''; // Limpa ID da demanda existente
        // Habilita/Desabilita campos específicos da nova demanda
        document.getElementById('modal_servico_id').required = true;
        document.getElementById('modal_data').required = true;
        document.getElementById('modal_hora_inicio').required = true;
        document.getElementById('modal_duracao').required = true;
        document.getElementById('modal_cep_demanda').required = true;
        document.getElementById('modal_endereco_demanda').required = true;
        document.getElementById('modal_numero_demanda').required = true;
        document.getElementById('modal_bairro_demanda').required = true;
        document.getElementById('modal_cidade_demanda').required = true;
        document.getElementById('modal_estado_demanda').required = true;
        document.getElementById('modal_descricao').required = true;
        document.getElementById('modal_demanda_id_vincular').required = false;
        modalValorTotal.parentElement.style.display = 'block'; // Mostra div do valor total
        btnConfirmar.disabled = false; // Habilita botão por padrão
        calcularValorContratoDiretoMultiplo(); // Recalcula valor


    } else { // vincular_existente
        camposNovaDemanda.style.display = 'none';
        camposVincularDemanda.style.display = 'block';
         // Desabilita campos da nova demanda
        document.getElementById('modal_servico_id').required = false;
        document.getElementById('modal_data').required = false;
        document.getElementById('modal_hora_inicio').required = false;
        document.getElementById('modal_duracao').required = false;
        document.getElementById('modal_cep_demanda').required = false;
        document.getElementById('modal_endereco_demanda').required = false;
        document.getElementById('modal_numero_demanda').required = false;
        document.getElementById('modal_bairro_demanda').required = false;
        document.getElementById('modal_cidade_demanda').required = false;
        document.getElementById('modal_estado_demanda').required = false;
        document.getElementById('modal_descricao').required = false;
        document.getElementById('modal_demanda_id_vincular').required = true;
        modalValorTotal.parentElement.style.display = 'none'; // Esconde div do valor total (vem da demanda)
        btnConfirmar.disabled = false; // Habilita botão por padrão
        validarVinculoDemanda(); // Valida seleção inicial da demanda
    }
}

function validarVinculoDemanda() {
    const selectDemanda = document.getElementById('modal_demanda_id_vincular');
    const selectedOption = selectDemanda.options[selectDemanda.selectedIndex];
    const avisoVagasVincular = document.getElementById('aviso_vagas_vincular');
    const btnConfirmar = document.getElementById('btnConfirmarContratacaoMultipla');
    const quantidadeSelecionada = parseInt(document.getElementById('modal_quantidade_selecionada').textContent) || 0;

    avisoVagasVincular.textContent = '';
    btnConfirmar.disabled = false;

    if (selectedOption && selectedOption.value) {
        const vagasNecessarias = parseInt(selectedOption.dataset.vagasNecessarias);
        const vagasConfirmadas = parseInt(selectedOption.dataset.vagasConfirmadas);
        const vagasDisponiveis = vagasNecessarias - vagasConfirmadas;

        document.getElementById('demanda_existente_id').value = selectedOption.value; // Define ID para o form

        if (quantidadeSelecionada > vagasDisponiveis) {
            avisoVagasVincular.textContent = `Atenção: Você selecionou ${quantidadeSelecionada} prestador(es), mas esta demanda só precisa de mais ${vagasDisponiveis}.`;
            btnConfirmar.disabled = true;
        }
    } else {
         document.getElementById('demanda_existente_id').value = ''; // Limpa ID se nenhuma demanda selecionada
         btnConfirmar.disabled = true; // Desabilita se nenhuma demanda selecionada
         avisoVagasVincular.textContent = 'Selecione uma demanda para vincular.';
    }
}


// Adiciona listener para validar ao trocar a demanda selecionada
document.getElementById('modal_demanda_id_vincular')?.addEventListener('change', validarVinculoDemanda);


function validarSelecaoMultipla() {
    const checkboxes = document.querySelectorAll('.prestador-checkbox:checked');
    const quantidadeSelecionada = checkboxes.length;
    const nomesSelecionados = [];

    checkboxes.forEach(cb => {
        const cardBody = cb.closest('.card-body');
        if (cardBody) {
            const nomeElement = cardBody.querySelector('.card-title');
            if (nomeElement) {
                nomesSelecionados.push(nomeElement.textContent.trim());
            }
        }
    });


    document.getElementById('modal_quantidade_selecionada').textContent = quantidadeSelecionada;
     document.getElementById('modal_nomes_selecionados').textContent = nomesSelecionados.length > 0 ? nomesSelecionados.join(', ') : 'Nenhum';


    if (quantidadeSelecionada === 0) {
        alert('Selecione pelo menos um prestador para contratar.');
         return false; // Impede abrir modal
    }

    // Resetar para "Criar Nova" ao abrir o modal e recalcular
    document.getElementById('tipo_contratacao_nova').checked = true;
    toggleCamposContratacao(); // Chama para configurar campos e recalcular valor inicial

    return true; // Permite abrir modal
}

function calcularValorContratoDiretoMultiplo() {
    const servicoSelect = document.getElementById('modal_servico_id');
    const inicioSelect = document.getElementById('modal_hora_inicio');
    const duracaoSelect = document.getElementById('modal_duracao');
    const valorTotalSpan = document.getElementById('modal_valor_total');
    const horaFimSpan = document.getElementById('modal_hora_fim_calculada');
    const quantidade = parseInt(document.getElementById('modal_quantidade_selecionada').textContent) || 0;

    // Verifica se a opção 'Criar Nova' está selecionada
    const isCriarNova = document.getElementById('tipo_contratacao_nova').checked;
    if (!isCriarNova) {
         valorTotalSpan.innerText = 'N/A';
         horaFimSpan.innerText = '';
         return; // Não calcula se for vincular
    }


    const selectedOption = servicoSelect.options[servicoSelect.selectedIndex];
    // Certifica que está pegando 'data-valor-hora' corretamente
    const valorHora = selectedOption ? parseFloat(selectedOption.getAttribute('data-valor-hora')) : 0;
    const inicioValue = inicioSelect.value;
    const duracao = duracaoSelect.value ? parseInt(duracaoSelect.value) : 0;

    let total = 0;
    let horaFimStr = '';

    if (valorHora > 0 && inicioValue && duracao > 0 && quantidade > 0) {
        total = valorHora * duracao * quantidade;

        // Calcular hora fim
        try {
            const [hIni, mIni] = inicioValue.split(':').map(Number);
            let dataBase = new Date();
            dataBase.setHours(hIni, mIni, 0, 0);
            dataBase.setHours(dataBase.getHours() + duracao);
            const hFim = String(dataBase.getHours()).padStart(2, '0');
            const mFim = String(dataBase.getMinutes()).padStart(2, '0');
            horaFimStr = `${hFim}:${mFim}`;
        } catch(e) { horaFimStr = 'Erro'; }
    }

    valorTotalSpan.innerText = 'R$ ' + total.toFixed(2).replace('.', ',');
     if(horaFimStr && horaFimStr !== 'Erro') {
        horaFimSpan.innerText = `Horário estimado de término: ${horaFimStr}`;
    } else {
         horaFimSpan.innerText = '';
    }
}

// Adiciona listeners para recalcular no modal (apenas quando 'Criar Nova' ativo)
document.getElementById('modal_servico_id')?.addEventListener('change', calcularValorContratoDiretoMultiplo);
document.getElementById('modal_hora_inicio')?.addEventListener('change', calcularValorContratoDiretoMultiplo);
document.getElementById('modal_duracao')?.addEventListener('change', calcularValorContratoDiretoMultiplo);

// Listener para submissão do formulário múltiplo
document.getElementById('formContratacaoMultipla')?.addEventListener('submit', function(e) {
    const checkboxes = document.querySelectorAll('.prestador-checkbox:checked');
     if (checkboxes.length === 0) {
        e.preventDefault(); // Impede o envio
        alert('Erro: Nenhum prestador selecionado.');
        // Fecha o modal se estiver aberto
         const contratarModalElement = document.getElementById('contratarDiretoMultiploModal');
        if (contratarModalElement) {
            const contratarModal = bootstrap.Modal.getInstance(contratarModalElement);
            if (contratarModal) contratarModal.hide();
        }
         return;
     }

     const tipoContratacao = document.querySelector('input[name="tipo_contratacao"]:checked').value;

     if (tipoContratacao === 'criar_nova') {
         // Validação para Nova Demanda
         const servicoModal = document.getElementById('modal_servico_id');
         const dataModal = document.getElementById('modal_data');
         const inicioModal = document.getElementById('modal_hora_inicio');
         const duracaoModal = document.getElementById('modal_duracao');
         // Validação de endereço para nova demanda
         const cepModal = document.getElementById('modal_cep_demanda');
         const endModal = document.getElementById('modal_endereco_demanda');
         const numModal = document.getElementById('modal_numero_demanda');
         const bairroModal = document.getElementById('modal_bairro_demanda');
         const cidModal = document.getElementById('modal_cidade_demanda');
         const estModal = document.getElementById('modal_estado_demanda');
         const descModal = document.getElementById('modal_descricao');

         if (!servicoModal.value || !dataModal.value || !inicioModal.value || !duracaoModal.value ||
             !cepModal.value || !endModal.value || !numModal.value || !bairroModal.value || !cidModal.value || !estModal.value ||
             !descModal.value.trim()) {
              e.preventDefault();
              alert('Para criar uma nova demanda, por favor, preencha todos os campos obrigatórios (*), incluindo o endereço completo.');
         }
     } else {
         // Validação para Vincular Demanda
         const demandaVincularSelect = document.getElementById('modal_demanda_id_vincular');
         if (!demandaVincularSelect.value) {
              e.preventDefault();
              alert('Por favor, selecione a demanda existente à qual deseja vincular os prestadores.');
         }
         // A validação de vagas já é feita no 'change' e desabilita o botão, mas pode reforçar aqui se quiser
         validarVinculoDemanda(); // Revalida antes de submeter
         if(document.getElementById('btnConfirmarContratacaoMultipla').disabled){
            e.preventDefault();
            alert('Não é possível vincular: O número de prestadores selecionados excede as vagas disponíveis na demanda escolhida.');
         }
     }
});

// --- Funções de Endereço para o Modal ---
function limparFormularioEnderecoModal(keepCep = false) {
    document.getElementById('modal_endereco_demanda').value = '';
    document.getElementById('modal_bairro_demanda').value = '';
    document.getElementById('modal_cidade_demanda').value = '';
    document.getElementById('modal_estado_demanda').value = '';
    document.getElementById('modal_numero_demanda').value = '';
    document.getElementById('modal_complemento_demanda').value = '';
    if (!keepCep) {
        document.getElementById('modal_cep_demanda').value = '';
    }
    setEnderecoModalReadOnly(false); // Garante que campos ficam editáveis
}

function setEnderecoModalReadOnly(isReadOnly) {
    document.getElementById('modal_cep_demanda').readOnly = isReadOnly;
    document.getElementById('modal_endereco_demanda').readOnly = isReadOnly;
    document.getElementById('modal_numero_demanda').readOnly = isReadOnly;
    document.getElementById('modal_complemento_demanda').readOnly = isReadOnly;
    document.getElementById('modal_bairro_demanda').readOnly = isReadOnly;
    document.getElementById('modal_cidade_demanda').readOnly = isReadOnly;
    document.getElementById('modal_estado_demanda').readOnly = isReadOnly;
}

async function buscarCepModal() {
    const cepInput = document.getElementById('modal_cep_demanda');
    const cep = cepInput.value.replace(/\D/g, '');
    const loadingSpan = document.getElementById('modal-loading-cep');
    const msgSpan = document.getElementById('modal-msg-cep');
    const checkboxEmpresa = document.getElementById('modal_usar_endereco_empresa');
    msgSpan.textContent = '';

    if (document.activeElement === cepInput && checkboxEmpresa.checked) {
         checkboxEmpresa.checked = false;
         setEnderecoModalReadOnly(false);
    }

    if (cep.length !== 8) {
        if (cep.length > 0) msgSpan.textContent = 'CEP inválido.';
        limparFormularioEnderecoModal(true);
        return;
    }

    loadingSpan.style.display = 'inline';
    limparFormularioEnderecoModal(true);

    try {
        const response = await fetch(`https://brasilapi.com.br/api/cep/v1/${cep}`);
        loadingSpan.style.display = 'none';
        if (!response.ok) {
            throw new Error('CEP não encontrado ou erro na API.');
        }

        const data = await response.json();
        document.getElementById('modal_endereco_demanda').value = data.street || '';
        document.getElementById('modal_bairro_demanda').value = data.neighborhood || '';
        document.getElementById('modal_cidade_demanda').value = data.city || '';
        document.getElementById('modal_estado_demanda').value = data.state || '';
        document.getElementById('modal_numero_demanda').focus();
    } catch(error) {
        loadingSpan.style.display = 'none';
        msgSpan.textContent = 'Erro ao buscar CEP. Preencha o endereço manualmente.';
        console.error('Erro BrasilAPI Modal:', error);
        limparFormularioEnderecoModal(true);
    }
}

function preencherEnderecoEmpresaModal() {
    const checkbox = document.getElementById('modal_usar_endereco_empresa');
    const cepInput = document.getElementById('modal_cep_demanda');
    const msgSpan = document.getElementById('modal-msg-cep');

    if (checkbox.checked && empresaEnderecoModal) {
        cepInput.value = empresaEnderecoModal.cep || '';
        document.getElementById('modal_endereco_demanda').value = empresaEnderecoModal.endereco || '';
        document.getElementById('modal_numero_demanda').value = empresaEnderecoModal.numero || '';
        document.getElementById('modal_complemento_demanda').value = empresaEnderecoModal.complemento || '';
        document.getElementById('modal_bairro_demanda').value = empresaEnderecoModal.bairro || '';
        document.getElementById('modal_cidade_demanda').value = empresaEnderecoModal.cidade || '';
        document.getElementById('modal_estado_demanda').value = empresaEnderecoModal.estado || '';
        msgSpan.textContent = '';
        setEnderecoModalReadOnly(true); // Bloqueia campos
        if(!document.getElementById('modal_numero_demanda').value) document.getElementById('modal_numero_demanda').focus();

    } else {
        limparFormularioEnderecoModal(); // Limpa tudo
        setEnderecoModalReadOnly(false); // Libera campos
    }
}


</script>

<?php include 'footer_empresa.php'; // Inclui o rodapé padrão ?>