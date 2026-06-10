<?php

ob_start();

ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

require_once 'header_admin.php';
// Session_start, conexao e verificação de admin já estão no header_admin.php

// Processar ações de aprovação/rejeição
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['empresa_id']) && isset($_POST['acao'])) {
    $empresa_id_acao = intval($_POST['empresa_id']);
    $acao = $_POST['acao'];
    $motivo = trim($_POST['motivo_rejeicao'] ?? '');

    if ($acao === 'aprovar') {
        $stmt = $pdo->prepare("UPDATE empresas SET status_aprovacao = 'aprovado', motivo_rejeicao = NULL WHERE id = ? AND status_aprovacao = 'pendente'");
        if ($stmt->execute([$empresa_id_acao])) {
            $_SESSION['msg_sucesso'] = "Empresa ID $empresa_id_acao aprovada com sucesso!";
        } else {
            $_SESSION['msg_erro'] = "Erro ao aprovar empresa.";
        }
    } elseif ($acao === 'rejeitar') {
        if (empty($motivo)) {
            $_SESSION['msg_erro'] = "O motivo da rejeição é obrigatório.";
        } else {
            $stmt = $pdo->prepare("UPDATE empresas SET status_aprovacao = 'rejeitado', motivo_rejeicao = ? WHERE id = ? AND status_aprovacao = 'pendente'");
            if ($stmt->execute([$motivo, $empresa_id_acao])) {
                $_SESSION['msg_sucesso'] = "Empresa ID $empresa_id_acao rejeitada.";
            } else {
                 $_SESSION['msg_erro'] = "Erro ao rejeitar empresa.";
            }
        }
    }
    header('Location: admin_aprovacoes_empresas.php');
    exit;
}


// Listar empresas pendentes
$stmt = $pdo->query("SELECT id, nome_fantasia, cnpj, email, telefone, cartao_cnpj_path, data_cadastro 
                     FROM empresas 
                     WHERE status_aprovacao = 'pendente' 
                     ORDER BY data_cadastro ASC");
$empresas_pendentes = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>
        <h3 class="mb-4">Aprovar Cadastros de Empresas</h3>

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
            <h6 class="m-0 font-weight-bold text-primary">Empresas Pendentes de Aprovação</h6>
          </div>
          <div class="card-body">
            <?php if (empty($empresas_pendentes)): ?>
              <div class="alert alert-info">Nenhuma empresa pendente de aprovação no momento.</div>
            <?php else: ?>
              <div class="table-responsive">
                <table class="table table-bordered" id="dataTableEmpresas" width="100%" cellspacing="0">
                  <thead>
                    <tr>
                      <th>ID</th>
                      <th>Nome Fantasia</th>
                      <th>CNPJ</th>
                      <th>Email</th>
                      <th>Telefone</th>
                      <th>Cartão CNPJ</th>
                      <th>Data Cadastro</th>
                      <th>Ações</th>
                    </tr>
                  </thead>
                  <tbody>
                    <?php foreach ($empresas_pendentes as $emp): ?>
  <tr>
  <td><?= $emp['id'] ?></td>
  <td><?= htmlspecialchars($emp['nome_fantasia'] ?? '') ?></td>
  <td><?= htmlspecialchars($emp['cnpj'] ?? '') ?></td>
  <td><?= htmlspecialchars($emp['email'] ?? '') ?></td>
  <td><?= htmlspecialchars($emp['telefone'] ?? '') ?></td>
  <td>
    <?php if (!empty($emp['cartao_cnpj_path']) && file_exists($emp['cartao_cnpj_path'])): ?>
      <a href="<?= htmlspecialchars($emp['cartao_cnpj_path']) ?>" target="_blank" class="btn btn-sm btn-outline-info">
        <i class="fas fa-file-alt"></i> Ver
      </a>
    <?php else: ?>
      <span class="badge bg-warning text-dark">Não Enviado</span>
    <?php endif; ?>
  </td>
  <td><?= date('d/m/Y H:i', strtotime($emp['data_cadastro'])) ?></td>
  <td class="text-nowrap">
                        <form method="POST" class="d-inline-block me-1" onsubmit="return confirmAcao('aprovar', <?= $emp['id'] ?>)">
                          <input type="hidden" name="empresa_id" value="<?= $emp['id'] ?>">
                          <input type="hidden" name="acao" value="aprovar">
                          <button type="submit" class="btn btn-sm btn-success" title="Aprovar Cadastro" <?= (empty($emp['cartao_cnpj_path']) || !file_exists($emp['cartao_cnpj_path'])) ? 'disabled' : '' ?>>
                            <i class="fas fa-check"></i> Aprovar
                          </button>
                        </form>
                        <button type="button" class="btn btn-sm btn-danger" title="Rejeitar Cadastro" data-bs-toggle="modal" data-bs-target="#rejeitarModalEmpresa<?= $emp['id'] ?>">
                            <i class="fas fa-times"></i> Rejeitar
                        </button>

                        <!-- Modal de Rejeição -->
                        <div class="modal fade" id="rejeitarModalEmpresa<?= $emp['id'] ?>" tabindex="-1" aria-labelledby="rejeitarModalLabel<?= $emp['id'] ?>" aria-hidden="true">
                          <div class="modal-dialog">
                            <form method="POST" onsubmit="return confirmAcao('rejeitar', <?= $emp['id'] ?>)">
                              <div class="modal-content">
                                <div class="modal-header">
                                  <h5 class="modal-title" id="rejeitarModalLabel<?= $emp['id'] ?>">Rejeitar Empresa: <?= htmlspecialchars($emp['nome_fantasia']) ?></h5>
                                  <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                                </div>
                                <div class="modal-body">
                                  <input type="hidden" name="empresa_id" value="<?= $emp['id'] ?>">
                                  <input type="hidden" name="acao" value="rejeitar">
                                  <div class="mb-3">
                                    <label for="motivo_rejeicao<?= $emp['id'] ?>" class="form-label">Motivo da Rejeição <span class="text-danger">*</span></label>
                                    <textarea name="motivo_rejeicao" id="motivo_rejeicao<?= $emp['id'] ?>" class="form-control" rows="3" required placeholder="Descreva o motivo para a empresa..."></textarea>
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
            return confirm(`Tem certeza que deseja APROVAR a empresa ID ${id}?`);
        } else if (acao === 'rejeitar') {
            // A confirmação já está no modal, mas pode adicionar uma aqui se o modal for pulado
            const motivo = document.getElementById(`motivo_rejeicao${id}`).value;
            if (!motivo.trim()) {
                alert("O motivo da rejeição é obrigatório.");
                return false;
            }
            return confirm(`Tem certeza que deseja REJEITAR a empresa ID ${id} com o motivo informado?`);
        }
        return true;
    }
</script>
<?php require_once 'footer_admin.php'; 
ob_end_flush();


?>