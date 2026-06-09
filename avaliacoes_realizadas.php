<?php
require_once 'header_empresa.php'; // Inclui o cabeçalho padrão
// Conexão e session já no header

$empresa_id = $_SESSION['empresa_id'];

$stmt = $pdo->prepare("SELECT
                            a.nota, a.comentario, a.data_avaliacao,
                            pr.nome as nome_prestador, pr.foto_perfil,
                            s.nome as nome_servico,
                            d.data as data_servico
                       FROM avaliacoes a
                       JOIN prestadores pr ON pr.id = a.prestador_id
                       JOIN propostas p ON a.proposta_id = p.id
                       JOIN demandas d ON p.demanda_id = d.id
                       JOIN servicos s ON d.servico_id = s.id
                       WHERE a.empresa_id = ?
                       ORDER BY a.data_avaliacao DESC");
$stmt->execute([$empresa_id]);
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
<h1 class="h3 mb-4 text-gray-800">Avaliações Realizadas</h1>

<?php if (count($avaliacoes) === 0): ?>
    <div class="alert alert-info">Você ainda não realizou nenhuma avaliação.</div>
<?php else: ?>
    <div class="row">
        <?php foreach ($avaliacoes as $a):
            $foto_url = (!empty($a['foto_perfil']) && file_exists($a['foto_perfil']))
                ? $a['foto_perfil'] . '?t=' . time()
                : 'https://placehold.co/80/1cc88a/ffffff?text=' . strtoupper(substr($a['nome_prestador'], 0, 1));
        ?>
            <div class="col-lg-6 mb-4">
                <div class="card shadow h-100">
                     <div class="card-header py-3 d-flex flex-row align-items-center justify-content-between">
                         <h6 class="m-0 font-weight-bold text-primary">
                              <i class="fas fa-user-check"></i> Avaliação para: <?= htmlspecialchars($a['nome_prestador']) ?>
                         </h6>
                         <small class="text-muted"><?= date('d/m/Y H:i', strtotime($a['data_avaliacao'])) ?></small>
                    </div>
                    <div class="card-body d-flex align-items-center">
                        <div class="flex-shrink-0 me-3">
                             <img src="<?= $foto_url ?>" alt="Foto Prestador" class="img-thumbnail rounded-circle" style="width:80px; height:80px; object-fit: cover;">
                        </div>
                        <div class="flex-grow-1">
                            <p class="mb-1">
                                <strong>Serviço:</strong> <?= htmlspecialchars($a['nome_servico']) ?>
                                <span class="text-muted">(em <?= date('d/m/Y', strtotime($a['data_servico'])) ?>)</span>
                            </p>
                            <p class="mb-2">
                                <strong>Sua Nota:</strong> <?= exibirEstrelasAvaliacao($a['nota']) ?>
                                <span class="ms-1">(<?= $a['nota'] ?>/5)</span>
                            </p>
                            <p class="mb-0"><strong>Seu Comentário:</strong></p>
                            <blockquote class="blockquote bg-light p-2 rounded border-start border-4 border-secondary mt-1 mb-0">
                                <p class="mb-0" style="font-size: 0.95em;"><?= nl2br(htmlspecialchars($a['comentario'])) ?></p>
                            </blockquote>
                        </div>
                    </div>
                </div>
            </div>
        <?php endforeach; ?>
    </div>
<?php endif; ?>

<?php include 'footer_empresa.php'; // Inclui o rodapé padrão ?>