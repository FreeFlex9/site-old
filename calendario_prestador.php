<?php
require_once 'header_empresa.php'; // Inclui o cabeçalho da EMPRESA
// Conexão e session já no header

$prestador_id = isset($_GET['id']) ? intval($_GET['id']) : 0;
$empresa_id = $_SESSION['empresa_id']; // ID da empresa logada

// Buscar dados do prestador
$stmt_prest = $pdo->prepare("SELECT nome, inicio_expediente, fim_expediente, email, telefone, foto_perfil FROM prestadores WHERE id = ? AND ativo = 1 LIMIT 1");
$stmt_prest->execute([$prestador_id]);
$prestador = $stmt_prest->fetch(PDO::FETCH_ASSOC);

if (!$prestador) {
    echo "<div class='alert alert-danger'>Prestador não encontrado ou inativo.</div>";
    include 'footer_empresa.php';
    exit;
}

// Buscar serviços que ESTE prestador oferece
$stmt_servicos = $pdo->prepare("SELECT s.id, s.nome, s.valor_hora FROM user_servicos us JOIN servicos s ON us.servico_id = s.id WHERE us.prestador_id = ? ORDER BY s.nome ASC");
$stmt_servicos->execute([$prestador_id]);
$servicos_prestador = $stmt_servicos->fetchAll(PDO::FETCH_ASSOC);


// Buscar agendamentos confirmados (propostas aceitas) para os próximos 7 dias
$hoje = date('Y-m-d');
$fim_periodo = date('Y-m-d', strtotime('+6 days'));

// Busca agendamentos na tabela 'agendamentos' que deve ser populada quando uma proposta é aceita ou via contratação direta.
$stmt_agend = $pdo->prepare("SELECT data, hora_inicio, hora_fim FROM agendamentos
                           WHERE prestador_id = ?
                           AND data BETWEEN ? AND ?
                           ORDER BY data, hora_inicio");
$stmt_agend->execute([$prestador_id, $hoje, $fim_periodo]);
$agendamentos = $stmt_agend->fetchAll(PDO::FETCH_ASSOC);

// Organizar horários ocupados em incrementos de 30 minutos
$ocupado = [];
$horas_agendadas_dia = []; // Para validar limite de 8h/dia
foreach ($agendamentos as $a) {
    $dia = $a['data'];
    $inicio_agend = strtotime($a['hora_inicio']);
    $fim_agend = strtotime($a['hora_fim']);

    if (!isset($horas_agendadas_dia[$dia])) {
        $horas_agendadas_dia[$dia] = 0;
    }
    // Adiciona duração em horas (simplificado, pode precisar de ajuste para minutos)
    $duracao_horas = round(($fim_agend - $inicio_agend) / 3600);
    $horas_agendadas_dia[$dia] += $duracao_horas;


    // Marca slots de 30 min como ocupados
    $current = $inicio_agend;
    while ($current < $fim_agend) {
        $hora_slot = date('H:i', $current);
        $ocupado[$dia][$hora_slot] = true;
        $current = strtotime('+30 minutes', $current);
    }
}

$foto_url_prestador = (!empty($prestador['foto_perfil']) && file_exists($prestador['foto_perfil']))
    ? $prestador['foto_perfil'] . '?t=' . time()
    : 'https://placehold.co/100/1cc88a/ffffff?text=' . strtoupper(substr($prestador['nome'], 0, 1));

// Array para traduzir dias da semana (Inglês para Português)
$dias_semana_pt = [
    'Sun' => 'Dom', 'Mon' => 'Seg', 'Tue' => 'Ter', 'Wed' => 'Qua',
    'Thu' => 'Qui', 'Fri' => 'Sex', 'Sat' => 'Sáb'
];

// Mensagens de sucesso/erro da contratação direta
if (isset($_SESSION['msg_contratacao'])): ?>
    <div class="alert alert-<?= $_SESSION['msg_contratacao_tipo'] ?> alert-dismissible fade show" role="alert">
        <?= htmlspecialchars($_SESSION['msg_contratacao']) ?>
        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
    </div>
<?php
    unset($_SESSION['msg_contratacao']);
    unset($_SESSION['msg_contratacao_tipo']);
endif;
?>
<style>
    /* Permite que os tabs de dias rolem horizontalmente no mobile */
    @media (max-width: 767.98px) {
        #pills-tab {
            flex-wrap: nowrap;
            overflow-x: auto;
            -webkit-overflow-scrolling: touch;
            -ms-overflow-style: -ms-autohiding-scrollbar; /* IE 10+ */
            scrollbar-width: none; /* Firefox */
        }
        /* Esconde a barra de rolagem do container dos tabs */
        #pills-tab::-webkit-scrollbar {
            display: none;
        }
        /* Garante que os botões do tab não encolham demais */
        #pills-tab .nav-item {
            flex-shrink: 0;
        }
    }

    /* Garante que a tabela seja rolável em telas médias onde ela é visível mas pode não caber */
    .calendario-responsivo {
        display: block;
        width: 100%;
        overflow-x: auto;
        -webkit-overflow-scrolling: touch;
    }
</style>

<!-- Page Heading -->
<h1 class="h3 mb-2 text-gray-800">Calendário do Prestador</h1>
<p class="mb-4">Verifique a disponibilidade de <strong><?= htmlspecialchars($prestador['nome']) ?></strong> e contrate diretamente para um serviço específico.</p>

<div class="row">
    <div class="col-lg-12">
        <div class="card shadow mb-4">
            <div class="card-header py-3 d-flex flex-row align-items-center justify-content-between">
                 <h6 class="m-0 font-weight-bold text-primary"><i class="fas fa-calendar-alt"></i> Disponibilidade - Próximos 7 Dias</h6>
            </div>
            <div class="card-body">
                <div class="alert alert-info small">
                    <i class="fas fa-info-circle"></i> Clique em um horário <span class="badge bg-success text-white">Contratar</span> para iniciar uma contratação direta. Horários <span class="badge bg-secondary">Ocupado</span> não estão disponíveis. O limite de contratação por dia é de 8 horas.
                </div>
                
                <!-- Mobile View (Tabs) -->
                <div class="d-block d-md-none">
                    <ul class="nav nav-pills nav-fill mb-3" id="pills-tab" role="tablist">
                        <?php for ($i = 0; $i < 7; $i++):
                            $dia_loop = date('Y-m-d', strtotime("+$i day"));
                            $dia_abrev_en = date('D', strtotime($dia_loop));
                            $dia_semana = $dias_semana_pt[$dia_abrev_en] ?? $dia_abrev_en;
                            $active_class = ($i == 0) ? 'active' : '';
                        ?>
                        <li class="nav-item" role="presentation">
                            <button class="nav-link <?= $active_class ?>" id="pills-day-<?= $i ?>-tab" data-bs-toggle="pill" data-bs-target="#pills-day-<?= $i ?>" type="button" role="tab" aria-controls="pills-day-<?= $i ?>" aria-selected="<?= ($i == 0 ? 'true' : 'false') ?>">
                                <?= $dia_semana ?><br><small><?= date('d/m', strtotime($dia_loop)) ?></small>
                            </button>
                        </li>
                        <?php endfor; ?>
                    </ul>
                    <div class="tab-content" id="pills-tabContent">
                        <?php for ($i = 0; $i < 7; $i++):
                            $dia_loop = date('Y-m-d', strtotime("+$i day"));
                            $active_class = ($i == 0) ? 'show active' : '';
                        ?>
                        <div class="tab-pane fade <?= $active_class ?>" id="pills-day-<?= $i ?>" role="tabpanel" aria-labelledby="pills-day-<?= $i ?>-tab">
                            <ul class="list-group">
                                <?php
                                $hora_atual_loop = strtotime('00:00');
                                $hora_fim_loop = strtotime('24:00');
                                while ($hora_atual_loop < $hora_fim_loop):
                                    $hora_min_slot = date('H:i', $hora_atual_loop);
                                    $esta_ocupado = isset($ocupado[$dia_loop][$hora_min_slot]);
                                    $horas_no_dia = $horas_agendadas_dia[$dia_loop] ?? 0;
                                    $bloqueado_limite = ($horas_no_dia >= 8);
                                ?>
                                <li class="list-group-item d-flex justify-content-between align-items-center">
                                    <span class="fw-bold"><?= $hora_min_slot ?></span>
                                    <?php if ($esta_ocupado): ?>
                                        <span class="badge bg-secondary">Ocupado</span>
                                    <?php elseif($bloqueado_limite): ?>
                                        <span class="badge bg-warning text-dark" title="Limite diário de 8h atingido para este prestador neste dia.">Limite Atingido</span>
                                    <?php else: ?>
                                        <button class="btn btn-success btn-sm"
                                                data-bs-toggle="modal"
                                                data-bs-target="#contratarModal"
                                                data-dia="<?= $dia_loop ?>"
                                                data-hora-inicio="<?= $hora_min_slot ?>"
                                                data-dia-formatado="<?= date('d/m/Y', strtotime($dia_loop)) ?>"
                                                onclick="abrirModalContratacao(this)">
                                            Contratar
                                        </button>
                                    <?php endif; ?>
                                </li>
                                <?php
                                    $hora_atual_loop = strtotime('+30 minutes', $hora_atual_loop);
                                endwhile;
                                ?>
                            </ul>
                        </div>
                        <?php endfor; ?>
                    </div>
                </div>

                <!-- Desktop View (Table) -->
                <div class="d-none d-md-block calendario-responsivo">
                    <table class="table table-bordered table-sm text-center" id="calendario-table" style="table-layout: fixed;">
                        <thead class="table-light">
                            <tr>
                                <th style="width: 80px;">Hora</th>
                                <?php for ($i = 0; $i < 7; $i++):
                                    $dia_loop = date('Y-m-d', strtotime("+$i day"));
                                    $dia_abrev_en = date('D', strtotime($dia_loop));
                                    $dia_semana = $dias_semana_pt[$dia_abrev_en] ?? $dia_abrev_en;
                                ?>
                                    <th><?= $dia_semana ?><br><small><?= date('d/m', strtotime($dia_loop)) ?></small></th>
                                <?php endfor; ?>
                            </tr>
                        </thead>
                        <tbody>
                            <?php
                            $hora_atual_loop = strtotime('00:00');
                            $hora_fim_loop = strtotime('24:00'); // até 23:30

                            while ($hora_atual_loop < $hora_fim_loop):
                                $hora_min_slot = date('H:i', $hora_atual_loop);
                            ?>
                            <tr>
                                <td class="align-middle fw-bold"><?= $hora_min_slot ?></td>
                                <?php for ($i = 0; $i < 7; $i++):
                                    $dia_loop = date('Y-m-d', strtotime("+$i day"));
                                    $esta_ocupado = isset($ocupado[$dia_loop][$hora_min_slot]);
                                    $horas_no_dia = $horas_agendadas_dia[$dia_loop] ?? 0;
                                    $bloqueado_limite = ($horas_no_dia >= 8); // Bloqueia se já atingiu 8h ou mais
                                ?>
                                    <td class="align-middle p-1">
                                        <?php if ($esta_ocupado): ?>
                                            <span class="badge bg-secondary w-100 py-2">Ocupado</span>
                                        <?php elseif($bloqueado_limite): ?>
                                             <span class="badge bg-warning text-dark w-100 py-2" title="Limite diário de 8h atingido para este prestador neste dia.">Limite Atingido</span>
                                        <?php else: ?>
                                            <button class="btn btn-success btn-sm w-100"
                                                    data-bs-toggle="modal"
                                                    data-bs-target="#contratarModal"
                                                    data-dia="<?= $dia_loop ?>"
                                                    data-hora-inicio="<?= $hora_min_slot ?>"
                                                    data-dia-formatado="<?= date('d/m/Y', strtotime($dia_loop)) ?>"
                                                    onclick="abrirModalContratacao(this)">
                                                Contratar
                                            </button>
                                        <?php endif; ?>
                                    </td>
                                <?php endfor; ?>
                            </tr>
                            <?php
                                $hora_atual_loop = strtotime('+30 minutes', $hora_atual_loop);
                            endwhile;
                            ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>


<!-- Modal de Contratação Direta -->
<div class="modal fade" id="contratarModal" tabindex="-1" aria-labelledby="contratarModalLabel" aria-hidden="true">
  <div class="modal-dialog modal-lg">
    <div class="modal-content">
      <form action="contratar_direto.php" method="POST" id="formContratacaoDireta">
        <div class="modal-header">
          <h5 class="modal-title" id="contratarModalLabel">Contratar Prestador Diretamente</h5>
          <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
        </div>
        <div class="modal-body">
          <input type="hidden" name="prestador_id" value="<?= $prestador_id ?>">
          <input type="hidden" name="empresa_id" value="<?= $empresa_id ?>">
          <input type="hidden" name="data" id="contrato_data">
          <input type="hidden" name="hora_inicio" id="contrato_hora_inicio">

          <p>Você está contratando <strong><?= htmlspecialchars($prestador['nome']) ?></strong> para:</p>
          <p><strong>Data:</strong> <span id="contrato_data_display"></span></p>
          <p><strong>Horário Início:</strong> <span id="contrato_hora_inicio_display"></span></p>

          <div class="mb-3">
             <label for="contrato_servico_id" class="form-label">Serviço Desejado <span class="text-danger">*</span></label>
             <select name="servico_id" id="contrato_servico_id" class="form-select" required onchange="calcularValorContratoDireto()">
                 <option value="">Selecione o serviço...</option>
                 <?php foreach ($servicos_prestador as $s): ?>
                     <option value="<?= $s['id'] ?>" data-valor-hora="<?= $s['valor_hora'] ?>">
                         <?= htmlspecialchars($s['nome']) ?> (R$ <?= number_format($s['valor_hora'], 2, ',', '.') ?>/h)
                     </option>
                 <?php endforeach; ?>
             </select>
          </div>

           <div class="mb-3">
                <label for="contrato_duracao" class="form-label">Duração do Serviço <span class="text-danger">*</span></label>
                <select name="duracao" id="contrato_duracao" class="form-select" required onchange="calcularValorContratoDireto()">
                    <option value="">Selecione...</option>
                    <option value="4">4 horas</option>
                    <option value="6">6 horas</option>
                    <option value="8">8 horas</option>
                </select>
                <small class="form-text text-muted">O sistema calculará a hora de término.</small>
                <div id="duracao_aviso" class="text-danger small mt-1 d-none">Atenção: A duração selecionada excede o limite de 8 horas diárias para este prestador neste dia.</div>
            </div>

          <div class="mb-3">
            <label for="contrato_local" class="form-label">Local de Realização <span class="text-danger">*</span></label>
            <input type="text" name="local" id="contrato_local" class="form-control" required placeholder="Endereço completo ou referência">
          </div>

          <div class="mb-3">
            <label for="contrato_descricao" class="form-label">Descrição/Observações <span class="text-danger">*</span></label>
            <textarea name="descricao" id="contrato_descricao" class="form-control" rows="3" required placeholder="Detalhes importantes sobre o serviço"></textarea>
          </div>

          <div class="text-end">
              <strong>Valor Total Estimado: <span id="contrato_valor_total" class="text-primary fw-bold">R$ 0,00</span></strong>
          </div>

        </div>
        <div class="modal-footer">
          <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancelar</button>
          <button type="submit" class="btn btn-success" id="btnConfirmarContratacao"><i class="fas fa-check"></i> Confirmar Contratação</button>
        </div>
      </form>
    </div>
  </div>
</div>

<script>
let horasAgendadasGlobal = <?= json_encode($horas_agendadas_dia) ?>; // Passa horas agendadas para JS

function abrirModalContratacao(button) {
    const dia = button.dataset.dia;
    const horaInicio = button.dataset.horaInicio;
    const diaFormatado = button.dataset.diaFormatado;

    document.getElementById('contrato_data').value = dia;
    document.getElementById('contrato_hora_inicio').value = horaInicio;
    document.getElementById('contrato_data_display').textContent = diaFormatado;
    document.getElementById('contrato_hora_inicio_display').textContent = horaInicio;

    // Resetar campos do modal
    document.getElementById('contrato_servico_id').selectedIndex = 0;
    document.getElementById('contrato_duracao').selectedIndex = 0;
    document.getElementById('contrato_local').value = '';
    document.getElementById('contrato_descricao').value = '';
    document.getElementById('contrato_valor_total').textContent = 'R$ 0,00';
    document.getElementById('duracao_aviso').classList.add('d-none');
    document.getElementById('btnConfirmarContratacao').disabled = false;

    calcularValorContratoDireto(); // Chama para resetar ou caso algo esteja selecionado
}

function calcularValorContratoDireto() {
    const servicoSelect = document.getElementById('contrato_servico_id');
    const duracaoSelect = document.getElementById('contrato_duracao');
    const valorTotalSpan = document.getElementById('contrato_valor_total');
    const avisoDuracao = document.getElementById('duracao_aviso');
    const btnConfirmar = document.getElementById('btnConfirmarContratacao');
    const diaSelecionado = document.getElementById('contrato_data').value;


    const servicoOption = servicoSelect.options[servicoSelect.selectedIndex];
    const valorHora = servicoOption ? parseFloat(servicoOption.dataset.valorHora) : 0;
    const duracao = duracaoSelect.value ? parseInt(duracaoSelect.value) : 0;

    let total = 0;
    if (valorHora > 0 && duracao > 0) {
        total = valorHora * duracao;
    }
    valorTotalSpan.textContent = 'R$ ' + total.toFixed(2).replace('.', ',');

    // Validar limite de 8h
    const horasAtuaisDia = horasAgendadasGlobal[diaSelecionado] || 0;
    if (duracao > 0 && (horasAtuaisDia + duracao > 8)) {
        avisoDuracao.classList.remove('d-none');
        btnConfirmar.disabled = true;
    } else {
        avisoDuracao.classList.add('d-none');
        btnConfirmar.disabled = false;
    }
}

// Adiciona listeners para recalcular ao mudar serviço ou duração
document.getElementById('contrato_servico_id').addEventListener('change', calcularValorContratoDireto);
document.getElementById('contrato_duracao').addEventListener('change', calcularValorContratoDireto);

</script>

<?php include 'footer_empresa.php'; // Inclui o rodapé da EMPRESA ?>