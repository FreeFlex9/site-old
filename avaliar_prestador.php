<?php
session_start();
require_once 'conexao.php';

if (!isset($_SESSION['empresa_id'])) {
    header("Location: login.php");
    exit;
}

$proposta_id = isset($_GET['id']) ? intval($_GET['id']) : 0;

// Verifica se a proposta pertence à empresa e está aceita
$stmt = $pdo->prepare("SELECT p.id, p.demanda_id, d.empresa_id, p.prestador_id, pr.nome
                       FROM propostas p
                       JOIN demandas d ON d.id = p.demanda_id
                       JOIN prestadores pr ON pr.id = p.prestador_id
                       WHERE p.id = ? AND p.status = 'aceita'");
$stmt->execute([$proposta_id]);
$dados = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$dados || $dados['empresa_id'] != $_SESSION['empresa_id']) {
    echo "Acesso negado ou proposta inválida.";
    exit;
}

?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
  <meta charset="UTF-8">
  <title>Avaliar Prestador</title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body class="bg-light">
<div class="container py-5">
  <h3 class="mb-4">Avaliar Prestador: <?= htmlspecialchars($dados['nome']) ?></h3>

  <form action="processa_avaliacao.php" method="POST">
    <input type="hidden" name="proposta_id" value="<?= $dados['id'] ?>">
    <input type="hidden" name="prestador_id" value="<?= $dados['prestador_id'] ?>">

    <div class="mb-3">
      <label class="form-label">Nota (1 a 5)</label>
      <select name="nota" class="form-select" required>
        <option value="">Selecione</option>
        <option value="1">1 - Ruim</option>
        <option value="2">2 - Regular</option>
        <option value="3">3 - Bom</option>
        <option value="4">4 - Muito Bom</option>
        <option value="5">5 - Excelente</option>
      </select>
    </div>

    <div class="mb-3">
      <label class="form-label">Comentário</label>
      <textarea name="comentario" class="form-control" rows="4" required></textarea>
    </div>

    <button type="submit" class="btn btn-primary">Enviar Avaliação</button>
    <a href="painel_empresa.php" class="btn btn-secondary ms-2">Cancelar</a>
  </form>
</div>
</body>
</html>