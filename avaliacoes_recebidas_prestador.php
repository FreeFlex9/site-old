<?php
require_once 'header_prestador.php'; // Inclui o cabeçalho padrão
// Conexão e session já no header

$prestador_id = $_SESSION['prestador_id'];

$stmt = $pdo->prepare("SELECT
                            a.nota, a.comentario, a.data_avaliacao,
                            e.nome_fantasia,
                            s.nome as nome_servico, -- Nome do serviço da demanda associada à proposta
                            d.data as data_servico -- Data do serviço da demanda
                       FROM avaliacoes a
                       JOIN empresas e ON e.id = a.empresa_id
                       JOIN propostas p ON a.proposta_id = p.id -- Junta com propostas
                       JOIN demandas d ON p.demanda_id = d.id -- Junta com demandas
                       JOIN servicos s ON d.servico_id = s.id -- Junta com serviços
                       WHERE a.prestador_id = ?
                       ORDER BY a.data_avaliacao DESC");
$stmt->execute([$prestador_id]);
$avaliacoes = $stmt->fetchAll(PDO::FETCH_ASSOC);

function exibirEstrelasAvaliacao($nota) {
    $html = '';
    for ($i = 1; $i <= 5; $i++) {
        $html .= '<i class="fas fa-star ' . ($i <= $nota ? 'text-warning' : 'text-muted') . '"></i>';
    }
    return $html;
}
?>

<!-- Page Heading -->
<h1 class="h3 mb-4 text-gray-800">Minhas Avaliações Recebidas</h1>

<?php if (count($avaliacoes) === 0): ?>
    <div class="alert alert-info">Você ainda não recebeu nenhuma avaliação.</div>
<?php else: ?>
    <div class="row">
        <?php foreach ($avaliacoes as $a): ?>
            <div class="col-lg-6 mb-4">
                <div class="card shadow h-100">
                     <div class="card-header py-3 d-flex flex-row align-items-center justify-content-between">
                         <h6 class="m-0 font-weight-bold text-primary">
                              <i class="fas fa-building"></i> <?= htmlspecialchars($a['nome_fantasia']) ?>
                         </h6>
                         <small class="text-muted"><?= date('d/m/Y H:i', strtotime($a['data_avaliacao'])) ?></small>
                    </div>
                    <div class="card-body">
                        <p class="mb-1">
                            <strong>Serviço:</strong> <?= htmlspecialchars($a['nome_servico']) ?>
                            <span class="text-muted">(<?= date('d/m/Y', strtotime($a['data_servico'])) ?>)</span>
                        </p>
                        <p class="mb-2">
                            <strong>Nota:</strong> <?= exibirEstrelasAvaliacao($a['nota']) ?>
                            <span class="ms-1">(<?= $a['nota'] ?>/5)</span>
                        </p>
                        <p class="mb-0"><strong>Comentário:</strong></p>
                        <blockquote class="blockquote bg-light p-2 rounded border-start border-4 border-secondary mt-1">
                            <p class="mb-0" style="font-size: 0.95em;"><?= nl2br(htmlspecialchars($a['comentario'])) ?></p>
                        </blockquote>
                    </div>
                </div>
            </div>
        <?php endforeach; ?>
    </div>
<?php endif; ?>

<?php include 'footer_prestador.php'; // Inclui o rodapé padrão ?>