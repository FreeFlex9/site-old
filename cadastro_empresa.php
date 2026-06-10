<!DOCTYPE html>
<html lang="pt-BR">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Cadastro de Empresa</title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
  <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css" rel="stylesheet">
  <style>
    body {
      background: #f1f5fb;
      padding-top: 40px;
      padding-bottom: 40px;
    }
    .card {
      max-width: 700px; /* Increased width */
      width: 100%;
      margin: 20px auto;
      padding: 30px;
      border-radius: 12px;
      box-shadow: 0 0 12px rgba(0,0,0,0.05);
    }
    .loading-cep, .loading-cnpj {
        font-size: 0.8em;
        color: #6c757d;
        display: none; /* Hidden by default */
    }
    #cnpj-validation-status i {
        margin-right: 5px;
    }
  </style>
  <script>
    function limparFormularioEnderecoEmpresa(manterCep = false) {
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

    async function buscarCepEmpresa() {
        const cepInput = document.getElementById('cep');
        const cep = cepInput.value.replace(/\D/g, ''); 
        const loadingSpan = document.getElementById('loading-cep-empresa');
        const msgSpan = document.getElementById('msg-cep-empresa');
        msgSpan.textContent = ''; 

        if (cep.length !== 8) {
            if (cep.length > 0) msgSpan.textContent = 'CEP inválido.';
            limparFormularioEnderecoEmpresa(true);
            return;
        }

        loadingSpan.style.display = 'inline'; 
        limparFormularioEnderecoEmpresa(true);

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

        } catch (error) {
            loadingSpan.style.display = 'none'; 
            msgSpan.textContent = 'CEP não encontrado. Preencha o endereço manualmente.';
            console.error('Erro BrasilAPI:', error);
            limparFormularioEnderecoEmpresa(true);
        }
    }
  </script>
</head>
<body>
  <div class="card">
    <h4 class="text-center mb-4">Cadastro da Empresa</h4>
    <?php
        session_start(); 
        if (isset($_SESSION['erro_cadastro'])):
    ?>
        <div class="alert alert-danger alert-dismissible fade show" role="alert">
            <?= htmlspecialchars($_SESSION['erro_cadastro']); ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
    <?php
        unset($_SESSION['erro_cadastro']);
        endif;
    ?>
    <form action="processa_cadastro_empresa.php" method="POST" id="formCadastroEmpresa">
        <div class="row">
            <div class="col-md-6 mb-3">
                <label for="cnpj" class="form-label">CNPJ <span class="text-danger">*</span></label>
                <input type="text" class="form-control" id="cnpj" name="cnpj" required placeholder="Digite o CNPJ" oninput="this.value = formatCNPJInput(this.value)" maxlength="18">
                <div id="cnpj-validation-status" class="mt-1 small"></div>
            </div>
            <div class="col-md-6 mb-3">
                <label for="nome_fantasia" class="form-label">Nome Fantasia <span class="text-danger">*</span></label>
                <input type="text" class="form-control" id="nome_fantasia" name="nome_fantasia" required>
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
         <h5 class="mb-3">Endereço da Empresa <span class="text-danger">*</span></h5>
          <div class="row">
            <div class="col-md-4 mb-3">
                <label for="cep" class="form-label">CEP</label>
                <input type="text" class="form-control" id="cep" name="cep" maxlength="9" required onblur="buscarCepEmpresa()">
                <span id="loading-cep-empresa" class="loading-cep">Buscando...</span>
                <span id="msg-cep-empresa" class="text-danger small"></span>
            </div>
             <div class="col-md-8 mb-3">
                <label for="endereco" class="form-label">Endereço (Rua/Av.)</label>
                <input type="text" class="form-control" id="endereco" name="endereco" required>
            </div>
        </div>
        <div class="row">
            <div class="col-md-4 mb-3">
                <label for="numero" class="form-label">Número</label>
                <input type="text" class="form-control" id="numero" name="numero" required inputmode="numeric" pattern="[0-9]*">
            </div>
             <div class="col-md-4 mb-3">
                <label for="complemento" class="form-label">Complemento</label>
                <input type="text" class="form-control" id="complemento" name="complemento">
            </div>
            <div class="col-md-4 mb-3">
                <label for="bairro" class="form-label">Bairro</label>
                <input type="text" class="form-control" id="bairro" name="bairro" required>
            </div>
        </div>
         <div class="row">
            <div class="col-md-8 mb-3">
                <label for="cidade" class="form-label">Cidade</label>
                <input type="text" class="form-control" id="cidade" name="cidade" required>
            </div>
            <div class="col-md-4 mb-3">
                <label for="estado" class="form-label">Estado (UF)</label>
                <input type="text" class="form-control" id="estado" name="estado" maxlength="2" required>
            </div>
        </div>

        <hr>
        <div class="mb-3">
            <label for="senha" class="form-label">Senha <span class="text-danger">*</span></label>
            <input type="password" class="form-control" id="senha" name="senha" required>
        </div>
        <button type="submit" class="btn btn-primary w-100 mt-3" id="btnSubmitEmpresa">Cadastrar</button>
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
        const cnpjInput = document.getElementById('cnpj');
        const cnpjStatusDiv = document.getElementById('cnpj-validation-status');
        const nomeFantasiaInput = document.getElementById('nome_fantasia');
        const formCadastroEmpresa = document.getElementById('formCadastroEmpresa');
        const submitButtonEmpresa = document.getElementById('btnSubmitEmpresa');
        let isCnpjValidFrontend = false;
        let validationTimeoutCnpj;

        const cepInput = document.getElementById('cep');
        const enderecoInput = document.getElementById('endereco');
        const numeroInput = document.getElementById('numero');
        const bairroInput = document.getElementById('bairro');
        const cidadeInput = document.getElementById('cidade');
        const estadoInput = document.getElementById('estado');

        async function validarCnpjNoFrontend() {
            const cnpj = cnpjInput.value.replace(/\D/g, '');
            cnpjStatusDiv.innerHTML = '';
            isCnpjValidFrontend = false;
            submitButtonEmpresa.disabled = true; 

            if (cnpj.length === 0) {
                submitButtonEmpresa.disabled = false;
                return;
            }

            if (cnpj.length !== 14) {
                cnpjStatusDiv.innerHTML = '<span class="text-danger"><i class="fas fa-times-circle"></i> CNPJ deve ter 14 dígitos.</span>';
                return;
            }

            cnpjStatusDiv.innerHTML = '<span class="text-muted"><i class="fas fa-spinner fa-spin"></i> Validando CNPJ...</span>';

            try {
                const formData = new FormData();
                formData.append('cnpj', cnpj);

                const response = await fetch('ajax_validar_cnpj.php', {
                    method: 'POST',
                    body: formData
                });

                if (!response.ok) {
                    throw new Error(`Erro HTTP: ${response.status}`);
                }

                const data = await response.json();

                if (data.valido) {
                    cnpjStatusDiv.innerHTML = `<span class="text-success"><i class="fas fa-check-circle"></i> ${data.mensagem}</span>`;
                    isCnpjValidFrontend = true;
                    submitButtonEmpresa.disabled = false;
                    if (data.dados && data.dados.nome_fantasia) {
                        nomeFantasiaInput.value = data.dados.nome_fantasia;
                    } else if (data.dados && data.dados.razao_social) {
                         nomeFantasiaInput.value = data.dados.razao_social; 
                    }
                    if (data.dados) {
                        if (!cepInput.value && data.dados.cep) cepInput.value = data.dados.cep.replace(/\D/g, '');
                        if (!enderecoInput.value && data.dados.logradouro) enderecoInput.value = data.dados.logradouro;
                        if (!numeroInput.value && data.dados.numero) numeroInput.value = data.dados.numero;
                        if (!bairroInput.value && data.dados.bairro) bairroInput.value = data.dados.bairro;
                        if (!cidadeInput.value && data.dados.cidade) cidadeInput.value = data.dados.cidade;
                        if (!estadoInput.value && data.dados.estado) estadoInput.value = data.dados.estado;
                    }


                } else {
                    cnpjStatusDiv.innerHTML = `<span class="text-danger"><i class="fas fa-times-circle"></i> ${data.mensagem}</span>`;
                    isCnpjValidFrontend = false;
                }
            } catch (error) {
                console.error('Erro ao validar CNPJ:', error);
                cnpjStatusDiv.innerHTML = '<span class="text-danger"><i class="fas fa-exclamation-triangle"></i> Erro ao validar CNPJ. Tente novamente.</span>';
                isCnpjValidFrontend = false;
            }
        }

        if (cnpjInput) {
            cnpjInput.addEventListener('input', function() {
                clearTimeout(validationTimeoutCnpj);
                const cnpj = cnpjInput.value.replace(/\D/g, '');
                if (cnpj.length === 14) {
                    validationTimeoutCnpj = setTimeout(validarCnpjNoFrontend, 500);
                } else {
                    cnpjStatusDiv.innerHTML = '';
                    isCnpjValidFrontend = false;
                    submitButtonEmpresa.disabled = cnpj.length > 0; 
                }
            });
        }

        if (formCadastroEmpresa) {
            formCadastroEmpresa.addEventListener('submit', function(event) {
                if (!isCnpjValidFrontend) {
                    event.preventDefault();
                    if (cnpjInput.value.replace(/\D/g, '').length === 14 && !cnpjStatusDiv.textContent.includes('Validando')) {
                        validarCnpjNoFrontend(); 
                         cnpjStatusDiv.innerHTML = '<span class="text-danger"><i class="fas fa-exclamation-triangle"></i> CNPJ inválido ou não verificado. Aguarde a validação e tente novamente.</span>';
                    } else if (cnpjInput.value.replace(/\D/g, '').length !== 14) {
                        cnpjStatusDiv.innerHTML = '<span class="text-danger"><i class="fas fa-times-circle"></i> CNPJ inválido. Verifique o número digitado.</span>';
                    }
                }
            });
        }
    });
  </script>
</body>
</html>