<?php

ob_start();
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

require_once 'header_admin.php';
// Session_start, conexao e verificação de admin já estão no header_admin.php
 
// Processar ações de aprovação/rejeição
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['prestador_id']) && isset($_POST['acao'])) {
    $prestador_id_acao = intval($_POST['prestador_id']);
    $acao = $_POST['acao'];
    $motivo = trim($_POST['motivo_rejeicao'] ?? '');
 
    // Busca dados do prestador para validação dos documentos obrigatórios antes de aprovar
    $stmt_check_docs = $pdo->prepare("SELECT possui_cnh, cnh_digital, cnpj_mei, cnh_frente_path, cnh_verso_path, rg_frente_path, rg_verso_path, ccmei_path FROM prestadores WHERE id = ?");
    $stmt_check_docs->execute([$prestador_id_acao]);
    $docs_prestador = $stmt_check_docs->fetch(PDO::FETCH_ASSOC);
    $erro_docs = '';
 
    if ($acao === 'aprovar') {
        if ($docs_prestador) {
            if ($docs_prestador['possui_cnh']) {
                $cnhDig = !empty($docs_prestador['cnh_digital']);
                if ($cnhDig) {
                    if (empty($docs_prestador['cnh_frente_path']) || !file_exists($docs_prestador['cnh_frente_path'])) {
                        $erro_docs = "CNH digital: arquivo único não enviado ou inválido.";
                    }
                } elseif (empty($docs_prestador['cnh_frente_path']) || !file_exists($docs_prestador['cnh_frente_path']) || empty($docs_prestador['cnh_verso_path']) || !file_exists($docs_prestador['cnh_verso_path'])) {
                    $erro_docs = "CNH (frente e verso) não enviada ou inválida.";
                }
            } else { 
                 if (empty($docs_prestador['rg_frente_path']) || !file_exists($docs_prestador['rg_frente_path']) || empty($docs_prestador['rg_verso_path']) || !file_exists($docs_prestador['rg_verso_path'])) {
                    $erro_docs = "Se não possui CNH, RG (frente e verso) é obrigatório e não foi enviado ou é inválido.";
                 }
            }
            if (!empty($docs_prestador['cnpj_mei']) && (empty($docs_prestador['ccmei_path']) || !file_exists($docs_prestador['ccmei_path']))) {
                 $erro_docs .= (empty($erro_docs) ? '' : ' ') . "CCMEI não enviado ou inválido para MEI.";
            }
        } else {
            $erro_docs = "Dados do prestador não encontrados para validação.";
        }
 
 
        if (!empty($erro_docs)) {
             $_SESSION['msg_erro'] = "Não é possível aprovar: " . $erro_docs;
        } else {
            $stmt = $pdo->prepare("UPDATE prestadores SET status_aprovacao = 'aprovado', motivo_rejeicao = NULL WHERE id = ? AND status_aprovacao = 'pendente'");
            if ($stmt->execute([$prestador_id_acao])) {
                $_SESSION['msg_sucesso'] = "Prestador ID $prestador_id_acao aprovado com sucesso!";
            } else {
                $_SESSION['msg_erro'] = "Erro ao aprovar prestador.";
            }
        }
    } elseif ($acao === 'rejeitar') {
        if (empty($motivo)) {
            $_SESSION['msg_erro'] = "O motivo da rejeição é obrigatório.";
        } else {
            $stmt = $pdo->prepare("UPDATE prestadores SET status_aprovacao = 'rejeitado', motivo_rejeicao = ? WHERE id = ? AND status_aprovacao = 'pendente'");
            if ($stmt->execute([$motivo, $prestador_id_acao])) {
                $_SESSION['msg_sucesso'] = "Prestador ID $prestador_id_acao rejeitado.";
            } else {
                 $_SESSION['msg_erro'] = "Erro ao rejeitar prestador.";
            }
        }
    }
    header('Location: admin_aprovacoes_prestadores.php');
    exit;
}
 
// Listar prestadores pendentes
// Adicionado p.rg_frente_path e p.rg_verso_path à query principal
$stmt_sql = "SELECT p.id, p.nome, p.cpf, p.email, p.telefone, p.possui_cnh, p.cnh_digital, p.numero_cnh, p.cnpj_mei, 
                    p.cnh_frente_path, p.cnh_verso_path, p.rg_frente_path, p.rg_verso_path, p.ccmei_path, p.foto_perfil,
                    p.data_cadastro,
                    GROUP_CONCAT(CONCAT(pd.nome_arquivo, '::', pd.caminho_arquivo) SEPARATOR '||') as outros_documentos_str
             FROM prestadores p
             LEFT JOIN prestador_documentos pd ON p.id = pd.prestador_id
             WHERE p.status_aprovacao = 'pendente' 
             GROUP BY p.id
             ORDER BY p.data_cadastro ASC";
$stmt = $pdo->query($stmt_sql);
$prestadores_pendentes = $stmt->fetchAll(PDO::FETCH_ASSOC);
 
?>
        <h3 class="mb-4">Aprovar Cadastros de Prestadores</h3>
 
        <?php if (!empty($_SESSION['msg_sucesso'])): ?>
          <div class="alert alert-success alert-dismissible fade show" role="alert">
            <?= htmlspecialchars($_SESSION['msg_sucesso']) ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
          </div>
          <?php unset($_SESSION['msg_sucesso']); ?>
        <?php endif; ?>
         <?php if (!empty($_SESSION['msg_erro'])): ?>
          <div class="alert alert-danger alert-dismissible fade show" role="alert">
            <?= htmlspecialchars($_SESSION['msg_erro']) ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
          </div>
          <?php unset($_SESSION['msg_erro']); ?>
        <?php endif; ?>
 
        <div class="card shadow mb-4">
          <div class="card-header py-3">
            <h6 class="m-0 font-weight-bold text-primary">Prestadores Pendentes de Aprovação</h6>
          </div>
          <div class="card-body">
            <?php if (empty($prestadores_pendentes)): ?>
              <div class="alert alert-info">Nenhum prestador pendente de aprovação no momento.</div>
            <?php else: ?>
              <div class="table-responsive">
                <table class="table table-bordered" id="dataTablePrestadores" width="100%" cellspacing="0">
                  <thead>
                    <tr>
                      <th>ID/Foto</th>
                      <th>Nome</th>
                      <th>Contato</th>
                      <th>Docs Ident.</th>
                      <th>MEI</th>
                      <th>Outros Docs</th>
                      <th>Cadastro</th>
                      <th>Ações</th>
                    </tr>
                  </thead>
                  <tbody>
                    <?php foreach ($prestadores_pendentes as $pres): 
                        $foto_url = (!empty($pres['foto_perfil']) && file_exists($pres['foto_perfil'])) ? $pres['foto_perfil'] .'?t='. time() : 'https://placehold.co/50/1cc88a/ffffff?text=' . substr($pres['nome'], 0, 1);
                        $outros_docs_prestador = [];
                        if (!empty($pres['outros_documentos_str'])) {
                            $docs_pairs = explode('||', $pres['outros_documentos_str']);
                            foreach ($docs_pairs as $pair) {
                                list($nome_arquivo, $caminho_arquivo) = explode('::', $pair, 2);
                                $outros_docs_prestador[] = ['nome' => $nome_arquivo, 'path' => $caminho_arquivo];
                            }
                        }
                        $docs_ok_para_aprovar = false;
                        if ($pres['possui_cnh']) {
                           if (!empty($pres['cnh_digital'])) {
                               if (!empty($pres['cnh_frente_path']) && file_exists($pres['cnh_frente_path'])) $docs_ok_para_aprovar = true;
                           } elseif (!empty($pres['cnh_frente_path']) && file_exists($pres['cnh_frente_path']) && !empty($pres['cnh_verso_path']) && file_exists($pres['cnh_verso_path'])) {
                               $docs_ok_para_aprovar = true;
                           }
                        } else { 
                           if (!empty($pres['rg_frente_path']) && file_exists($pres['rg_frente_path']) && !empty($pres['rg_verso_path']) && file_exists($pres['rg_verso_path'])) $docs_ok_para_aprovar = true;
                           else $docs_ok_para_aprovar = false; 
                        }
                        if (!empty($pres['cnpj_mei']) && (empty($pres['ccmei_path']) || !file_exists($pres['ccmei_path']))) {
                           $docs_ok_para_aprovar = false; 
                        }
 
                    ?>
                    <tr>
                      <td><?= $pres['id'] ?><br><img src="<?= $foto_url ?>" class="img-thumbnail" style="width:50px; height:50px; object-fit:cover;"></td>
                      <td><?= htmlspecialchars($pres['nome']) ?></td>
                      <td><?= htmlspecialchars($pres['email'] ?? '') ?><br><?= htmlspecialchars($pres['telefone'] ?? '') ?></td>
                      <td>
                        <?php if($pres['possui_cnh']): ?>
                            CNH<?= !empty($pres['cnh_digital']) ? ' <span class="badge bg-secondary">digital</span>' : '' ?>:
                            <?php if (!empty($pres['cnh_frente_path']) && file_exists($pres['cnh_frente_path'])): ?>
                              <a href="<?= htmlspecialchars($pres['cnh_frente_path']) ?>" target="_blank" class="badge bg-info text-dark"><?= !empty($pres['cnh_digital']) ? 'Arquivo' : 'Frente' ?></a>
                            <?php else: ?> <span class="badge bg-danger"><?= !empty($pres['cnh_digital']) ? 'ARQ. PEND.' : 'FRENTE PEND.' ?></span> <?php endif; ?>
                            <?php if (empty($pres['cnh_digital'])): ?>
                            <?php if (!empty($pres['cnh_verso_path']) && file_exists($pres['cnh_verso_path'])): ?>
                              <a href="<?= htmlspecialchars($pres['cnh_verso_path']) ?>" target="_blank" class="badge bg-info text-dark">Verso</a>
                            <?php else: ?> <span class="badge bg-danger">VERSO PEND.</span> <?php endif; ?>
                            <?php endif; ?><br>
                            <small>Nº: <?= htmlspecialchars($pres['numero_cnh'] ?: 'N/I') ?></small>
                        <?php else: ?>
                             RG:
                            <?php if (!empty($pres['rg_frente_path']) && file_exists($pres['rg_frente_path'])): ?>
                              <a href="<?= htmlspecialchars($pres['rg_frente_path']) ?>" target="_blank" class="badge bg-primary text-white">Frente</a>
                            <?php else: ?> <span class="badge bg-danger">RG FRENTE PEND.</span> <?php endif; ?>
                            <?php if (!empty($pres['rg_verso_path']) && file_exists($pres['rg_verso_path'])): ?>
                              <a href="<?= htmlspecialchars($pres['rg_verso_path']) ?>" target="_blank" class="badge bg-primary text-white">Verso</a>
                            <?php else: ?> <span class="badge bg-danger">RG VERSO PEND.</span> <?php endif; ?>
                        <?php endif; ?>
                      </td>
                      <td>
                        <?php if(!empty($pres['cnpj_mei'])): ?>
                            CNPJ: <?= htmlspecialchars($pres['cnpj_mei']) ?><br>
                            CCMEI: 
                            <?php if (!empty($pres['ccmei_path']) && file_exists($pres['ccmei_path'])): ?>
                              <a href="<?= htmlspecialchars($pres['ccmei_path']) ?>" target="_blank" class="badge bg-success">Ver</a>
                            <?php else: ?> <span class="badge bg-danger">PENDENTE</span> <?php endif; ?>
                        <?php else: echo "-"; endif; ?>
                      </td>
                      <td>
                        <?php if(!empty($outros_docs_prestador)): ?>
                            <?php foreach($outros_docs_prestador as $idx => $doc): ?>
                                <a href="<?= htmlspecialchars($doc['path']) ?>" target="_blank" class="badge bg-secondary mb-1 d-inline-block text-truncate" style="max-width: 150px;" title="<?= htmlspecialchars($doc['nome']) ?>"><i class="fas fa-paperclip"></i> <?= htmlspecialchars($doc['nome']) ?></a>
                                <?= ($idx < count($outros_docs_prestador) -1) ? '<br>' : '' ?>
                            <?php endforeach; ?>
                        <?php else: echo "-"; endif; ?>
                      </td>
                      <td><?= date('d/m/Y H:i', strtotime($pres['data_cadastro'])) ?></td>
                      <td class="text-nowrap">
                        <form method="POST" class="d-inline-block me-1" onsubmit="return confirmAcao('aprovar', <?= $pres['id'] ?>)">
                          <input type="hidden" name="prestador_id" value="<?= $pres['id'] ?>">
                          <input type="hidden" name="acao" value="aprovar">
                          <button type="submit" class="btn btn-sm btn-success" title="Aprovar Cadastro" <?= !$docs_ok_para_aprovar ? 'disabled' : '' ?>>
                            <i class="fas fa-check"></i> Aprovar
                          </button>
                        </form>
                        <button type="button" class="btn btn-sm btn-danger" title="Rejeitar Cadastro" data-bs-toggle="modal" data-bs-target="#rejeitarModalPrestador<?= $pres['id'] ?>">
                            <i class="fas fa-times"></i> Rejeitar
                        </button>
                        <a href="exportar_ficha_prestador.php?id=<?= $pres['id'] ?>" class="btn btn-sm btn-info mt-1" title="Exportar Ficha Completa (PDF + Docs)" target="_blank" style="display: inline-block; width: auto;">
                            <i class="fas fa-file-archive"></i> Ficha
                        </a>
 
                        <!-- Modal de Rejeição -->
                        <div class="modal fade" id="rejeitarModalPrestador<?= $pres['id'] ?>" tabindex="-1" aria-labelledby="rejeitarModalLabel<?= $pres['id'] ?>" aria-hidden="true">
                          <div class="modal-dialog">
                            <form method="POST" onsubmit="return confirmAcao('rejeitar', <?= $pres['id'] ?>)">
                              <div class="modal-content">
                                <div class="modal-header">
                                  <h5 class="modal-title" id="rejeitarModalLabel<?= $pres['id'] ?>">Rejeitar Prestador: <?= htmlspecialchars($pres['nome']) ?></h5>
                                  <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                                </div>
                                <div class="modal-body">
                                  <input type="hidden" name="prestador_id" value="<?= $pres['id'] ?>">
                                  <input type="hidden" name="acao" value="rejeitar">
                                  <div class="mb-3">
                                    <label for="motivo_rejeicao<?= $pres['id'] ?>" class="form-label">Motivo da Rejeição <span class="text-danger">*</span></label>
                                    <textarea name="motivo_rejeicao" id="motivo_rejeicao<?= $pres['id'] ?>" class="form-control" rows="3" required placeholder="Descreva o motivo para o prestador..."></textarea>
                                  </div>
                                </div>
                                <div class="modal-footer">
                                  <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancelar</button>
                                  <button type="submit" class="btn btn-danger">Confirmar Rejeição</button>
                                </div>
                              </div>
                            </form>
                          </div>
                        </div>
                      </td>
                    </tr>
                    <?php endforeach; ?>
                  </tbody>
                </table>
              </div>
            <?php endif; ?>
          </div>
        </div>
<script>
    function confirmAcao(acao, id) {
        if (acao === 'aprovar') {
            return confirm(`Tem certeza que deseja APROVAR o prestador ID ${id}? Verifique se todos os documentos obrigatórios foram enviados.`);
        } else if (acao === 'rejeitar') {
            const motivo = document.getElementById(`motivo_rejeicao${id}`).value;
            if (!motivo.trim()) {
                alert("O motivo da rejeição é obrigatório.");
                return false;
            }
            return confirm(`Tem certeza que deseja REJEITAR o prestador ID ${id} com o motivo informado?`);
        }
        return true;
    }
</script>
<?php require_once 'footer_admin.php';

ob_end_flush();
 ?>