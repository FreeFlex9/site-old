<?php
require_once 'header_admin.php';
// Session_start, conexao e verificação de admin já estão no header_admin.php

// Processar ações de aprovação/rejeição de PROPOSTAS
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $proposta_id = intval($_POST['proposta_id'] ?? 0);
    $demanda_id = intval($_POST['demanda_id'] ?? 0); // Precisamos do demanda_id
    $acao = $_POST['acao'] ?? '';

    if ($proposta_id > 0 && $demanda_id > 0) {

        // Busca dados da demanda e prestador para validação
        $stmt_val = $pdo->prepare("SELECT d.data, d.hora_inicio, d.hora_fim, d.descricao, d.empresa_id, d.quantidade_necessaria, d.quantidade_confirmada, p.prestador_id
                                  FROM propostas p
                                  JOIN demandas d ON p.demanda_id = d.id
                                  WHERE p.id = ?");
        $stmt_val->execute([$proposta_id]);
        $validacao_dados = $stmt_val->fetch(PDO::FETCH_ASSOC);

        if (!$validacao_dados) {
            $_SESSION['msg_erro'] = 'Erro: Proposta ou demanda não encontrada para validação.';
            header('Location: admin_demandas.php');
            exit;
        }

        $data_demanda = $validacao_dados['data'];
        $prestador_id_demanda = $validacao_dados['prestador_id'];
        $empresa_id_demanda = $validacao_dados['empresa_id'];
        $descricao_demanda = $validacao_dados['descricao'];
        $qtd_necessaria = $validacao_dados['quantidade_necessaria'];
        $qtd_confirmada_atual = $validacao_dados['quantidade_confirmada'];
        $duracao_demanda_horas = 0;
        try {
            $inicio = new DateTime($validacao_dados['hora_inicio']);
            $fim = new DateTime($validacao_dados['hora_fim']);
            $diff = $fim->diff($inicio);
            $duracao_demanda_horas = $diff->h + ($diff->days * 24); // Duração em horas
        } catch (Exception $e) { /* Ignora erro aqui, validação principal é no total */ }


        if ($acao === 'aprovar') {

            // --- VALIDAÇÃO DE LIMITE DIÁRIO (8h) ---
            $stmt_horas_dia = $pdo->prepare("SELECT IFNULL(SUM(TIME_TO_SEC(TIMEDIFF(hora_fim, hora_inicio))) / 3600, 0) AS total_horas
                                            FROM agendamentos
                                            WHERE prestador_id = ? AND data = ?");
            $stmt_horas_dia->execute([$prestador_id_demanda, $data_demanda]);
            $horas_ja_agendadas = $stmt_horas_dia->fetchColumn();

            if (($horas_ja_agendadas + $duracao_demanda_horas) > 8) {
                 $data_formatada = date('d/m/Y', strtotime($data_demanda));
                 $_SESSION['msg_erro'] = "Erro: Aprovar esta contratação de {$duracao_demanda_horas}h excede o limite de 8 horas diárias para o prestador em {$data_formatada}. Ele já possui " . round($horas_ja_agendadas,1) . "h agendadas.";
                 header('Location: admin_demandas.php');
                 exit;
            }
             // --- FIM VALIDAÇÃO LIMITE ---

            // --- VALIDAÇÃO DE QUANTIDADE ---
            if ($qtd_confirmada_atual >= $qtd_necessaria) {
                 $_SESSION['msg_erro'] = "Erro: A quantidade necessária ($qtd_necessaria) de prestadores para esta demanda já foi confirmada. Não é possível aprovar mais.";
                 header('Location: admin_demandas.php');
                 exit;
            }
            // --- FIM VALIDAÇÃO QUANTIDADE ---

            // --- Processo de Aprovação ---
            try {
                 $pdo->beginTransaction();

                 // 1. Aprova a proposta
                 $pdo->prepare("UPDATE propostas SET status = 'aceita' WHERE id = ?")->execute([$proposta_id]);

                 // 2. Incrementa quantidade confirmada na demanda
                 $nova_qtd_confirmada = $qtd_confirmada_atual + 1;
                 $stmt_update_dem = $pdo->prepare("UPDATE demandas SET quantidade_confirmada = ? WHERE id = ?");
                 $stmt_update_dem->execute([$nova_qtd_confirmada, $demanda_id]);

                 // 3. Verifica se atingiu a quantidade necessária para mudar status da demanda
                 $novo_status_demanda = 'parcialmente_agendada'; // Status intermediário
                 if ($nova_qtd_confirmada >= $qtd_necessaria) {
                     $novo_status_demanda = 'agendada'; // Atingiu a meta!
                     // Rejeita automaticamente outras propostas PENDENTES DE ADMIN para esta demanda
                     $pdo->prepare("UPDATE propostas SET status = 'rejeitada_admin' WHERE demanda_id = ? AND id != ? AND status = 'pendente_aprovacao_admin'")->execute([$demanda_id, $proposta_id]);
                 }
                 $pdo->prepare("UPDATE demandas SET status = ? WHERE id = ?")->execute([$novo_status_demanda, $demanda_id]);


                 // 4. Cria o registro na tabela de agendamentos
                 $origem_agendamento = 'proposta'; // Pode refinar isso se necessário

                 $stmt_agend_insert = $pdo->prepare("INSERT INTO agendamentos (prestador_id, demanda_id, data, hora_inicio, hora_fim, descricao, origem)
                                                    VALUES (?, ?, ?, ?, ?, ?, ?)");
                 $stmt_agend_insert->execute([
                     $prestador_id_demanda,
                     $demanda_id,
                     // $proposta_id, // Removido conforme erro reportado
                     $data_demanda,
                     $validacao_dados['hora_inicio'],
                     $validacao_dados['hora_fim'],
                     $descricao_demanda,
                     $origem_agendamento
                 ]);

                 $pdo->commit();
                 $_SESSION['msg_sucesso'] = 'Contratação aprovada e agendada para este prestador.';
                 if($novo_status_demanda == 'agendada'){
                     $_SESSION['msg_sucesso'] .= ' A quantidade necessária foi atingida e outras propostas pendentes foram rejeitadas.';
                 }

            } catch (PDOException $e) {
                $pdo->rollBack();
                error_log("Erro ao aprovar proposta (Admin): " . $e->getMessage());
                $_SESSION['msg_erro'] = 'Erro no banco de dados ao aprovar a contratação: ' . $e->getMessage();
            }
            // --- Fim Processo Aprovação ---

        } elseif ($acao === 'rejeitar') {
             try {
                 $pdo->beginTransaction();

                 // 1. Rejeita a proposta específica
                 $pdo->prepare("UPDATE propostas SET status = 'rejeitada_admin' WHERE id = ?")->execute([$proposta_id]);

                 // 2. Verifica se a demanda estava PENDENTE DE ADMIN e se não há MAIS NENHUMA proposta pendente de admin
                 //    para talvez reabrir a demanda (voltar para 'aberta').
                 //    Se o status da demanda já era 'parcialmente_agendada', não volta para 'aberta'.
                 if ($validacao_dados['status'] == 'pendente_aprovacao_admin') {
                     $stmt_outras_pendentes = $pdo->prepare("SELECT COUNT(*) FROM propostas WHERE demanda_id = ? AND status = 'pendente_aprovacao_admin'");
                     $stmt_outras_pendentes->execute([$demanda_id]);
                     $outras_pendentes = $stmt_outras_pendentes->fetchColumn();

                     if ($outras_pendentes == 0 && $qtd_confirmada_atual == 0) { // Só reabre se não tiver nenhuma outra pendente E nenhuma confirmada
                         $pdo->prepare("UPDATE demandas SET status = 'aberta' WHERE id = ? AND status = 'pendente_aprovacao_admin'")->execute([$demanda_id]);
                     }
                 }


                 $pdo->commit();
                 $_SESSION['msg_sucesso'] = 'Contratação rejeitada.';

             } catch (PDOException $e) {
                 $pdo->rollBack();
                 error_log("Erro ao rejeitar proposta (Admin): " . $e->getMessage());
                 $_SESSION['msg_erro'] = 'Erro no banco de dados ao rejeitar a contratação: ' . $e->getMessage();
             }
        }
        header('Location: admin_demandas.php');
        exit;
    } else {
         $_SESSION['msg_erro'] = 'Erro: ID da proposta ou demanda inválido.';
         header('Location: admin_demandas.php');
         exit;
    }
}

// Listar propostas pendentes de aprovação (status='pendente_aprovacao_admin')
$stmt = $pdo->prepare("SELECT
                           p.id as proposta_id, p.mensagem, p.valor_total,
                           d.id as demanda_id, d.data, d.hora_inicio, d.hora_fim, d.local, d.descricao,
                           d.quantidade_necessaria, d.quantidade_confirmada, /* Adiciona quantidades */
                           e.nome_fantasia as empresa_nome,
                           pr.nome as prestador_nome, pr.email as prestador_email,
                           s.nome AS nome_servico,
                           CASE WHEN d.criado_em = p.enviado_em AND d.status = 'pendente_aprovacao_admin' THEN 1 ELSE 0 END as is_contratacao_direta
                       FROM propostas p
                       JOIN demandas d ON p.demanda_id = d.id
                       JOIN empresas e ON d.empresa_id = e.id
                       JOIN prestadores pr ON p.prestador_id = pr.id
                       JOIN servicos s ON d.servico_id = s.id
                       WHERE p.status = 'pendente_aprovacao_admin'
                       ORDER BY d.data ASC, p.enviado_em ASC"); // Ordena por data da demanda primeiro
$stmt->execute();
$propostas_pendentes = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>
        <h3 class="mb-4">Aprovar Contratações Pendentes</h3>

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
            <h6 class="m-0 font-weight-bold text-primary">Propostas Aguardando Aprovação</h6>
          </div>
          <div class="card-body">
            <?php if (count($propostas_pendentes) === 0): ?>
              <div class="alert alert-info">Nenhuma proposta pendente de aprovação no momento.</div>
            <?php else: ?>
              <div class="table-responsive">
                <table class="table table-bordered" id="dataTable" width="100%" cellspacing="0">
                  <thead>
                    <tr>
                      <th>Demanda (Vagas)</th>
                      <th>Empresa</th>
                      <th>Prestador</th>
                      <th>Serviço</th>
                      <th>Data / Hora</th>
                      <th>Valor (R$)</th>
                      <th>Mensagem</th>
                      <th>Ações</th>
                    </tr>
                  </thead>
                  <tbody>
                    <?php foreach ($propostas_pendentes as $p): ?>
                    <tr>
                       <td>
                           <a href="#" title="Demanda ID: <?= $p['demanda_id'] ?>"><?= $p['demanda_id'] ?></a>
                           <br>
                           <span class="badge bg-secondary" title="Confirmados / Necessários">
                               <?= $p['quantidade_confirmada'] ?> / <?= $p['quantidade_necessaria'] ?>
                           </span>
                           <br>
                            <?php if ($p['is_contratacao_direta']): ?>
                               <span class="badge bg-info text-dark mt-1" title="Iniciada pela Empresa"><i class="fas fa-user-tie"></i> Direta</span>
                           <?php else: ?>
                               <span class="badge bg-light text-dark border mt-1" title="Iniciada pelo Prestador"><i class="fas fa-user-cog"></i> Proposta</span>
                           <?php endif; ?>
                       </td>
                      <td><?= htmlspecialchars($p['empresa_nome']) ?></td>
                      <td>
                          <?= htmlspecialchars($p['prestador_nome']) ?><br>
                          <small><?= htmlspecialchars($p['prestador_email']) ?></small>
                       </td>
                      <td><?= htmlspecialchars($p['nome_servico']) ?></td>
                      <td><?= date("d/m/Y", strtotime($p['data'])) ?><br><small><?= substr($p['hora_inicio'], 0, 5) ?>-<?= substr($p['hora_fim'], 0, 5) ?></small></td>
                      <td><?= number_format($p['valor_total'], 2, ',', '.') ?></td>
                      <td>
                          <small style="display: block; max-height: 60px; overflow-y: auto;" title="<?= htmlspecialchars($p['mensagem']) ?>">
                              <?= nl2br(htmlspecialchars($p['mensagem'])) ?>
                          </small>
                       </td>
                      <td class="text-nowrap">
                        <?php
                          // Verifica se AINDA HÁ VAGAS antes de mostrar botão aprovar
                          $ainda_ha_vagas = ($p['quantidade_confirmada'] < $p['quantidade_necessaria']);
                        ?>
                        <?php if ($ainda_ha_vagas): ?>
                            <form method="POST" class="d-inline-block me-1" onsubmit="return confirm('Tem certeza que deseja APROVAR esta contratação? Se for a última vaga, outras propostas pendentes serão rejeitadas.')">
                              <input type="hidden" name="proposta_id" value="<?= $p['proposta_id'] ?>">
                              <input type="hidden" name="demanda_id" value="<?= $p['demanda_id'] ?>">
                              <input type="hidden" name="acao" value="aprovar">
                              <button type="submit" class="btn btn-sm btn-success" title="Aprovar Contratação">
                                <i class="fas fa-check"></i> Aprovar
                              </button>
                            </form>
                        <?php else: ?>
                             <span class="badge bg-warning text-dark" title="A quantidade necessária para esta demanda já foi atingida.">Vagas Preenchidas</span>
                        <?php endif; ?>

                        <form method="POST" class="d-inline-block mt-1" onsubmit="return confirm('Tem certeza que deseja REJEITAR esta contratação?')">
                           <input type="hidden" name="proposta_id" value="<?= $p['proposta_id'] ?>">
                           <input type="hidden" name="demanda_id" value="<?= $p['demanda_id'] ?>">
                          <input type="hidden" name="acao" value="rejeitar">
                          <button type="submit" class="btn btn-sm btn-danger" title="Rejeitar Contratação">
                            <i class="fas fa-times"></i> Rejeitar
                          </button>
                        </form>
                      </td>
                    </tr>
                    <?php endforeach; ?>
                  </tbody>
                </table>
              </div>
            <?php endif; ?>
          </div>
        </div>
<?php require_once 'footer_admin.php'; ?>