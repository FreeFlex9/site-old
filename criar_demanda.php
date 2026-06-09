<?php
require_once 'header_empresa.php'; // Inclui o cabeçalho padrão
// A conexão já está no header

// consulta os serviços disponíveis
$servicos = $pdo->query("SELECT id, nome, valor_hora, valor_repasse FROM servicos ORDER BY nome ASC")->fetchAll(PDO::FETCH_ASSOC);

// Busca dados da empresa logada para preencher o endereço
$stmt_empresa = $pdo->prepare("SELECT cep, endereco, numero, complemento, bairro, cidade, estado FROM empresas WHERE id = ?");
$stmt_empresa->execute([$_SESSION['empresa_id']]);
$empresa_dados = $stmt_empresa->fetch(PDO::FETCH_ASSOC);
$endereco_empresa_completo = ($empresa_dados && !empty($empresa_dados['cep']) && !empty($empresa_dados['endereco']) && !empty($empresa_dados['numero']) && !empty($empresa_dados['bairro']) && !empty($empresa_dados['cidade']) && !empty($empresa_dados['estado'])); // Verifica se tem endereço cadastrado COMPLETO

?>
<!-- Page Heading -->
<h1 class="h3 mb-4 text-gray-800">Criar Nova Demanda</h1>

<?php if (isset($_SESSION['erro_demanda'])): ?>
    <div class="alert alert-danger alert-dismissible fade show" role="alert">
        <?= htmlspecialchars($_SESSION['erro_demanda']) ?>
        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
    </div>
    <?php unset($_SESSION['erro_demanda']); ?>
<?php endif; ?>


<div class="card shadow mb-4">
    <div class="card-header py-3">
        <h6 class="m-0 font-weight-bold text-primary">Detalhes da Demanda</h6>
    </div>
    <div class="card-body">
        <form action="processa_criar_demanda.php" method="POST" id="formCriarDemanda">
            <div class="row mb-3">
                 <div class="col-md-8">
                     <label for="servico_id" class="form-label">Tipo de Serviço <span class="text-danger">*</span></label>
                     <select name="servico_id" id="servico_id" class="form-select" required onchange="calcularValorTotalDemanda()">
                         <option value="">Selecione...</option>
                         <?php foreach ($servicos as $s): ?>
                             <option value="<?= $s['id'] ?>" data-valor-hora="<?= $s['valor_hora'] ?>">
                                 <?= htmlspecialchars($s['nome']) ?> - R$ <?= number_format($s['valor_hora'], 2, ',', '.') ?>/h (Valor por Prestador) <!-- Label ajustado -->
                             </option>
                         <?php endforeach; ?>
                     </select>
                     <small class="form-text text-muted">Este é o valor que será pago por hora para CADA prestador.</small>
                 </div>
                 <div class="col-md-4">
                     <label for="quantidade_necessaria" class="form-label">Nº de Prestadores <span class="text-danger">*</span></label>
                     <input type="number" name="quantidade_necessaria" id="quantidade_necessaria" class="form-control" value="1" min="1" required onchange="calcularValorTotalDemanda()">
                     <small class="form-text text-muted">Quantos prestadores são necessários.</small>
                 </div>
            </div>


            <div class="row mb-3">
                <div class="col-md-4">
                    <label class="form-label">Data <span class="text-danger">*</span></label>
                    <input type="date" name="data" class="form-control" min="<?= date('Y-m-d') ?>" required>
                </div>
                <div class="col-md-4">
                    <label class="form-label">Hora Início <span class="text-danger">*</span></label>
                    <select name="hora_inicio" id="hora_inicio" class="form-select" required onchange="calcularValorTotalDemanda()">
                        <option value="">Selecione...</option>
                        <?php
                            // Gerar opções de 30 em 30 min (ex: 08:00 a 18:00)
                            $start = strtotime('08:00');
                            $end = strtotime('18:00');
                            while($start <= $end){
                                $time_option = date('H:i', $start);
                                echo "<option value=\"$time_option\">$time_option</option>";
                                $start = strtotime('+30 minutes', $start);
                            }
                        ?>
                    </select>
                </div>
                 <div class="col-md-4">
                    <label class="form-label">Duração <span class="text-danger">*</span></label>
                     <select name="duracao" id="duracao" class="form-select" required onchange="calcularValorTotalDemanda()">
                        <option value="">Selecione...</option>
                        <option value="4">4 horas</option>
                        <option value="6">6 horas</option>
                        <option value="8">8 horas</option>
                    </select>
                </div>
            </div>

             <hr>
             <h6 class="text-primary mb-3">Local de Realização <span class="text-danger">*</span></h6>

             <div class="form-check mb-3">
                <input class="form-check-input" type="checkbox" id="usar_endereco_empresa" onchange="preencherEnderecoEmpresa()" <?= $endereco_empresa_completo ? '' : 'disabled' ?>>
                <label class="form-check-label" for="usar_endereco_empresa">
                    Usar endereço da empresa cadastrado
                </label>
                <?php if (!$endereco_empresa_completo): ?>
                    <small class="text-danger d-block">Você precisa cadastrar o endereço completo no <a href="perfil_empresa.php">perfil da empresa</a> para usar esta opção.</small>
                <?php endif; ?>
            </div>

             <div class="row">
                <div class="col-md-4 mb-3">
                    <label for="cep_demanda" class="form-label">CEP <span class="text-danger">*</span></label>
                    <input type="text" class="form-control" id="cep_demanda" name="cep" maxlength="9" required onblur="buscarCepDemanda()">
                    <span id="loading-cep-demanda" class="loading-cep">Buscando...</span>
                    <span id="msg-cep-demanda" class="text-danger small"></span>
                </div>
                 <div class="col-md-8 mb-3">
                    <label for="endereco_demanda" class="form-label">Endereço (Rua/Av.) <span class="text-danger">*</span></label>
                    <input type="text" class="form-control" id="endereco_demanda" name="endereco" required>
                </div>
            </div>
            <div class="row">
                <div class="col-md-4 mb-3">
                    <label for="numero_demanda" class="form-label">Número <span class="text-danger">*</span></label>
                    <input type="text" class="form-control" id="numero_demanda" name="numero" required inputmode="numeric" pattern="[0-9]*">
                </div>
                 <div class="col-md-4 mb-3">
                    <label for="complemento_demanda" class="form-label">Complemento</label>
                    <input type="text" class="form-control" id="complemento_demanda" name="complemento">
                </div>
                <div class="col-md-4 mb-3">
                    <label for="bairro_demanda" class="form-label">Bairro <span class="text-danger">*</span></label>
                    <input type="text" class="form-control" id="bairro_demanda" name="bairro" required>
                </div>
            </div>
             <div class="row">
                <div class="col-md-8 mb-3">
                    <label for="cidade_demanda" class="form-label">Cidade <span class="text-danger">*</span></label>
                    <input type="text" class="form-control" id="cidade_demanda" name="cidade" required>
                </div>
                <div class="col-md-4 mb-3">
                    <label for="estado_demanda" class="form-label">Estado (UF) <span class="text-danger">*</span></label>
                    <input type="text" class="form-control" id="estado_demanda" name="estado" maxlength="2" required>
                </div>
            </div>
            <!-- Campo Local antigo (oculto ou removido, preenchido via JS/backend) -->
             <input type="hidden" name="local" id="local_hidden">


            <hr>

            <div class="mb-3">
                <label class="form-label">Descrição Detalhada <span class="text-danger">*</span></label>
                <textarea name="descricao" class="form-control" rows="4" required placeholder="Informe detalhes sobre o serviço necessário, ferramentas, etc."></textarea>
            </div>

            <div class="mb-3 text-end">
                <strong>Valor Estimado (Geral): <span id="valor_total" class="text-primary fw-bold">R$ 0,00</span></strong> <!-- Label ajustado -->
                <small class="d-block text-muted">(Valor/h x Duração x Nº prestadores)</small> <!-- Texto ajustado -->
                 <div id="hora_fim_calculada" class="small text-muted mt-1"></div>
            </div>

            <button type="submit" class="btn btn-primary"><i class="fas fa-paper-plane"></i> Publicar Demanda</button>
            <a href="painel_empresa.php" class="btn btn-secondary ms-2">Cancelar</a>
        </form>
    </div>
</div>

<style>
    .loading-cep {
        font-size: 0.8em;
        color: #6c757d;
        display: none; /* Hidden by default */
    }
</style>

<script>
// Guarda os dados do endereço da empresa (passados pelo PHP)
const empresaEndereco = <?= json_encode($empresa_dados ?: []) ?>;

function calcularValorTotalDemanda() {
    const servicoSelect = document.getElementById('servico_id');
    const inicioSelect = document.getElementById('hora_inicio');
    const duracaoSelect = document.getElementById('duracao');
    const quantidadeInput = document.getElementById('quantidade_necessaria');
    const valorTotalSpan = document.getElementById('valor_total');
    const horaFimSpan = document.getElementById('hora_fim_calculada');


    const selectedOption = servicoSelect.options[servicoSelect.selectedIndex];
    const valorHora = selectedOption ? parseFloat(selectedOption.dataset.valorHora) : 0;

    const inicioValue = inicioSelect.value; // Ex: "09:30"
    const duracao = duracaoSelect.value ? parseInt(duracaoSelect.value) : 0; // 4, 6, 8
    const quantidade = quantidadeInput.value ? parseInt(quantidadeInput.value) : 1;

    let total = 0;
    let horaFimStr = '';

    if (valorHora > 0 && inicioValue && duracao > 0 && quantidade > 0) {
        total = valorHora * duracao * quantidade; // Multiplica também pela quantidade

        // Calcular hora fim
        try {
            const [hIni, mIni] = inicioValue.split(':').map(Number);
            let dataBase = new Date(); // Usar uma data base qualquer, só para manipular horas
            dataBase.setHours(hIni, mIni, 0, 0);
            dataBase.setHours(dataBase.getHours() + duracao); // Adiciona a duração

            const hFim = String(dataBase.getHours()).padStart(2, '0');
            const mFim = String(dataBase.getMinutes()).padStart(2, '0');
            horaFimStr = `${hFim}:${mFim}`;
        } catch(e) {
            console.error("Erro ao calcular hora fim:", e);
            horaFimStr = 'Erro';
        }

    }

    valorTotalSpan.innerText = 'R$ ' + total.toFixed(2).replace('.', ',');
    if(horaFimStr && horaFimStr !== 'Erro') {
        horaFimSpan.innerText = `Horário estimado de término: ${horaFimStr}`;
    } else {
         horaFimSpan.innerText = '';
    }
}

// Adiciona listeners para recalcular
document.getElementById('servico_id').addEventListener('change', calcularValorTotalDemanda);
document.getElementById('quantidade_necessaria').addEventListener('input', calcularValorTotalDemanda); // Listener para quantidade (input é melhor q change para number)
document.getElementById('hora_inicio').addEventListener('change', calcularValorTotalDemanda);
document.getElementById('duracao').addEventListener('change', calcularValorTotalDemanda);

 // --- Funções ViaCEP para Demanda ---\
 function limparFormularioEnderecoDemanda(keepCep = false) { 
        document.getElementById('endereco_demanda').value = '';
        document.getElementById('bairro_demanda').value = '';
        document.getElementById('cidade_demanda').value = '';
        document.getElementById('estado_demanda').value = '';
        document.getElementById('numero_demanda').value = '';
        document.getElementById('complemento_demanda').value = '';
        document.getElementById('local_hidden').value = ''; 
        if (!keepCep) {
            document.getElementById('cep_demanda').value = '';
        }
         setEnderecoDemandaReadOnly(false);
    }

    function setEnderecoDemandaReadOnly(isReadOnly) {
        document.getElementById('cep_demanda').readOnly = isReadOnly;
        document.getElementById('endereco_demanda').readOnly = isReadOnly;
        document.getElementById('numero_demanda').readOnly = isReadOnly;
        document.getElementById('complemento_demanda').readOnly = isReadOnly;
        document.getElementById('bairro_demanda').readOnly = isReadOnly;
        document.getElementById('cidade_demanda').readOnly = isReadOnly;
        document.getElementById('estado_demanda').readOnly = isReadOnly;
    }


    async function buscarCepDemanda() {
        const cepInput = document.getElementById('cep_demanda');
        const cep = cepInput.value.replace(/\D/g, '');
        const loadingSpan = document.getElementById('loading-cep-demanda');
        const msgSpan = document.getElementById('msg-cep-demanda');
        const checkboxEmpresa = document.getElementById('usar_endereco_empresa');
        msgSpan.textContent = ''; 

        if (document.activeElement === cepInput) { 
             if (checkboxEmpresa.checked) {
                 checkboxEmpresa.checked = false;
                 setEnderecoDemandaReadOnly(false); 
             }
        }

        if (cep.length !== 8) {
            if (cep.length > 0) msgSpan.textContent = 'CEP inválido.';
            limparFormularioEnderecoDemanda(true);
            return;
        }

        loadingSpan.style.display = 'inline';
        limparFormularioEnderecoDemanda(true);

        try {
            const response = await fetch(`https://brasilapi.com.br/api/cep/v1/${cep}`);
            loadingSpan.style.display = 'none';
            if (!response.ok) {
                throw new Error('CEP não encontrado ou erro na API.');
            }

            const data = await response.json();
            document.getElementById('endereco_demanda').value = data.street || '';
            document.getElementById('bairro_demanda').value = data.neighborhood || '';
            document.getElementById('cidade_demanda').value = data.city || '';
            document.getElementById('estado_demanda').value = data.state || '';
            document.getElementById('local_hidden').value = `${data.street}, ${data.neighborhood}, ${data.city} - ${data.state}`;
            document.getElementById('numero_demanda').focus();

        } catch(error) {
            loadingSpan.style.display = 'none';
            msgSpan.textContent = 'CEP não encontrado. Preencha o endereço manualmente.';
            console.error('Erro BrasilAPI:', error);
            limparFormularioEnderecoDemanda(true);
        }
    }

    function preencherEnderecoEmpresa() {
        const checkbox = document.getElementById('usar_endereco_empresa');
        const cepInput = document.getElementById('cep_demanda');
        const msgSpan = document.getElementById('msg-cep-demanda');

        if (checkbox.checked && empresaEndereco) {
            cepInput.value = empresaEndereco.cep || '';
            document.getElementById('endereco_demanda').value = empresaEndereco.endereco || '';
            document.getElementById('numero_demanda').value = empresaEndereco.numero || '';
            document.getElementById('complemento_demanda').value = empresaEndereco.complemento || '';
            document.getElementById('bairro_demanda').value = empresaEndereco.bairro || '';
            document.getElementById('cidade_demanda').value = empresaEndereco.cidade || '';
            document.getElementById('estado_demanda').value = empresaEndereco.estado || '';
            msgSpan.textContent = ''; 

            document.getElementById('local_hidden').value = `${empresaEndereco.endereco}, ${empresaEndereco.numero}, ${empresaEndereco.bairro}, ${empresaEndereco.cidade} - ${empresaEndereco.estado}`;

            setEnderecoDemandaReadOnly(true);

            if (!document.getElementById('numero_demanda').value) document.getElementById('numero_demanda').focus();

        } else {
            limparFormularioEnderecoDemanda(); 
             setEnderecoDemandaReadOnly(false); 
        }
    }

document.addEventListener('DOMContentLoaded', calcularValorTotalDemanda);
</script>

<?php include 'footer_empresa.php'; // Inclui o rodapé padrão ?>