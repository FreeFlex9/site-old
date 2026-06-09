<?php
require_once 'header_prestador.php'; 

// Prevenção de re-declaração e inclusão condicional
if (!class_exists('PHPMailer\\PHPMailer\\PHPMailer')) {
    // Tenta incluir se não existir
    $paths = [
        __DIR__ . '/PHPMailer/src/Exception.php',
        __DIR__ . '/PHPMailer/src/PHPMailer.php',
        __DIR__ . '/PHPMailer/src/SMTP.php'
    ];
    foreach ($paths as $path) {
        if (file_exists($path)) require_once $path;
    }
}

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

if (file_exists('config_email.php')) {
    require_once 'config_email.php';
}

$prestador_id = $_SESSION['prestador_id']; 
$prestador_email = ''; 
$prestador_nome_email = $_SESSION['prestador_nome'] ?? 'Prestador';

// Buscar email do prestador para notificações
$stmt_email_prestador = $pdo->prepare("SELECT email, latitude, longitude FROM prestadores WHERE id = ?");
$stmt_email_prestador->execute([$prestador_id]);
$dados_prestador_email = $stmt_email_prestador->fetch(PDO::FETCH_ASSOC);
if ($dados_prestador_email) {
    $prestador_email = $dados_prestador_email['email'];
    $prestador_lat = $dados_prestador_email['latitude'];
    $prestador_lon = $dados_prestador_email['longitude'];
    $prestador_tem_coords = ($prestador_lat !== null && $prestador_lon !== null);
}

// Stats e Consultas
$stmt_prop = $pdo->prepare("SELECT COUNT(*) FROM propostas WHERE prestador_id = ?");
$stmt_prop->execute([$prestador_id]);
$total_propostas = $stmt_prop->fetchColumn();

$stmt_serv = $pdo->prepare("SELECT COUNT(*) FROM propostas WHERE prestador_id = ? AND status = 'aceita'");
$stmt_serv->execute([$prestador_id]);
$total_servicos_agendados = $stmt_serv->fetchColumn();

$stmt_aval = $pdo->prepare("SELECT COUNT(*) FROM avaliacoes WHERE prestador_id = ?");
$stmt_aval->execute([$prestador_id]);
$total_avaliacoes = $stmt_aval->fetchColumn();

$stmt_media = $pdo->prepare("SELECT AVG(nota) FROM avaliacoes WHERE prestador_id = ?");
$stmt_media->execute([$prestador_id]);
$media_avaliacoes = $stmt_media->fetchColumn();

if (!function_exists('exibirEstrelasDashboard')) {
    function exibirEstrelasDashboard($nota) {
        $nota_int = round($nota ?? 0);
        $html = '';
        for ($i = 1; $i <= 5; $i++) {
            $html .= '<i class="fas fa-star ' . ($i <= $nota_int ? 'text-warning' : 'text-muted') . '"></i>';
        }
        return $html;
    }
}

if (!function_exists('haversineGreatCircleDistance')) {
    function haversineGreatCircleDistance($latitudeFrom, $longitudeFrom, $latitudeTo, $longitudeTo, $earthRadius = 6371) {
         if ($latitudeFrom === null || $longitudeFrom === null || $latitudeTo === null || $longitudeTo === null) return null;
        $latFrom = deg2rad($latitudeFrom);
        $lonFrom = deg2rad($longitudeFrom);
        $latTo = deg2rad($latitudeTo);
        $lonTo = deg2rad($longitudeTo);
        $latDelta = $latTo - $latFrom;
        $lonDelta = $lonTo - $lonFrom;
        $angle = 2 * asin(sqrt(pow(sin($latDelta / 2), 2) + cos($latFrom) * cos($latTo) * pow(sin($lonDelta / 2), 2)));
        return $angle * $earthRadius;
    }
}

if (!function_exists('enviarNotificacaoEmail')) {
    function enviarNotificacaoEmail($para, $nome_para, $assunto, $corpo_html, $corpo_alt = '') {
        if (!class_exists('PHPMailer\\PHPMailer\\PHPMailer') || !defined('SMTP_HOST') || SMTP_HOST === 'seu_servidor_smtp') {
            return false; 
        }
        $mail = new PHPMailer(true);
        try {
            $mail->isSMTP();
            $mail->Host       = SMTP_HOST;
            $mail->SMTPAuth   = true;
            $mail->Username   = SMTP_USERNAME;
            $mail->Password   = SMTP_PASSWORD;
            $mail->SMTPSecure = SMTP_SECURE;
            $mail->Port       = SMTP_PORT;
            $mail->CharSet    = 'UTF-8';
            $mail->setFrom(EMAIL_FROM, EMAIL_FROM_NAME);
            $mail->addAddress($para, $nome_para);
            $mail->isHTML(true);
            $mail->Subject = $assunto;
            $mail->Body    = $corpo_html;
            $mail->AltBody = $corpo_alt ?: strip_tags($corpo_html);
            $mail->send();
            return true;
        } catch (Exception $e) {
            return false;
        }
    }
}

$query_agendamentos = "SELECT 
                            a.id as agendamento_id, a.data, a.hora_inicio, a.hora_fim,
                            d.id as demanda_id, d.local as demanda_local, d.descricao as demanda_descricao, 
                            d.cep as demanda_cep, d.endereco as demanda_endereco, d.numero as demanda_numero,
                            d.complemento as demanda_complemento, d.bairro as demanda_bairro, 
                            d.cidade as demanda_cidade, d.estado as demanda_estado,
                            d.latitude as demanda_latitude, d.longitude as demanda_longitude,
                            s.nome as servico_nome,
                            e.nome_fantasia as empresa_nome,
                            a.criado_em as agendamento_criado_em
                       FROM agendamentos a
                       JOIN demandas d ON a.demanda_id = d.id
                       JOIN servicos s ON d.servico_id = s.id
                       JOIN empresas e ON d.empresa_id = e.id
                       WHERE a.prestador_id = ? AND a.data >= CURDATE() 
                       ORDER BY a.data ASC, a.hora_inicio ASC";
$stmt_ag = $pdo->prepare($query_agendamentos);
$stmt_ag->execute([$prestador_id]);
$agendamentos_notificacoes = $stmt_ag->fetchAll(PDO::FETCH_ASSOC);

$notificacoes_para_exibir = [];
$hoje_str = date('Y-m-d');
$agora_ts = time();

foreach ($agendamentos_notificacoes as $ag) {
    $item_notificacao = $ag;
    $distancia_km = null;
    if ($prestador_tem_coords && $ag['demanda_latitude'] !== null && $ag['demanda_longitude'] !== null) {
        $distancia_km = haversineGreatCircleDistance($prestador_lat, $prestador_lon, $ag['demanda_latitude'], $ag['demanda_longitude']);
        $item_notificacao['distancia_formatada'] = $distancia_km !== null ? number_format($distancia_km, 1, ',', '.') . ' km' : 'N/D';
    } else {
        $item_notificacao['distancia_formatada'] = 'N/D';
    }

    $data_hora_servico_str = $ag['data'] . ' ' . $ag['hora_inicio'];
    $data_hora_servico_ts = strtotime($data_hora_servico_str);
    $diff_segundos = $data_hora_servico_ts - $agora_ts;

    if ($diff_segundos <= 0 && $ag['data'] == $hoje_str) {
        $item_notificacao['tempo_restante_str'] = "É HOJE! Já começou ou está prestes a começar.";
        $item_notificacao['eh_hoje'] = true;
    } elseif ($diff_segundos <= 0) {
        $item_notificacao['tempo_restante_str'] = "Evento passado.";
        $item_notificacao['eh_hoje'] = false;
    } else {
        $item_notificacao['eh_hoje'] = ($ag['data'] == $hoje_str);
        $dias = floor($diff_segundos / (60 * 60 * 24));
        $horas = floor(($diff_segundos % (60 * 60 * 24)) / (60 * 60));
        $minutos = floor(($diff_segundos % (60 * 60)) / 60);
        
        $tempo_str_parts = [];
        if ($dias > 0) $tempo_str_parts[] = $dias . ($dias > 1 ? ' dias' : ' dia');
        if ($horas > 0) $tempo_str_parts[] = $horas . ($horas > 1 ? ' horas' : ' hora');
        if ($dias == 0 && $horas == 0 && $minutos > 0) $tempo_str_parts[] = $minutos . ($minutos > 1 ? ' minutos' : ' minuto');
        
        if (empty($tempo_str_parts)) {
             $item_notificacao['tempo_restante_str'] = $item_notificacao['eh_hoje'] ? "É HOJE! Menos de 1 minuto." : "Menos de 1 minuto.";
        } else {
            $item_notificacao['tempo_restante_str'] = ($item_notificacao['eh_hoje'] ? "É HOJE! " : "Faltam ") . implode(' e ', $tempo_str_parts);
        }
    }
    
    $destino_maps = '';
    if ($ag['demanda_latitude'] && $ag['demanda_longitude']) {
        $destino_maps = $ag['demanda_latitude'] . ',' . $ag['demanda_longitude'];
    } else {
        $endereco_completo_demanda = trim($ag['demanda_endereco'] . ', ' . $ag['demanda_numero'] . ', ' . $ag['demanda_bairro'] . ', ' . $ag['demanda_cidade'] . ' - ' . $ag['demanda_estado']);
        if (!empty(trim($ag['demanda_cep']))) $endereco_completo_demanda .= ', CEP ' . $ag['demanda_cep'];
        $destino_maps = urlencode($endereco_completo_demanda);
    }
    $item_notificacao['google_maps_url'] = "https://www.google.com/maps/dir/?api=1&destination=" . $destino_maps;

    // Lógica simplificada de envio de e-mail (apenas verifica se a função existe)
    if (function_exists('enviarNotificacaoEmail')) {
        $flag_email_agendado = 'email_agendado_enviado_' . $ag['agendamento_id'];
        if (strtotime($ag['agendamento_criado_em']) > strtotime('-24 hours') && !isset($_SESSION[$flag_email_agendado])) {
            $assunto = "Novo Serviço Agendado: " . $ag['servico_nome'];
            $corpo = "<p>Novo serviço agendado. Verifique o painel.</p>";
            if (enviarNotificacaoEmail($prestador_email, $prestador_nome_email, $assunto, $corpo)) {
                $_SESSION[$flag_email_agendado] = true;
            }
        }
    }
    $notificacoes_para_exibir[] = $item_notificacao;
}
?>
<div class="d-sm-flex align-items-center justify-content-between mb-4">
<h1 class="h3 mb-0 text-gray-800">Painel do Prestador</h1>
    <a href="buscar_servicos_prestador.php" class="d-none d-sm-inline-block btn btn-sm btn-success shadow-sm"><i class="fas fa-search-dollar fa-sm text-white-50"></i> Buscar Serviços</a>
</div>

<div class="row">
<div class="col-xl-3 col-md-6 mb-4">
    <a href="minhas_propostas_prestador.php" class="card-link">
    <div class="card border-left-primary shadow h-100 py-2">
        <div class="card-body">
        <div class="row no-gutters align-items-center">
            <div class="col mr-2">
            <div class="text-xs font-weight-bold text-primary text-uppercase mb-1">Propostas Enviadas</div>
            <div class="h5 mb-0 font-weight-bold text-gray-800"><?= $total_propostas ?></div>
            </div>
            <div class="col-auto">
            <i class="fas fa-briefcase fa-2x text-gray-300"></i>
            </div>
        </div>
        </div>
    </div>
    </a>
</div>

<div class="col-xl-3 col-md-6 mb-4">
    <a href="minhas_propostas_prestador.php?status=aceita" class="card-link">
    <div class="card border-left-success shadow h-100 py-2">
        <div class="card-body">
        <div class="row no-gutters align-items-center">
            <div class="col mr-2">
            <div class="text-xs font-weight-bold text-success text-uppercase mb-1">Serviços Agendados</div>
            <div class="h5 mb-0 font-weight-bold text-gray-800"><?= $total_servicos_agendados ?></div>
            </div>
            <div class="col-auto">
            <i class="fas fa-calendar-check fa-2x text-gray-300"></i>
            </div>
        </div>
        </div>
    </div>
    </a>
</div>

<div class="col-xl-3 col-md-6 mb-4">
    <a href="avaliacoes_recebidas_prestador.php" class="card-link">
    <div class="card border-left-info shadow h-100 py-2">
        <div class="card-body">
        <div class="row no-gutters align-items-center">
            <div class="col mr-2">
            <div class="text-xs font-weight-bold text-info text-uppercase mb-1">Avaliações Recebidas</div>
            <div class="row no-gutters align-items-center">
                <div class="col-auto">
                <div class="h5 mb-0 mr-3 font-weight-bold text-gray-800"><?= $total_avaliacoes ?></div>
                </div>
            </div>
            </div>
            <div class="col-auto">
            <i class="fas fa-star fa-2x text-gray-300"></i>
            </div>
        </div>
        </div>
    </div>
    </a>
</div>

<div class="col-xl-3 col-md-6 mb-4">
    <a href="avaliacoes_recebidas_prestador.php" class="card-link">
    <div class="card border-left-warning shadow h-100 py-2">
        <div class="card-body">
        <div class="row no-gutters align-items-center">
            <div class="col mr-2">
            <div class="text-xs font-weight-bold text-warning text-uppercase mb-1">Sua Média</div>
            <div class="h5 mb-0 font-weight-bold text-gray-800">
                <?= ($media_avaliacoes > 0) ? number_format($media_avaliacoes, 1, ',', '.') : 'N/A' ?>
                <span class="ms-1"><?= ($media_avaliacoes > 0) ? exibirEstrelasDashboard($media_avaliacoes) : '' ?></span>
            </div>
            </div>
            <div class="col-auto">
            <i class="fas fa-medal fa-2x text-gray-300"></i>
            </div>
        </div>
        </div>
    </div>
    </a>
</div>
</div>

<div class="row">
    <div class="col-lg-12">
        <div class="card shadow mb-4">
            <div class="card-header py-3">
                <h6 class="m-0 font-weight-bold text-info"><i class="fas fa-bell"></i> Notificações e Próximos Serviços</h6>
            </div>
            <div class="card-body">
                <?php if (empty($notificacoes_para_exibir)): ?>
                    <div class="alert alert-light text-center">Nenhum serviço agendado para os próximos dias.</div>
                <?php else: ?>
                    <div class="list-group">
                        <?php foreach ($notificacoes_para_exibir as $notif): ?>
                            <div class="list-group-item list-group-item-action flex-column align-items-start mb-3 border rounded shadow-sm 
                                <?= $notif['eh_hoje'] ? 'border-danger bg-danger-soft' : ($notif['data'] == date('Y-m-d', strtotime('+1 day')) ? 'border-warning bg-warning-soft' : 'border-light-custom') ?>">
                                <div class="d-flex w-100 justify-content-between">
                                    <h5 class="mb-1 text-primary">
                                        <i class="fas fa-concierge-bell"></i> <?= htmlspecialchars($notif['servico_nome']) ?>
                                        <?php if ($notif['eh_hoje']): ?>
                                            <span class="badge bg-danger animate-pulse">É HOJE!</span>
                                        <?php endif; ?>
                                    </h5>
                                    <small class="text-muted">
                                        <i class="fas fa-calendar-alt"></i> <?= date('d/m/Y', strtotime($notif['data'])) ?> às <?= date('H:i', strtotime($notif['hora_inicio'])) ?>
                                    </small>
                                </div>
                                <p class="mb-1">
                                    <strong><i class="fas fa-building"></i> Empresa:</strong> <?= htmlspecialchars($notif['empresa_nome']) ?><br>
                                    <strong><i class="fas fa-map-marker-alt"></i> Local:</strong> <?= htmlspecialchars($notif['demanda_local']) ?>
                                    (<?= htmlspecialchars($notif['distancia_formatada']) ?>)
                                </p>
                                <p class="mb-1">
                                    <strong><i class="far fa-clock"></i> <?= htmlspecialchars($notif['tempo_restante_str']) ?></strong>
                                </p>
                                <div class="mt-2">
                                    <a href="<?= htmlspecialchars($notif['google_maps_url']) ?>" target="_blank" class="btn btn-sm btn-info">
                                        <i class="fas fa-map-signs"></i> Ver Rota no Google Maps
                                    </a>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>
<style>
    .bg-danger-soft { background-color: rgba(220, 53, 69, 0.1); border-left: 5px solid #dc3545 !important; }
    .bg-warning-soft { background-color: rgba(255, 193, 7, 0.1); border-left: 5px solid #ffc107 !important;}
    .border-light-custom { border-left: 5px solid #e9ecef !important; }
    @keyframes pulse {
        0% { transform: scale(1); opacity: 1; }
        50% { transform: scale(1.05); opacity: 0.7; }
        100% { transform: scale(1); opacity: 1; }
    }
    .animate-pulse {
        animation: pulse 1.5s infinite;
    }
</style>

<?php include 'footer_prestador.php'; ?>