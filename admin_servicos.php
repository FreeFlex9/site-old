<?php
ob_start(); // Adicionado para controle de buffer de saída
require_once 'header_admin.php';
// Session_start, conexao e verificação de admin já estão no header_admin.php

$id_servico_edit = null;
$nome_edit = '';
$valor_hora_edit = '';
$precisa_cnh_edit = 0;
// Para edição, vamos precisar buscar o valor_hora e o valor_repasse para inferir a margem.
// Como a margem não é salva, vamos assumir uma margem padrão ou deixar o admin preencher.
// Para simplificar, na edição, o admin terá que redefinir a margem.

// Ação de Excluir Serviço
if (isset($_GET['acao']) && $_GET['acao'] === 'excluir' && isset($_GET['id'])) {
    $id_excluir = intval($_GET['id']);
    if ($id_excluir > 0) {
        try {
            // Adicionar verificação se o serviço está em uso em demandas antes de excluir (recomendado)
            $stmt_check_demanda = $pdo->prepare("SELECT COUNT(*) FROM demandas WHERE servico_id = ?");
            $stmt_check_demanda->execute([$id_excluir]);
            if ($stmt_check_demanda->fetchColumn() > 0) {
                $_SESSION['msg_erro'] = 'Erro: Este serviço não pode ser excluído pois está sendo utilizado em demandas existentes.';
            } else {
                $stmt = $pdo->prepare("DELETE FROM servicos WHERE id = ?");
                $stmt->execute([$id_excluir]);
                $_SESSION['msg_sucesso'] = 'Serviço excluído com sucesso.';
            }
        } catch (PDOException $e) {
            $_SESSION['msg_erro'] = 'Erro ao excluir serviço: ' . $e->getMessage();
        }
    } else {
        $_SESSION['msg_erro'] = 'ID de serviço inválido para exclusão.';
    }
    header('Location: admin_servicos.php');
    exit;
}

// Ação de Editar Serviço (Carregar dados no formulário)
if (isset($_GET['acao']) && $_GET['acao'] === 'editar' && isset($_GET['id'])) {
    $id_servico_edit = intval($_GET['id']);
    $stmt_edit = $pdo->prepare("SELECT nome, valor_hora, valor_repasse, precisa_cnh FROM servicos WHERE id = ?");
    $stmt_edit->execute([$id_servico_edit]);
    $servico_data = $stmt_edit->fetch(PDO::FETCH_ASSOC);

    if ($servico_data) {
        $nome_edit = $servico_data['nome'];
        $valor_hora_edit = number_format($servico_data['valor_hora'], 2, ',', '.');
        // Como a margem não é salva, o admin deverá reinserir ao editar.
        // O valor_repasse_edit não é usado diretamente no form, mas o cálculo de preview sim.
        $precisa_cnh_edit = $servico_data['precisa_cnh'];
    } else {
        $_SESSION['msg_erro'] = 'Serviço não encontrado para edição.';
        $id_servico_edit = null; // Reseta se não encontrar
    }
}


// Inserir ou Atualizar serviço
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $id_servico_post = isset($_POST['id_servico_edit']) ? intval($_POST['id_servico_edit']) : null;
    $nome = trim($_POST['nome']);
    $valor_hora = floatval(str_replace(',', '.', str_replace('.', '', $_POST['valor_hora']))); // Correctly parse BRL to float
    $precisa_cnh = isset($_POST['precisa_cnh']) ? 1 : 0;
    $margem_tipo = $_POST['margem_tipo'] ?? 'percentual';
    
    $margem_valor_str = $_POST['margem_valor'] ?? '0';
    if ($margem_tipo === 'fixo') {
        $margem_valor = floatval(str_replace(',', '.', str_replace('.', '', $margem_valor_str)));
    } else { // percentual
        $margem_valor = floatval(str_replace(',', '.', $margem_valor_str)); // Percentual pode ter vírgula, mas a formatação JS limita
    }

    $valor_repasse_calculado = 0;

    if ($margem_tipo === 'percentual') {
        $valor_repasse_calculado = $valor_hora - ($valor_hora * ($margem_valor / 100));
    } elseif ($margem_tipo === 'fixo') {
        $valor_repasse_calculado = $valor_hora - $margem_valor;
    }

    if ($valor_repasse_calculado < 0) {
        $valor_repasse_calculado = 0;
    }

    if ($nome && $valor_hora > 0) {
        try {
            if ($id_servico_post) { // Atualizar serviço existente
                $stmt = $pdo->prepare("UPDATE servicos SET nome = ?, valor_hora = ?, valor_repasse = ?, precisa_cnh = ? WHERE id = ?");
                $stmt->execute([$nome, $valor_hora, $valor_repasse_calculado, $precisa_cnh, $id_servico_post]);
                $_SESSION['msg_sucesso'] = 'Serviço atualizado com sucesso.';
            } else { // Inserir novo serviço
                $stmt = $pdo->prepare("INSERT INTO servicos (nome, valor_hora, valor_repasse, precisa_cnh) VALUES (?, ?, ?, ?)");
                $stmt->execute([$nome, $valor_hora, $valor_repasse_calculado, $precisa_cnh]);
                $_SESSION['msg_sucesso'] = 'Serviço cadastrado com sucesso.';
            }
        } catch (PDOException $e) {
            $_SESSION['msg_erro'] = 'Erro ao salvar serviço: ' . $e->getMessage();
        }
    } else {
        $_SESSION['msg_erro'] = 'Nome do serviço e valor por hora são obrigatórios e valor hora deve ser maior que zero.';
    }
    header('Location: admin_servicos.php');
    exit;
}

// Listar serviços
$stmt = $pdo->query("SELECT id, nome, valor_hora, valor_repasse, precisa_cnh FROM servicos ORDER BY nome ASC");
$servicos = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>
        <h3 class="mb-4">Gerenciar Serviços</h3>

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

        <div class="row">
          <div class="col-lg-5">
            <div class="card shadow mb-4">
              <div class="card-header py-3">
                <h6 class="m-0 font-weight-bold text-primary"><?= $id_servico_edit ? 'Editar Serviço' : 'Adicionar Novo Serviço' ?></h6>
              </div>
              <div class="card-body">
                <form method="POST" id="formServico" action="admin_servicos.php">
                  <?php if ($id_servico_edit): ?>
                    <input type="hidden" name="id_servico_edit" value="<?= $id_servico_edit ?>">
                  <?php endif; ?>
                  <div class="mb-3">
                    <label for="nome" class="form-label">Nome do Serviço</label>
                    <input type="text" name="nome" id="nome" class="form-control" value="<?= htmlspecialchars($nome_edit) ?>" required>
                  </div>
                  <div class="mb-3">
                    <label for="valor_hora" class="form-label">Valor/hora (Empresa Paga R$)</label>
                    <input type="text" name="valor_hora" id="valor_hora" class="form-control" placeholder="Ex: 100,00" value="<?= htmlspecialchars($valor_hora_edit) ?>" required oninput="formatarMoeda(this); calcularRepassePreview();">
                  </div>
                  <div class="row mb-3">
                    <div class="col-md-6">
                        <label for="margem_tipo" class="form-label">Tipo Margem FreeFlex</label>
                        <select name="margem_tipo" id="margem_tipo" class="form-select" onchange="calcularRepassePreview()">
                            <option value="percentual" selected>Percentual (%)</option>
                            <option value="fixo">Valor Fixo (R$)</option>
                        </select>
                    </div>
                    <div class="col-md-6">
                        <label for="margem_valor" class="form-label">Margem FreeFlex</label>
                        <input type="text" name="margem_valor" id="margem_valor" class="form-control" placeholder="Ex: 30 ou 25,00" required oninput="formatarMoedaMargem(this); calcularRepassePreview();">
                         <small class="form-text text-muted">Se tipo %: 0-100. Se tipo Fixo: valor em R$.</small>
                    </div>
                  </div>
                  <div class="mb-3">
                    <label class="form-label">Valor Repasse/hora (Prestador Recebe R$)</label>
                    <input type="text" id="valor_repasse_preview" class="form-control bg-light" readonly placeholder="Calculado automaticamente">
                  </div>
                  <div class="form-check mb-3">
                    <input class="form-check-input" type="checkbox" name="precisa_cnh" id="precisa_cnh" <?= $precisa_cnh_edit ? 'checked' : '' ?>>
                    <label class="form-check-label" for="precisa_cnh">Precisa de CNH</label>
                  </div>
                  <button type="submit" class="btn btn-primary">
                      <?= $id_servico_edit ? '<i class="fas fa-save"></i> Salvar Alterações' : '<i class="fas fa-plus"></i> Cadastrar Serviço' ?>
                  </button>
                  <?php if ($id_servico_edit): ?>
                    <a href="admin_servicos.php" class="btn btn-secondary ms-2">Cancelar Edição</a>
                  <?php endif; ?>
                </form>
              </div>
            </div>
          </div>

          <div class="col-lg-7">
            <div class="card shadow mb-4">
              <div class="card-header py-3">
                <h6 class="m-0 font-weight-bold text-primary">Serviços Cadastrados</h6>
              </div>
              <div class="card-body">
                <div class="table-responsive">
                  <table class="table table-bordered" id="dataTableServicos" width="100%" cellspacing="0">
                    <thead>
                      <tr>
                        <th>Nome</th>
                        <th>Valor Empresa (R$/h)</th>
                        <th>Valor Prestador (R$/h)</th>
                        <th>CNH</th>
                        <th>Ações</th>
                      </tr>
                    </thead>
                    <tbody>
                      <?php foreach ($servicos as $s): ?>
                      <tr>
                        <td><?= htmlspecialchars($s['nome']) ?></td>
                        <td><?= number_format($s['valor_hora'], 2, ',', '.') ?></td>
                        <td class="fw-bold"><?= number_format($s['valor_repasse'], 2, ',', '.') ?></td>
                        <td><?= $s['precisa_cnh'] ? 'Sim' : 'Não' ?></td>
                        <td class="text-nowrap">
                          <a href="admin_servicos.php?acao=editar&id=<?= $s['id'] ?>" class="btn btn-sm btn-warning" title="Editar Serviço">
                            <i class="fas fa-edit"></i>
                          </a>
                          <a href="admin_servicos.php?acao=excluir&id=<?= $s['id'] ?>" class="btn btn-sm btn-danger" title="Excluir Serviço" onclick="return confirm('Tem certeza que deseja excluir este serviço? Esta ação não pode ser desfeita e só é permitida se o serviço não estiver em uso.');">
                            <i class="fas fa-trash"></i>
                          </a>
                        </td>
                      </tr>
                      <?php endforeach; ?>
                    </tbody>
                  </table>
                </div>
              </div>
            </div>
          </div>
        </div>

<script>
function formatarMoeda(input) {
    let value = input.value.replace(/\D/g, ""); // 1. Remove tudo que não é dígito

    if (value === "") { // Se estiver vazio, limpa o input
        input.value = "";
        return;
    }

    // 2. Converte para BigInt e depois para string para remover zeros à esquerda (ex: "0050" -> "50")
    //    Mantém "0" se for o caso.
    value = BigInt(value).toString();

    // 3. Formata o valor
    let formattedValue;
    if (value.length === 1) { // Ex: usuário digita 1 -> resultado "0,01"
        formattedValue = "0,0" + value;
    } else if (value.length === 2) { // Ex: usuário digita 12 -> resultado "0,12"
        formattedValue = "0," + value;
    } else { // Ex: 123 -> "1,23"; 123456 -> "1.234,56"
        let reais = value.substring(0, value.length - 2);
        let centavos = value.substring(value.length - 2);
        
        // Adiciona separador de milhar à parte dos reais
        reais = reais.replace(/\B(?=(\d{3})+(?!\d))/g, ".");
        
        formattedValue = reais + "," + centavos;
    }
    input.value = formattedValue;
}


function formatarMoedaMargem(input) {
    const margemTipo = document.getElementById('margem_tipo').value;
    if (margemTipo === 'fixo') {
        formatarMoeda(input); // Usa a nova função
    } else { // percentual
        let valor = input.value.replace(/[^0-9]/g, ''); // Permite apenas números para percentual
        if (valor.length > 0) {
            valor = parseInt(valor);
            if (valor > 100) valor = 100;
            if (valor < 0) valor = 0; 
            input.value = valor;
        } else {
            input.value = '';
        }
    }
}


function calcularRepassePreview() {
    const valorHoraInput = document.getElementById('valor_hora');
    const margemTipoSelect = document.getElementById('margem_tipo');
    const margemValorInput = document.getElementById('margem_valor');
    const valorRepassePreviewInput = document.getElementById('valor_repasse_preview');

    // Remove pontos de milhar e substitui vírgula por ponto para conversão para float
    let valorHoraStr = valorHoraInput.value.replace(/\./g, '').replace(',', '.');
    let valorHora = parseFloat(valorHoraStr);

    let margemValorStr = margemValorInput.value;
     if (margemTipoSelect.value === 'fixo') {
        // Se for fixo, também remove pontos e troca vírgula
        margemValorStr = margemValorInput.value.replace(/\./g, '').replace(',', '.');
    }
    // Para percentual, o valor já deve ser um número (ex: "30") devido a formatarMoedaMargem
    let margemValor = parseFloat(margemValorStr);

    const margemTipo = margemTipoSelect.value;

    if (isNaN(valorHora) || valorHora <= 0 || isNaN(margemValor) || margemValor < 0) {
        valorRepassePreviewInput.value = 'Entradas inválidas';
        return;
    }

    let valorRepasseCalculado = 0;
    if (margemTipo === 'percentual') {
        if (margemValor > 100) margemValor = 100; // Segurança adicional
        valorRepasseCalculado = valorHora - (valorHora * (margemValor / 100));
    } else if (margemTipo === 'fixo') {
        valorRepasseCalculado = valorHora - margemValor;
    }

    if (valorRepasseCalculado < 0) {
        valorRepasseCalculado = 0;
    }

    // Formata para exibição com vírgula e duas casas decimais
    valorRepassePreviewInput.value = "R$ " + valorRepasseCalculado.toFixed(2).replace('.', ',');
}

// Para preencher o preview ao carregar em modo de edição
document.addEventListener('DOMContentLoaded', function() {
    const valorHoraEdit = "<?= htmlspecialchars($valor_hora_edit) ?>";
    if (valorHoraEdit) { 
        <?php
        if ($id_servico_edit && isset($servico_data['valor_hora']) && isset($servico_data['valor_repasse'])) {
            echo "calcularRepassePreview();"; 
        }
        ?>
    }
    document.getElementById('margem_tipo').addEventListener('change', function() {
        document.getElementById('margem_valor').value = ''; 
        // Dispara a formatação da margem_valor, que pode mudar o tipo de input (número ou texto formatado)
        formatarMoedaMargem(document.getElementById('margem_valor')); 
        calcularRepassePreview(); 
    });
});
</script>

<?php
require_once 'footer_admin.php';
ob_end_flush(); // Adicionado para enviar o buffer de saída
?>