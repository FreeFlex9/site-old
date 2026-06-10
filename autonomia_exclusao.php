<?php

function ff_statuses_demanda_ativos(): array
{
    return ['aberta', 'pendente_aceite_prestador', 'pendente_aprovacao_admin', 'parcialmente_agendada', 'agendada'];
}

function ff_statuses_proposta_ativos(): array
{
    return ['pendente', 'pendente_aceite_prestador', 'pendente_aprovacao_admin', 'aceita'];
}

function ff_placeholders(array $itens): string
{
    return implode(',', array_fill(0, count($itens), '?'));
}

function ff_documento_numerico_unico(int $id, int $tamanho): string
{
    $base = preg_replace('/\D+/', '', (string) (time() . $id . random_int(10, 99)));
    if (strlen($base) >= $tamanho) {
        return substr($base, -$tamanho);
    }
    return str_pad($base, $tamanho, '9', STR_PAD_LEFT);
}

function ff_email_exclusao(string $prefixo, int $id): string
{
    return sprintf('%s_excluido_%d_%d@freeflex.local', $prefixo, $id, time());
}

function ff_excluir_arquivo_se_existir(?string $caminho): void
{
    if (!empty($caminho) && file_exists($caminho)) {
        @unlink($caminho);
    }
}

function ff_buscar_demanda_empresa(PDO $pdo, int $demandaId, int $empresaId, bool $forUpdate = false): ?array
{
    $sql = "SELECT id, empresa_id, status FROM demandas WHERE id = ? AND empresa_id = ?";
    if ($forUpdate) {
        $sql .= " FOR UPDATE";
    }
    $stmt = $pdo->prepare($sql);
    $stmt->execute([$demandaId, $empresaId]);
    $demanda = $stmt->fetch(PDO::FETCH_ASSOC);
    return $demanda ?: null;
}

function ff_demanda_tem_vinculo_ativo(PDO $pdo, int $demandaId): bool
{
    $statusAtivos = ff_statuses_proposta_ativos();
    $placeholders = ff_placeholders($statusAtivos);

    $stmt = $pdo->prepare(
        "SELECT COUNT(*) FROM propostas
         WHERE demanda_id = ?
           AND status IN ($placeholders)"
    );
    $stmt->execute(array_merge([$demandaId], $statusAtivos));
    $propostasAtivas = (int) $stmt->fetchColumn();

    $stmtAg = $pdo->prepare("SELECT COUNT(*) FROM agendamentos WHERE demanda_id = ?");
    $stmtAg->execute([$demandaId]);
    $agendamentos = (int) $stmtAg->fetchColumn();

    return $propostasAtivas > 0 || $agendamentos > 0;
}

function ff_cancelar_demanda_interna(PDO $pdo, int $demandaId): void
{
    $stmtDemanda = $pdo->prepare("SELECT id, status FROM demandas WHERE id = ? FOR UPDATE");
    $stmtDemanda->execute([$demandaId]);
    $demanda = $stmtDemanda->fetch(PDO::FETCH_ASSOC);

    if (!$demanda) {
        throw new Exception('Demanda nao encontrada.');
    }
    if ($demanda['status'] === 'cancelada') {
        return;
    }
    if ($demanda['status'] === 'concluida') {
        throw new Exception('Nao e possivel cancelar uma demanda concluida.');
    }

    $pdo->prepare("DELETE FROM agendamentos WHERE demanda_id = ?")->execute([$demandaId]);
    $pdo->prepare("UPDATE demandas SET status = 'cancelada', quantidade_confirmada = 0 WHERE id = ?")->execute([$demandaId]);
    $pdo->prepare(
        "UPDATE propostas
         SET status = 'rejeitada'
         WHERE demanda_id = ?
           AND status NOT IN ('rejeitada', 'rejeitada_admin', 'rejeitada_prestador')"
    )->execute([$demandaId]);
}

function ff_excluir_demanda_empresa(PDO $pdo, int $empresaId, int $demandaId): array
{
    $demanda = ff_buscar_demanda_empresa($pdo, $demandaId, $empresaId, true);
    if (!$demanda) {
        throw new Exception('Demanda nao encontrada ou sem permissao.');
    }

    if ($demanda['status'] === 'concluida') {
        throw new Exception('Demandas concluidas nao podem ser excluidas.');
    }

    if (ff_demanda_tem_vinculo_ativo($pdo, $demandaId)) {
        ff_cancelar_demanda_interna($pdo, $demandaId);
        return [
            'acao' => 'cancelada',
            'mensagem' => "A demanda #{$demandaId} possuia vinculo ativo e foi cancelada em vez de excluida."
        ];
    }

    $pdo->prepare("DELETE FROM chat WHERE proposta_id IN (SELECT id FROM propostas WHERE demanda_id = ?)")->execute([$demandaId]);
    $pdo->prepare("DELETE FROM propostas WHERE demanda_id = ?")->execute([$demandaId]);
    $pdo->prepare("DELETE FROM agendamentos WHERE demanda_id = ?")->execute([$demandaId]);
    $pdo->prepare("DELETE FROM demandas WHERE id = ? AND empresa_id = ?")->execute([$demandaId, $empresaId]);

    return [
        'acao' => 'excluida',
        'mensagem' => "A demanda #{$demandaId} foi excluida com sucesso."
    ];
}

function ff_prestador_pode_remover_atividade(PDO $pdo, int $prestadorId, int $servicoId): bool
{
    $statusAtivos = ff_statuses_demanda_ativos();
    $placeholders = ff_placeholders($statusAtivos);
    $stmt = $pdo->prepare(
        "SELECT COUNT(*)
         FROM propostas p
         JOIN demandas d ON d.id = p.demanda_id
         WHERE p.prestador_id = ?
           AND d.servico_id = ?
           AND d.status IN ($placeholders)
           AND p.status IN ('pendente', 'pendente_aceite_prestador', 'pendente_aprovacao_admin', 'aceita')"
    );
    $stmt->execute(array_merge([$prestadorId, $servicoId], $statusAtivos));
    return (int) $stmt->fetchColumn() === 0;
}

function ff_excluir_proposta_prestador(PDO $pdo, int $prestadorId, int $propostaId): array
{
    $stmt = $pdo->prepare(
        "SELECT p.id, p.status, p.demanda_id, d.status AS demanda_status
         FROM propostas p
         JOIN demandas d ON d.id = p.demanda_id
         WHERE p.id = ? AND p.prestador_id = ?
         FOR UPDATE"
    );
    $stmt->execute([$propostaId, $prestadorId]);
    $proposta = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$proposta) {
        throw new Exception('Proposta nao encontrada ou sem permissao.');
    }

    if (in_array($proposta['demanda_status'], ff_statuses_demanda_ativos(), true)) {
        throw new Exception('Nao e permitido excluir propostas vinculadas a demandas ativas.');
    }

    if (in_array($proposta['status'], ['aceita', 'pendente_aprovacao_admin', 'pendente_aceite_prestador'], true)) {
        throw new Exception('Esta proposta possui vinculo ativo e nao pode ser excluida.');
    }

    $pdo->prepare("DELETE FROM chat WHERE proposta_id = ?")->execute([$propostaId]);
    $pdo->prepare("DELETE FROM propostas WHERE id = ? AND prestador_id = ?")->execute([$propostaId, $prestadorId]);

    return [
        'acao' => 'excluida',
        'mensagem' => "A proposta #{$propostaId} foi excluida com sucesso."
    ];
}

function ff_excluir_conta_empresa(PDO $pdo, int $empresaId): void
{
    $stmt = $pdo->prepare("SELECT cartao_cnpj_path FROM empresas WHERE id = ? FOR UPDATE");
    $stmt->execute([$empresaId]);
    $empresa = $stmt->fetch(PDO::FETCH_ASSOC);
    if (!$empresa) {
        throw new Exception('Conta de empresa nao encontrada.');
    }

    $stmtDemandas = $pdo->prepare("SELECT id FROM demandas WHERE empresa_id = ?");
    $stmtDemandas->execute([$empresaId]);
    $demandas = $stmtDemandas->fetchAll(PDO::FETCH_COLUMN);

    foreach ($demandas as $demandaId) {
        ff_excluir_demanda_empresa($pdo, $empresaId, (int) $demandaId);
    }

    ff_excluir_arquivo_se_existir($empresa['cartao_cnpj_path'] ?? null);

    $emailAnon = ff_email_exclusao('empresa', $empresaId);
    $cnpjAnon = ff_documento_numerico_unico($empresaId, 14);
    $senhaAnon = password_hash(bin2hex(random_bytes(16)), PASSWORD_DEFAULT);

    $stmtUpd = $pdo->prepare(
        "UPDATE empresas SET
            nome_fantasia = ?,
            email = ?,
            telefone = NULL,
            cnpj = ?,
            senha = ?,
            cep = NULL,
            endereco = NULL,
            numero = NULL,
            complemento = NULL,
            bairro = NULL,
            cidade = NULL,
            estado = NULL,
            latitude = NULL,
            longitude = NULL,
            cartao_cnpj_path = NULL,
            ativo = 0,
            status_aprovacao = 'rejeitado',
            motivo_rejeicao = 'Conta excluida pelo proprio usuario'
         WHERE id = ?"
    );
    $stmtUpd->execute([
        'Conta excluida',
        $emailAnon,
        $cnpjAnon,
        $senhaAnon,
        $empresaId
    ]);
}

function ff_excluir_conta_prestador(PDO $pdo, int $prestadorId): void
{
    $stmt = $pdo->prepare(
        "SELECT foto_perfil, cnh_frente_path, cnh_verso_path, rg_frente_path, rg_verso_path, ccmei_path
         FROM prestadores
         WHERE id = ?
         FOR UPDATE"
    );
    $stmt->execute([$prestadorId]);
    $prestador = $stmt->fetch(PDO::FETCH_ASSOC);
    if (!$prestador) {
        throw new Exception('Conta de prestador nao encontrada.');
    }

    $stmtDocs = $pdo->prepare("SELECT caminho_arquivo FROM prestador_documentos WHERE prestador_id = ?");
    $stmtDocs->execute([$prestadorId]);
    foreach ($stmtDocs->fetchAll(PDO::FETCH_COLUMN) as $arquivoDoc) {
        ff_excluir_arquivo_se_existir($arquivoDoc);
    }
    $pdo->prepare("DELETE FROM prestador_documentos WHERE prestador_id = ?")->execute([$prestadorId]);

    foreach (['foto_perfil', 'cnh_frente_path', 'cnh_verso_path', 'rg_frente_path', 'rg_verso_path', 'ccmei_path'] as $campoArquivo) {
        ff_excluir_arquivo_se_existir($prestador[$campoArquivo] ?? null);
    }

    $pdo->prepare("DELETE FROM agendamentos WHERE prestador_id = ?")->execute([$prestadorId]);
    $pdo->prepare("DELETE FROM chat WHERE proposta_id IN (SELECT id FROM propostas WHERE prestador_id = ?)")->execute([$prestadorId]);
    $pdo->prepare(
        "UPDATE propostas
         SET status = 'rejeitada_prestador'
         WHERE prestador_id = ?
           AND status IN ('pendente', 'pendente_aceite_prestador', 'pendente_aprovacao_admin', 'aceita')"
    )->execute([$prestadorId]);
    $pdo->prepare("DELETE FROM user_servicos WHERE prestador_id = ?")->execute([$prestadorId]);

    $emailAnon = ff_email_exclusao('prestador', $prestadorId);
    $cpfAnon = ff_documento_numerico_unico($prestadorId, 11);
    $senhaAnon = password_hash(bin2hex(random_bytes(16)), PASSWORD_DEFAULT);

    $stmtUpd = $pdo->prepare(
        "UPDATE prestadores SET
            nome = ?,
            email = ?,
            telefone = NULL,
            cpf = ?,
            senha = ?,
            rg_numero = NULL,
            pis_pasep = NULL,
            possui_cnh = 0,
            cnh_digital = 0,
            numero_cnh = NULL,
            cnh_frente_path = NULL,
            cnh_verso_path = NULL,
            rg_frente_path = NULL,
            rg_verso_path = NULL,
            cnpj_mei = NULL,
            ccmei_path = NULL,
            foto_perfil = NULL,
            cep = NULL,
            endereco = NULL,
            numero = NULL,
            complemento = NULL,
            bairro = NULL,
            cidade = NULL,
            estado = NULL,
            latitude = NULL,
            longitude = NULL,
            ativo = 0,
            status_aprovacao = 'rejeitado',
            motivo_rejeicao = 'Conta excluida pelo proprio usuario'
         WHERE id = ?"
    );
    $stmtUpd->execute([
        'Prestador excluido',
        $emailAnon,
        $cpfAnon,
        $senhaAnon,
        $prestadorId
    ]);
}
