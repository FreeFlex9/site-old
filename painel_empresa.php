<?php
require_once 'header_empresa.php'; // Inclui o cabeçalho padrão
require_once 'conexao.php'; // Mantém a conexão se ainda for necessária aqui

$empresa_id = $_SESSION['empresa_id'];

// Contagens - Já estava sendo feito, apenas movido para depois do header
$stmt1 = $pdo->prepare("SELECT COUNT(*) FROM demandas WHERE empresa_id = ? AND status = 'aberta'"); // Contar abertas
$stmt1->execute([$empresa_id]);
$demandas_abertas = $stmt1->fetchColumn();

$stmt2 = $pdo->prepare("SELECT COUNT(*) FROM demandas WHERE empresa_id = ? AND status = 'agendada'"); // Contar agendadas
$stmt2->execute([$empresa_id]);
$servicos_agendados = $stmt2->fetchColumn();

$stmt3 = $pdo->prepare("SELECT COUNT(DISTINCT p.id) FROM propostas p JOIN demandas d ON p.demanda_id = d.id WHERE d.empresa_id = ? AND p.status = 'pendente'"); // Propostas pendentes de ação da empresa
$stmt3->execute([$empresa_id]);
$propostas_pendentes_empresa = $stmt3->fetchColumn();

// Adicionando contagem de propostas aguardando aprovação do admin
$stmt4 = $pdo->prepare("SELECT COUNT(DISTINCT p.id) FROM propostas p JOIN demandas d ON p.demanda_id = d.id WHERE d.empresa_id = ? AND p.status = 'pendente_aprovacao_admin'");
$stmt4->execute([$empresa_id]);
$propostas_aguardando_admin = $stmt4->fetchColumn();

?>
          <!-- Page Heading -->
          <div class="d-sm-flex align-items-center justify-content-between mb-4">
            <h1 class="h3 mb-0 text-gray-800">Painel da Empresa</h1>
             <a href="criar_demanda.php" class="d-none d-sm-inline-block btn btn-sm btn-primary shadow-sm"><i class="fas fa-plus-circle fa-sm text-white-50"></i> Criar Nova Demanda</a>
          </div>

          <!-- Content Row -->
          <div class="row">

            <!-- Demandas Abertas -->
            <div class="col-xl-3 col-md-6 mb-4">
              <a href="minhas_demandas_empresa.php?status=aberta" class="card-link">
                <div class="card border-left-primary shadow h-100 py-2">
                  <div class="card-body">
                    <div class="row no-gutters align-items-center">
                      <div class="col mr-2">
                        <div class="text-xs font-weight-bold text-primary text-uppercase mb-1">Demandas Abertas</div>
                        <div class="h5 mb-0 font-weight-bold text-gray-800"><?= $demandas_abertas ?></div>
                      </div>
                      <div class="col-auto">
                        <i class="fas fa-folder-open fa-2x text-gray-300"></i>
                      </div>
                    </div>
                  </div>
                </div>
              </a>
            </div>

            <!-- Serviços Agendados -->
            <div class="col-xl-3 col-md-6 mb-4">
              <a href="minhas_demandas_empresa.php?status=agendada" class="card-link">
                <div class="card border-left-success shadow h-100 py-2">
                  <div class="card-body">
                    <div class="row no-gutters align-items-center">
                      <div class="col mr-2">
                        <div class="text-xs font-weight-bold text-success text-uppercase mb-1">Serviços Agendados</div>
                        <div class="h5 mb-0 font-weight-bold text-gray-800"><?= $servicos_agendados ?></div>
                      </div>
                      <div class="col-auto">
                        <i class="fas fa-calendar-check fa-2x text-gray-300"></i>
                      </div>
                    </div>
                  </div>
                </div>
              </a>
            </div>

            <!-- Propostas Pendentes (Ação da Empresa) -->
             <div class="col-xl-3 col-md-6 mb-4">
               <a href="ver_propostas.php" class="card-link">
                <div class="card border-left-warning shadow h-100 py-2">
                  <div class="card-body">
                    <div class="row no-gutters align-items-center">
                      <div class="col mr-2">
                        <div class="text-xs font-weight-bold text-warning text-uppercase mb-1">Propostas Pendentes (Sua Ação)</div>
                        <div class="h5 mb-0 font-weight-bold text-gray-800"><?= $propostas_pendentes_empresa ?></div>
                      </div>
                      <div class="col-auto">
                        <i class="fas fa-comments fa-2x text-gray-300"></i>
                      </div>
                    </div>
                  </div>
                </div>
               </a>
            </div>

             <!-- Propostas Aguardando Admin -->
            <div class="col-xl-3 col-md-6 mb-4">
              <a href="minhas_demandas_empresa.php?status=pendente_aprovacao_admin" class="card-link">
                <div class="card border-left-info shadow h-100 py-2">
                  <div class="card-body">
                    <div class="row no-gutters align-items-center">
                      <div class="col mr-2">
                        <div class="text-xs font-weight-bold text-info text-uppercase mb-1">Aguardando Aprovação Admin</div>
                        <div class="h5 mb-0 font-weight-bold text-gray-800"><?= $propostas_aguardando_admin ?></div>
                      </div>
                      <div class="col-auto">
                        <i class="fas fa-user-shield fa-2x text-gray-300"></i>
                      </div>
                    </div>
                  </div>
                </div>
              </a>
            </div>
          </div>

<?php include 'footer_empresa.php'; // Inclui o rodapé padrão ?>