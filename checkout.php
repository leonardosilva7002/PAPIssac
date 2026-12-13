<?php
require_once 'includes/init.php';

// Só clientes com sessão iniciada podem encomendar
if (!$cliente) {
    flash('info', 'Inicia sessão para finalizar a encomenda.');
    redirecionar('login.php?voltar=checkout.php');
}

$dados = calcular_totais($pdo);
if (!$dados['itens']) {
    redirecionar('carrinho.php');
}

// Moradas guardadas do cliente (a predefinida primeiro)
$stmt = $pdo->prepare("SELECT * FROM moradas WHERE utilizador_id = ? ORDER BY predefinida DESC, id");
$stmt->execute([$cliente['id']]);
$moradas = $stmt->fetchAll();

$stmt = $pdo->prepare("SELECT telefone FROM utilizadores WHERE id = ?");
$stmt->execute([$cliente['id']]);
$telefoneConta = $stmt->fetchColumn();

$erros = [];
$metodos = ['MB WAY', 'Multibanco', 'Pagamento na entrega'];
$escolha = $_POST['morada_id'] ?? ($moradas ? (string)$moradas[0]['id'] : 'nova');
$nova = [
    'nome' => $_POST['nome'] ?? $cliente['nome'],
    'telefone' => $_POST['telefone'] ?? $telefoneConta,
    'morada' => $_POST['morada'] ?? '',
    'codigo_postal' => $_POST['codigo_postal'] ?? '',
    'cidade' => $_POST['cidade'] ?? '',
];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $metodo = $_POST['metodo_pagamento'] ?? '';
    $entrega = null;

    if (!csrf_valido()) $erros[] = 'Pedido inválido. Tenta novamente.';

    if ($escolha === 'nova') {
        $entrega = array_map('trim', $nova);
        if ($entrega['nome'] === '' || $entrega['morada'] === '' || $entrega['cidade'] === '') $erros[] = 'Preenche o nome, a morada e a cidade.';
        if (!preg_match('/^[29]\d{8}$/', $entrega['telefone'])) $erros[] = 'Telefone inválido (9 dígitos).';
        if (!preg_match('/^\d{4}-\d{3}$/', $entrega['codigo_postal'])) $erros[] = 'Código postal inválido (formato 0000-000).';
    } else {
        foreach ($moradas as $m) {
            if ((string)$m['id'] === $escolha) $entrega = $m;
        }
        if (!$entrega) $erros[] = 'Escolhe uma morada de entrega.';
    }
    if (!in_array($metodo, $metodos, true)) $erros[] = 'Escolhe um método de pagamento.';
    if (!isset($_POST['aceito_termos'])) $erros[] = 'Tens de aceitar os termos e condições.';

    if (!$erros) {
        try {
            $pdo->beginTransaction();

            // Confirmar stock de cada produto (bloqueia a linha até ao fim da transação)
            $verifica = $pdo->prepare("SELECT stock FROM produtos WHERE id = ? FOR UPDATE");
            foreach ($dados['itens'] as $item) {
                $verifica->execute([$item['id']]);
                if ((int)$verifica->fetchColumn() < $item['quantidade']) {
                    throw new RuntimeException('Já não há stock suficiente de "' . $item['nome'] . '".');
                }
            }

            // Voltar a confirmar o cupão e contar mais uma utilização
            if ($dados['cupao']) {
                $pdo->prepare("SELECT id FROM cupoes WHERE id = ? FOR UPDATE")->execute([$dados['cupao']['id']]);
                [$c, $erroCupao] = validar_cupao($pdo, $dados['cupao']['codigo'], $dados['subtotal']);
                if (!$c) {
                    throw new RuntimeException('O cupão deixou de ser válido: ' . $erroCupao);
                }
                $pdo->prepare("UPDATE cupoes SET usos = usos + 1 WHERE id = ?")->execute([$c['id']]);
            }

            $stmt = $pdo->prepare(
                "INSERT INTO encomendas (utilizador_id, nome, email, telefone, morada, codigo_postal, cidade, metodo_pagamento,
                                         subtotal, desconto, cupao_codigo, portes, total)
                 VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)"
            );
            $stmt->execute([
                $cliente['id'], $entrega['nome'], $cliente['email'], $entrega['telefone'], $entrega['morada'],
                $entrega['codigo_postal'], $entrega['cidade'], $metodo,
                $dados['subtotal'], $dados['desconto'], $dados['cupao']['codigo'] ?? null, $dados['portes'], $dados['total'],
            ]);
            $encomendaId = (int)$pdo->lastInsertId();

            $insItem = $pdo->prepare(
                "INSERT INTO encomenda_itens (encomenda_id, produto_id, nome_produto, preco, quantidade) VALUES (?, ?, ?, ?, ?)"
            );
            $baixaStock = $pdo->prepare("UPDATE produtos SET stock = stock - ? WHERE id = ?");
            foreach ($dados['itens'] as $item) {
                $insItem->execute([$encomendaId, $item['id'], $item['nome'], $item['preco'], $item['quantidade']]);
                $baixaStock->execute([$item['quantidade'], $item['id']]);
            }

            // Guardar a nova morada na conta, se o cliente pediu
            if ($escolha === 'nova' && isset($_POST['guardar_morada'])) {
                $pdo->prepare("INSERT INTO moradas (utilizador_id, etiqueta, nome, telefone, morada, codigo_postal, cidade, predefinida) VALUES (?, ?, ?, ?, ?, ?, ?, ?)")
                    ->execute([$cliente['id'], count($moradas) ? 'Outra' : 'Casa', $entrega['nome'], $entrega['telefone'],
                               $entrega['morada'], $entrega['codigo_postal'], $entrega['cidade'], count($moradas) ? 0 : 1]);
            }

            $pdo->commit();
            $_SESSION['carrinho'] = [];
            unset($_SESSION['cupao']);
            flash('sucesso', 'Encomenda nº ' . $encomendaId . ' registada com sucesso! Obrigado pela tua compra.');
            redirecionar('encomenda.php?id=' . $encomendaId);
        } catch (RuntimeException $ex) {
            $pdo->rollBack();
            $erros[] = $ex->getMessage();
        }
    }
}

$titulo = 'Finalizar encomenda';
require 'includes/header.php';
?>

<section class="cabecalho-pagina">
    <div class="contentor"><h1>Finalizar encomenda</h1></div>
</section>

<section class="contentor secao">
    <?php foreach ($erros as $err): ?><div class="alerta alerta-erro"><?= e($err) ?></div><?php endforeach; ?>

    <div class="carrinho-layout">
        <form method="post" class="caixa-form form-coluna" id="formCheckout">
            <?= csrf_campo() ?>
            <h3>Morada de entrega</h3>
            <div class="opcoes-morada">
                <?php foreach ($moradas as $m): ?>
                    <label class="opcao opcao-morada">
                        <input type="radio" name="morada_id" value="<?= (int)$m['id'] ?>" <?= $escolha === (string)$m['id'] ? 'checked' : '' ?>>
                        <span>
                            <strong><?= e($m['etiqueta']) ?></strong><?= $m['predefinida'] ? ' <em>predefinida</em>' : '' ?><br>
                            <?= e($m['nome']) ?> · <?= e($m['morada']) ?>, <?= e($m['codigo_postal']) ?> <?= e($m['cidade']) ?>
                        </span>
                    </label>
                <?php endforeach; ?>
                <label class="opcao opcao-morada">
                    <input type="radio" name="morada_id" value="nova" <?= $escolha === 'nova' ? 'checked' : '' ?>>
                    <span><strong>Usar outra morada</strong></span>
                </label>
            </div>

            <div class="nova-morada" id="novaMorada">
                <div class="duas-colunas">
                    <label>Nome de quem recebe
                        <input type="text" name="nome" value="<?= e($nova['nome']) ?>">
                    </label>
                    <label>Telefone
                        <input type="tel" name="telefone" placeholder="912345678" value="<?= e($nova['telefone']) ?>">
                    </label>
                </div>
                <label>Morada
                    <input type="text" name="morada" value="<?= e($nova['morada']) ?>">
                </label>
                <div class="duas-colunas">
                    <label>Código postal
                        <input type="text" name="codigo_postal" placeholder="0000-000" value="<?= e($nova['codigo_postal']) ?>">
                    </label>
                    <label>Cidade
                        <input type="text" name="cidade" value="<?= e($nova['cidade']) ?>">
                    </label>
                </div>
                <label class="check-linha">
                    <input type="checkbox" name="guardar_morada" checked>
                    <span>Guardar esta morada na minha conta</span>
                </label>
            </div>

            <h3>Pagamento</h3>
            <div class="opcoes-pagamento">
                <?php foreach ($metodos as $m): ?>
                    <label class="opcao">
                        <input type="radio" name="metodo_pagamento" value="<?= e($m) ?>" <?= (($_POST['metodo_pagamento'] ?? $metodos[0]) === $m) ? 'checked' : '' ?>>
                        <span><?= e($m) ?></span>
                    </label>
                <?php endforeach; ?>
            </div>

            <label class="check-linha">
                <input type="checkbox" name="aceito_termos" <?= isset($_POST['aceito_termos']) ? 'checked' : '' ?>>
                <span>Li e aceito os <a href="termos.php" target="_blank">termos e condições</a> e a <a href="devolucoes.php" target="_blank">política de devoluções</a>.</span>
            </label>

            <button class="btn btn-bloco">Confirmar encomenda · <?= preco($dados['total']) ?></button>
        </form>

        <aside class="resumo">
            <h3>A tua encomenda</h3>
            <?php foreach ($dados['itens'] as $item): ?>
                <div class="linha"><span><?= (int)$item['quantidade'] ?>× <?= e($item['nome']) ?></span><span><?= preco($item['subtotal']) ?></span></div>
            <?php endforeach; ?>
            <?php if ($dados['cupao']): ?>
                <div class="linha desconto"><span>Cupão <?= e($dados['cupao']['codigo']) ?></span><span>−<?= preco($dados['desconto']) ?></span></div>
            <?php endif; ?>
            <div class="linha"><span>Portes</span><span><?= $dados['portes'] > 0 ? preco($dados['portes']) : 'Grátis' ?></span></div>
            <div class="linha total"><span>Total</span><span><?= preco($dados['total']) ?></span></div>
            <a href="carrinho.php" class="link-claro">← Alterar carrinho ou cupão</a>
        </aside>
    </div>
</section>

<?php require 'includes/footer.php'; ?>
