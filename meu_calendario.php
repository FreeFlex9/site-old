<?php
require_once 'header_prestador.php'; // Inclui o cabeçalho padrão
// Conexão e session já no header

ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

$prestador_id = $_SESSION['prestador_id'];

// Buscar horários configurados do perfil
$stmt_horarios = $pdo->prepare("SELECT inicio_expediente, fim_expediente FROM prestadores WHERE id = ?");
$stmt_horarios->execute([$prestador_id]);
$horarios = $stmt_horarios->fetch(PDO::FETCH_ASSOC);
$inicio_exp_str = $horarios['inicio_expediente'] ?? '08:00';
$fim_exp_str = $horarios['fim_expediente'] ?? '18:00';
$inicio_hora = intval(substr($inicio_exp_str, 0, 2));
$fim_hora = intval(substr($fim_exp_str, 0, 2));


$hoje = date('Y-m-d');
$fim_periodo = date('Y-m-d', strtotime('+6 days'));

// Buscar agendamentos confirmados (vindos de propostas 'aceita' ou contratação direta)
// Assumindo que a tabela 'agendamentos' contém os compromissos finais
$stmt_agend = $pdo->prepare("SELECT a.data, a.hora_inicio, a.hora_fim, a.descricao, a.origem, e.nome_fantasia as empresa_nome, s.nome as servico_nome
                       FROM agendamentos a
                       LEFT JOIN demandas d ON a.demanda_id = d.id -- JOIN pela chave estrangeira demanda_id
                       LEFT JOIN empresas e ON d.empresa_id = e.id
                       LEFT JOIN servicos s ON d.servico_id = s.id -- Pega nome do serviço
                       WHERE a.prestador_id = ? AND a.data BETWEEN ? AND ?
                       ORDER BY a.data, a.hora_inicio");
$stmt_agend->execute([$prestador_id, $hoje, $fim_periodo]);
$agendamentos = $stmt_agend->fetchAll(PDO::FETCH_ASSOC);

// Organizar horários ocupados em incrementos de 30 minutos
$ocupado = [];
foreach ($agendamentos as $a) {
    $dia = $a['data'];
    $inicio_agend = strtotime($a['hora_inicio']);
    $fim_agend = strtotime($a['hora_fim']);

    // Marca slots de 30 min como ocupados
    $current = $inicio_agend;
    while ($current < $fim_agend) {
        $hora_slot = date('H:i', $current);
        $ocupado[$dia][$hora_slot] = [
            'tipo' => $a['origem'] === 'empresa' || $a['origem'] === 'direta' ? 'servico' : 'pessoal', // Ajustar conforme origem
            'descricao' => ($a['origem'] === 'empresa' || $a['origem'] === 'direta') ? ($a['servico_nome'] ?? 'Serviço Agendado') : $a['descricao'], // Mostra nome do serviço ou descrição
            'empresa' => $a['empresa_nome'] ?? 'Contr. Direta'
        ];
        $current = strtotime('+30 minutes', $current);
    }
}

// Array para traduzir dias da semana (Inglês para Português)
$dias_semana_pt = [
    'Sun' => 'Dom', 'Mon' => 'Seg', 'Tue' => 'Ter', 'Wed' => 'Qua',
    'Thu' => 'Qui', 'Fri' => 'Sex', 'Sat' => 'Sáb'
];

// Mensagem de sucesso/erro (se houver alguma ação futura nesta tela)
if (isset($_SESSION['msg_calendario'])): ?>
    <div class="alert alert-<?= $_SESSION['msg_calendario_tipo'] ?> alert-dismissible fade show" role="alert">
        <?= htmlspecialchars($_SESSION['msg_calendario']) ?>
        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
    </div>
<?php
    unset($_SESSION['msg_calendario']);
    unset($_SESSION['msg_calendario_tipo']);
endif;

?>
<!-- Page Heading -->
<h1 class="h3 mb-4 text-gray-800">Meu Calendário</h1>

<div class="row">
  <div class="col-lg-12"> <!-- Calendário ocupa largura total agora -->
    <div class="card shadow mb-4">
      <div class="card-header py-3 d-flex flex-row align-items-center justify-content-between">
        <h6 class="m-0 font-weight-bold text-primary"><i class="fas fa-calendar-check"></i> Meus Agendamentos - Próximos 7 Dias</h6>
         <span class="text-muted small">Seu Expediente: <?= date("H:i", strtotime($inicio_exp_str)) ?> - <?= date("H:i", strtotime($fim_exp_str)) ?></span> <!-- Formatado H:i -->
      </div>
      <div class="card-body">
        <div class="alert alert-secondary small">
             <i class="fas fa-info-circle"></i> Este calendário mostra seus horários já agendados. Horários em branco estão disponíveis para novas propostas ou contratações diretas por empresas.
        </div>
        <div class="table-responsive">
          <table class="table table-bordered table-sm bg-white text-center" style="table-layout: fixed;">
            <thead class="table-light">
              <tr>
                <th style="width: 80px;">Hora</th>
                <?php for ($i = 0; $i < 7; $i++):
                    $dia_loop = date('Y-m-d', strtotime("+$i day"));
                    $dia_abrev_en = date('D', strtotime($dia_loop)); // 'Mon', 'Tue', etc.
                    $dia_semana = $dias_semana_pt[$dia_abrev_en] ?? $dia_abrev_en; // Traduz ou usa fallback
                ?>
                  <th><?= $dia_semana ?><br><small><?= date('d/m', strtotime($dia_loop)) ?></small></th>
                <?php endfor; ?>
              </tr>
            </thead>
            <tbody>
               <?php
                $hora_atual_loop = strtotime($inicio_exp_str);
                $hora_fim_loop = strtotime($fim_exp_str);

                while ($hora_atual_loop < $hora_fim_loop):
                    $hora_min_slot = date('H:i', $hora_atual_loop);
                ?>
                <tr>
                  <td class="align-middle fw-bold"><?= $hora_min_slot ?></td>
                  <?php for ($i = 0; $i < 7; $i++):
                    $dia = date('Y-m-d', strtotime("+$i day"));
                    $info = $ocupado[$dia][$hora_min_slot] ?? null;
                    $tipo = $info['tipo'] ?? '';
                    $descricao = $info['descricao'] ?? '';
                    $empresa = $info['empresa'] ?? '';
                    $class = 'disponivel'; // Classe padrão
                    $title = 'Horário disponível';
                    $content = ''; // Conteúdo da célula

                    if ($tipo === 'servico') {
                        $class = 'bg-success text-white ocupado';
                        $title = "Agendado: " . htmlspecialchars($descricao) . " (" . htmlspecialchars($empresa) . ")";
                        $content = "<i class=\"fas fa-briefcase\"></i><br><small class=\"text-white-50\">" . htmlspecialchars($empresa) . "</small>";
                    } elseif ($tipo === 'pessoal') { // Manter caso haja agendamentos antigos com essa origem
                        $class = 'bg-danger text-white ocupado';
                        $title = "Indisponível (Pessoal): " . htmlspecialchars($descricao);
                        $content = "<i class=\"fas fa-lock\"></i><br><small class=\"text-white-50\">Pessoal</small>";
                    } else {
                         $content = "<span class=\"opacity-25\">-</span>"; // Marcação sutil para disponível
                    }
                  ?>
                    <td class="align-middle p-1 <?= $class ?>" title="<?= $title ?>" style="height: 50px;">
                      <?= $content ?>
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
        <div class="mt-3 small">
            <span class="badge bg-success me-1"> </span> Agendado (Serviço)
            <span class="badge bg-danger ms-2 me-1"> </span> Indisponível (Pessoal - Legado)
            <span class="ms-2 me-1">-</span> Disponível
        </div>
      </div>
    </div>
  </div>

  <!-- Coluna da direita removida -->

</div>

<?php include 'footer_prestador.php'; // Inclui o rodapé padrão ?>