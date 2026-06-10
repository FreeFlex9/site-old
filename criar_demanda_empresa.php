<?php
session_start();
require_once 'conexao.php';

// consulta os serviços disponíveis
$servicos = $pdo->query("SELECT id, nome, valor_hora FROM servicos ORDER BY nome ASC")->fetchAll(PDO::FETCH_ASSOC);

if (!isset($_SESSION['empresa_id'])) {
    header("Location: login.php");
    exit;
}
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
  <meta charset="UTF-8">
  <title>Criar Demanda</title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
  <style>
    body {
      background: #f4f7fc;
      padding: 40px 0;
    }
    .card {
      max-width: 600px;
      margin: 0 auto;
      padding: 30px;
      border-radius: 12px;
      box-shadow: 0 0 10px rgba(0,0,0,0.06);
    }
  </style>
  <script>
    function atualizarValorTotal() {
      const servico = document.querySelector('#servico_id');
      const inicio = document.querySelector('#hora_inicio').value;
      const fim = document.querySelector('#hora_fim').value;

      const valor = servico.options[servico.selectedIndex].dataset.valor;
      const horaIni = parseInt(inicio.split(':')[0]);
      const horaFim = parseInt(fim.split(':')[0]);

      let total = 0;
      if (!isNaN(horaIni) && !isNaN(horaFim) && valor) {
        const horas = horaFim - horaIni;
        if (horas > 0) {
          total = horas * parseFloat(valor);
        }
      }

      document.getElementById('valor_total').innerText = 'R$ ' + total.toFixed(2);
    }
  </script>
</head>
<body>
  <div class="card">
    <h4 class="text-center mb-4">Criar Nova Demanda</h4>
    <form action="processa_criar_demanda.php" method="POST">
      <div class="mb-3">
        <label for="servico_id" class="form-label">Tipo de Serviço</label>
        <select name="servico_id" id="servico_id" class="form-select" required onchange="atualizarValorTotal()">
          <option value="">Selecione</option>
          <?php foreach ($servicos as $s): ?>
            <option value="<?= $s['id'] ?>" data-valor="<?= $s['valor_hora'] ?>">
              <?= htmlspecialchars($s['nome']) ?> - R$ <?= number_format($s['valor_hora'], 2, ',', '.') ?>/h
            </option>
          <?php endforeach; ?>
        </select>
      </div>

      <div class="row mb-3">
        <div class="col">
          <label class="form-label">Data</label>
          <input type="date" name="data" class="form-control" required>
        </div>
        <div class="col">
          <label class="form-label">Hora Início</label>
          <input type="time" name="hora_inicio" id="hora_inicio" class="form-control" required onchange="atualizarValorTotal()">
        </div>
        <div class="col">
          <label class="form-label">Hora Fim</label>
          <input type="time" name="hora_fim" id="hora_fim" class="form-control" required onchange="atualizarValorTotal()">
        </div>
      </div>

      <div class="mb-3">
        <label class="form-label">Local</label>
        <input type="text" name="local" class="form-control" required>
      </div>

      <div class="mb-3">
        <label class="form-label">Descrição</label>
        <textarea name="descricao" class="form-control" rows="4" required></textarea>
      </div>

      <div class="mb-3 text-end">
        <strong>Valor estimado: <span id="valor_total">R$ 0,00</span></strong>
      </div>

      <button type="submit" class="btn btn-primary w-100">Publicar Demanda</button>
    </form>
  </div>
</body>
</html>