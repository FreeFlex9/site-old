<!DOCTYPE html>
<html lang="pt-BR">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Cadastro de Prestador</title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
  <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css" rel="stylesheet">
  <style>
    body {
      background: #f1f5fb;
      padding-top: 40px; /* Add padding to prevent overlap with fixed header */
      padding-bottom: 40px;
    }
    .card {
      max-width: 700px; /* Increased width */
      width: 100%;
      margin: 20px auto; /* Center card */
      padding: 30px;
      border-radius: 12px;
      box-shadow: 0 0 12px rgba(0,0,0,0.05);
    }
    .hidden {
      display: none;
    }
    .loading-cep {
        font-size: 0.8em;
        color: #6c757d;
        display: none; /* Hidden by default */
    }
  </style>
  <script>
    function toggleCnpjField() {
      const check = document.getElementById("sou_mei");
      const cnpjField = document.getElementById("cnpj_mei_field");
      const cnpjInput = document.getElementById("cnpj_mei");
      cnpjField.classList.toggle("hidden", !check.checked);
      cnpjInput.disabled = !check.checked;
      if (!check.checked) cnpjInput.value = '';
    }

    function limparFormularioEndereco(manterCep = false) {
        document.getElementById('endereco').value = '';
        document.getElementById('bairro').value = '';
        document.getElementById('cidade').value = '';
        document.getElementById('estado').value = '';
        document.getElementById('numero').value = '';
        document.getElementById('complemento').value = '';
        if (!manterCep) {
            document.getElementById('cep').value = '';
        }
    }

    async function buscarCepPrestador() {
        const cepInput = document.getElementById('cep');
        const cep = cepInput.value.replace(/\D/g, ''); 
        const loadingSpan = document.getElementById('loading-cep-prestador');
        const msgSpan = document.getElementById('msg-cep-prestador');
        msgSpan.textContent = ''; 

        if (cep.length !== 8) {
            if (cep.length > 0) msgSpan.textContent = 'CEP inválido.';
            limparFormularioEndereco(true);
            return;
        }

        loadingSpan.style.display = 'inline'; 
        limparFormularioEndereco(true);

        try {
            const response = await fetch(`https://brasilapi.com.br/api/cep/v1/${cep}`);
            loadingSpan.style.display = 'none';

            if (!response.ok) {
                throw new Error('CEP não encontrado ou erro na API.');
            }
            
            const data = await response.json();
            document.getElementById('endereco').value = data.street || '';
            document.getElementById('bairro').value = data.neighborhood || '';
            document.getElementById('cidade').value = data.city || '';
            document.getElementById('estado').value = data.state || '';
            document.getElementById('numero').focus();

        } catch(error) {
            loadingSpan.style.display = 'none';
            msgSpan.textContent = 'CEP não encontrado. Preencha o endereço manualmente.';
            console.error('Erro BrasilAPI:', error);
            limparFormularioEndereco(true);
        }
    }
  </script>
</head>
<body>
  <div class="card">
    <h4 class="text-center mb-4">Cadastro do Prestador</h4>
    <form action="processa_cadastro_prestador.php" method="POST">
        <div class="row">
            <div class="col-md-6 mb-3">
                <label for="nome" class="form-label">Nome Completo <span class="text-danger">*</span></label>
                <input type="text" class="form-control" id="nome" name="nome" required>
            </div>
            <div class="col-md-6 mb-3">
                <label for="cpf" class="form-label">CPF <span class="text-danger">*</span></label>
                <input type="text" class="form-control" id="cpf" name="cpf" required placeholder="Digite o CPF" oninput="this.value = formatCPFInput(this.value)" maxlength="14">
                <div id="cpf-validation-status" class="mt-1 small"></div>
            </div>
        </div>

        <div class="row">
            <div class="col-md-6 mb-3">
                <label for="email" class="form-label">Email <span class="text-danger">*</span></label>
                <input type="email" class="form-control" id="email" name="email" required>
            </div>
            <div class="col-md-6 mb-3">
                <label for="telefone" class="form-label">Telefone <span class="text-danger">*</span></label>
                <input type="text" class="form-control" id="telefone" name="telefone" required placeholder="(XX) XXXXX-XXXX" maxlength="15" oninput="this.value = formatarTelefone(this.value)">
            </div>
        </div>

        <hr>
        <h5 class="mb-3">Endereço</h5>
         <div class="row">
            <div class="col-md-4 mb-3">
                <label for="cep" class="form-label">CEP <span class="text-danger">*</span></label>
                <input type="text" class="form-control" id="cep" name="cep" maxlength="9" required onblur="buscarCepPrestador()">
                 <span id="loading-cep-prestador" class="loading-cep">Buscando...</span>
                 <span id="msg-cep-prestador" class="text-danger small"></span>
            </div>
             <div class="col-md-8 mb-3">
                <label for="endereco" class="form-label">Endereço (Rua/Av.) <span class="text-danger">*</span></label>
                <input type="text" class="form-control" id="endereco" name="endereco" required>
            </div>
        </div>
        <div class="row">
            <div class="col-md-4 mb-3">
                <label for="numero" class="form-label">Número <span class="text-danger">*</span></label>
                <input type="text" class="form-control" id="numero" name="numero" required inputmode="numeric" pattern="[0-9]*">
            </div>
             <div class="col-md-4 mb-3">
                <label for="complemento" class="form-label">Complemento</label>
                <input type="text" class="form-control" id="complemento" name="complemento">
            </div>
            <div class="col-md-4 mb-3">
                <label for="bairro" class="form-label">Bairro <span class="text-danger">*</span></label>
                <input type="text" class="form-control" id="bairro" name="bairro" required>
            </div>
        </div>
         <div class="row">
            <div class="col-md-8 mb-3">
                <label for="cidade" class="form-label">Cidade <span class="text-danger">*</span></label>
                <input type="text" class="form-control" id="cidade" name="cidade" required>
            </div>
            <div class="col-md-4 mb-3">
                <label for="estado" class="form-label">Estado (UF) <span class="text-danger">*</span></label>
                <input type="text" class="form-control" id="estado" name="estado" maxlength="2" required>
            </div>
        </div>

        <hr>
         <div class="row">
            <div class="col-md-6 mb-3">
              <div class="form-check mb-3">
                <input class="form-check-input" type="checkbox" id="sou_mei" name="sou_mei" onclick="toggleCnpjField()">
                <label class="form-check-label" for="sou_mei">
                  Sou MEI (Opcional)
                </label>
              </div>
              <div class="mb-3 hidden" id="cnpj_mei_field">
                <label for="cnpj_mei" class="form-label">CNPJ (MEI)</label>
                <input type="text" class="form-control" name="cnpj_mei" id="cnpj_mei" oninput="this.value = formatCNPJInput(this.value)" maxlength="18" disabled>
              </div>
            </div>
            <div class="col-md-6 mb-3">
              <label for="senha" class="form-label">Senha <span class="text-danger">*</span></label>
              <input type="password" class="form-control" id="senha" name="senha" required>
            </div>
         </div>

        <button type="submit" class="btn btn-primary w-100 mt-3">Cadastrar</button>
    </form>
    <div class="text-center mt-3">
      <a href="login.php">Voltar para login</a>
    </div>
  </div>

  <script>
    function formatarTelefone(value) {
        if (!value) return "";
        value = value.replace(/\D/g,'');
        value = value.replace(/(\d{2})(\d)/,"($1) $2");
        value = value.replace(/(\d)(\d{4})$/,"$1-$2");
        return value;
    }

    function formatCPFInput(value) {
        value = value.replace(/\D/g, ""); 
        value = value.slice(0, 11);
        let maskedValue = value;
        if (value.length > 9) {
            maskedValue = value.replace(/(\d{3})(\d{3})(\d{3})(\d{2})/, "$1.$2.$3-$4");
        } else if (value.length > 6) {
            maskedValue = value.replace(/(\d{3})(\d{3})(\d{1,3})/, "$1.$2.$3");
        } else if (value.length > 3) {
            maskedValue = value.replace(/(\d{3})(\d{1,3})/, "$1.$2");
        }
        return maskedValue;
    }

    function formatCNPJInput(value) {
        value = value.replace(/\D/g, "");
        value = value.slice(0, 14);
        let maskedValue = value;
        if (value.length > 12) {
            maskedValue = value.replace(/(\d{2})(\d{3})(\d{3})(\d{4})(\d{2})/, "$1.$2.$3/$4-$5");
        } else if (value.length > 8) {
            maskedValue = value.replace(/(\d{2})(\d{3})(\d{3})(\d{1,4})/, "$1.$2.$3/$4");
        } else if (value.length > 5) {
            maskedValue = value.replace(/(\d{2})(\d{3})(\d{1,3})/, "$1.$2.$3");
        } else if (value.length > 2) {
            maskedValue = value.replace(/(\d{2})(\d{1,3})/, "$1.$2");
        }
        return maskedValue;
    }

    document.addEventListener('DOMContentLoaded', function() {
        const cpfInput = document.getElementById('cpf');
        const cpfStatusDiv = document.getElementById('cpf-validation-status');
        const formCadastro = document.querySelector('form[action="processa_cadastro_prestador.php"]');
        const submitButton = formCadastro.querySelector('button[type="submit"]');
        let isCpfValidFrontend = false; 
        let validationTimeout;

        async function validarCpfNoFrontend() {
            const cpf = cpfInput.value.replace(/\D/g, '');
            cpfStatusDiv.innerHTML = '';
            isCpfValidFrontend = false;
            submitButton.disabled = true; 

            if (cpf.length === 0) { 
                 submitButton.disabled = false; 
                 return;
            }

            if (cpf.length !== 11) {
                cpfStatusDiv.innerHTML = '<span class="text-danger">CPF deve ter 11 dígitos.</span>';
                return;
            }

            cpfStatusDiv.innerHTML = '<span class="text-muted"><i class="fas fa-spinner fa-spin"></i> Validando CPF...</span>';

            try {
                const formData = new FormData();
                formData.append('cpf', cpf);

                const response = await fetch('ajax_validar_cpf.php', {
                    method: 'POST',
                    body: formData
                });

                if (!response.ok) {
                    throw new Error(`Erro HTTP: ${response.status}`);
                }

                const data = await response.json();

                if (data.valido) {
                    cpfStatusDiv.innerHTML = `<span class="text-success"><i class="fas fa-check-circle"></i> ${data.mensagem}</span>`;
                    isCpfValidFrontend = true;
                    submitButton.disabled = false; 
                } else {
                    cpfStatusDiv.innerHTML = `<span class="text-danger"><i class="fas fa-times-circle"></i> ${data.mensagem}</span>`;
                    isCpfValidFrontend = false;
                }
            } catch (error) {
                console.error('Erro ao validar CPF:', error);
                cpfStatusDiv.innerHTML = '<span class="text-danger"><i class="fas fa-exclamation-triangle"></i> Erro ao validar CPF. Tente novamente.</span>';
                isCpfValidFrontend = false;
            }
        }

        if (cpfInput) {
             cpfInput.addEventListener('input', function() { 
                clearTimeout(validationTimeout); 
                const cpf = cpfInput.value.replace(/\D/g, '');
                if (cpf.length === 11) { 
                    validationTimeout = setTimeout(validarCpfNoFrontend, 500); 
                } else {
                    cpfStatusDiv.innerHTML = ''; 
                    isCpfValidFrontend = false;
                    submitButton.disabled = cpf.length > 0; 
                }
            });
        }

        if (formCadastro) {
            formCadastro.addEventListener('submit', function(event) {
                if (!isCpfValidFrontend) {
                    event.preventDefault(); 
                    if (cpfInput.value.replace(/\D/g, '').length === 11 && !cpfStatusDiv.textContent.includes('Validando')) {
                        validarCpfNoFrontend(); 
                        cpfStatusDiv.innerHTML = '<span class="text-danger">CPF inválido ou não verificado. Aguarde a validação e tente novamente.</span>';
                    } else if (cpfInput.value.replace(/\D/g, '').length !== 11) {
                         cpfStatusDiv.innerHTML = '<span class="text-danger">CPF inválido. Verifique o número digitado.</span>';
                    }
                }
            });
        }
    });
  </script>
</body>
</html>