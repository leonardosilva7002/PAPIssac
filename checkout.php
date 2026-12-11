<?php
require_once 'includes/init.php';

// Só clientes com sessão iniciada podem encomendar
if (!$cliente) {
    flash('info', 'Inicia sessão para finalizar a encomenda.');
    redirecionar('login.php?voltar=checkout.php');
}

$dados = carrinho_detalhes($pdo);
if (!$dados['itens']) {
    redirecionar('carrinho.php');
}
$portes = $dados['total'] >= 60 ? 0 : 4.90;

// Dados do cliente para preencher o formulário
$stmt = $pdo->prepare("SELECT * FROM utilizadores WHERE id = ?");
$stmt->execute([$cliente['id']]);
$u = $stmt->fetch();

$erros = [];
$metodos = ['MB WAY', 'Multibanco', 'Pagamento na entrega'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $nome     = trim($_POST['nome'] ?? '');
    $telefone = trim($_POST['telefone'] ?? '');
    $morada   = trim($_POST['morada'] ?? '');
    $cp       = trim($_POST['codigo_postal'] ?? '');
    $cidade   = trim($_POST['cidade'] ?? '');
    $metodo   = $_POST['metodo_pagamento'] ?? '';

    if (!csrf_valido()) $erros[] = 'Pedido inválido. Tenta novamente.';
    if ($nome === '' || $morada === '' || $cidade === '') $erros[] = 'Preenche o nome, morada e cidade.';
    if (!preg_match('/^9\d{8}$|^2\d{8}$/', $telefone)) $erros[] = 'Telefone inválido (9 dígitos).';
    if (!preg_match('/^\d{4}-\d{3}$/', $cp)) $erros[] = 'Código postal inválido (formato 0000-000).';
    if (!in_array($metodo, $metodos, true)) $erros[] = 'Escolhe um método de pagamento.';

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

            $stmt = $pdo->prepare(
                "INSERT INTO encomendas (utilizador_id, nome, telefone, morada, codigo_postal, cidade, metodo_pagamento, total)
                 VALUES (?, ?, ?, ?, ?, ?, ?, ?)"
            );
            $stmt->execute([$cliente['id'], $nome, $telefone, $morada, $cp, $cidade, $metodo, $dados['total'] + $portes]);
            $encomendaId = (int)$pdo->lastInsertId();

            $insItem = $pdo->prepare(
                "INSERT INTO encomenda_itens (encomenda_id, produto_id, nome_produto, preco, quantidade) VALUES (?, ?, ?, ?, ?)"
            );
            $baixaStock = $pdo->prepare("UPDATE produtos SET stock = stock - ? WHERE id = ?");
            foreach ($dados['itens'] as $item) {
                $insItem->execute([$encomendaId, $item['id'], $item['nome'], $item['preco'], $item['quantidade']]);
                $baixaStock->execute([$item['quantidade'], $item['id']]);
            }

            // Guardar a morada na conta para a próxima vez
            $pdo->prepare("UPDATE utilizadores SET telefone = ?, morada = ?, codigo_postal = ?, cidade = ? WHERE id = ?")
                ->execute([$telefone, $morada, $cp, $cidade, $cliente['id']]);

            $pdo->commit();
            $_SESSION['carrinho'] = [];
            flash('sucesso', 'Encomenda nº ' . $encomendaId . ' registada com sucesso! Obrigado pela tua compra.');
            redirecionar('conta.php');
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
        <form method="post" class="caixa-form">
            <?= csrf_campo() ?>
            <h3>Dados de entrega</h3>
            <label>Nome completo
                <input type="text" name="nome" required value="<?= e($_POST['nome'] ?? $u['nome']) ?>">
            </label>
            <label>Telefone
                <input type="tel" name="telefone" required placeholder="912345678" value="<?= e($_POST['telefone'] ?? $u['telefone']) ?>">
            </label>
            <label>Morada
                <input type="text" name="morada" required value="<?= e($_POST['morada'] ?? $u['morada']) ?>">
            </label>
            <div class="duas-colunas">
                <label>Código postal
                    <input type="text" name="codigo_postal" required placeholder="0000-000" value="<?= e($_POST['codigo_postal'] ?? $u['codigo_postal']) ?>">
                </label>
                <label>Cidade
                    <input type="text" name="cidade" required value="<?= e($_POST['cidade'] ?? $u['cidade']) ?>">
                </label>
            </div>

            <h3>Pagamento</h3>
            <div class="opcoes-pagamento">
                <?php foreach ($metodos as $i => $m): ?>
                    <label class="opcao">
                        <input type="radio" name="metodo_pagamento" value="<?= e($m) ?>" <?= (($_POST['metodo_pagamento'] ?? $metodos[0]) === $m) ? 'checked' : '' ?>>
                        <span><?= e($m) ?></span>
                    </label>
                <?php endforeach; ?>
            </div>

            <button class="btn btn-bloco">Confirmar encomenda · <?= preco($dados['total'] + $portes) ?></button>
        </form>

        <aside class="resumo">
            <h3>A tua encomenda</h3>
            <?php foreach ($dados['itens'] as $item): ?>
                <div class="linha"><span><?= (int)$item['quantidade'] ?>× <?= e($item['nome']) ?></span><span><?= preco($item['subtotal']) ?></span></div>
            <?php endforeach; ?>
            <div class="linha"><span>Portes</span><span><?= $portes > 0 ? preco($portes) : 'Grátis' ?></span></div>
            <div class="linha total"><span>Total</span><span><?= preco($dados['total'] + $portes) ?></span></div>
        </aside>
    </div>
</section>

<?php require 'includes/footer.php'; ?>
