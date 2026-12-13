<?php
require_once 'includes/init.php';

$_SESSION['carrinho'] = $_SESSION['carrinho'] ?? [];

// Ações do carrinho (adicionar / atualizar / remover / esvaziar)
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!csrf_valido()) {
        flash('erro', 'Pedido inválido. Tenta novamente.');
        redirecionar('carrinho.php');
    }

    $acao = $_POST['acao'] ?? '';
    $id   = (int)($_POST['id'] ?? 0);

    if ($acao === 'adicionar' && $id > 0) {
        $stmt = $pdo->prepare("SELECT nome, stock FROM produtos WHERE id = ? AND ativo = 1");
        $stmt->execute([$id]);
        $p = $stmt->fetch();
        if ($p && $p['stock'] > 0) {
            $qtd = max(1, (int)($_POST['quantidade'] ?? 1));
            $nova = ($_SESSION['carrinho'][$id] ?? 0) + $qtd;
            $_SESSION['carrinho'][$id] = min($nova, (int)$p['stock']);
            flash('sucesso', '"' . $p['nome'] . '" foi adicionado ao carrinho.');
        }
    } elseif ($acao === 'atualizar') {
        foreach ($_POST['qtd'] ?? [] as $pid => $q) {
            $pid = (int)$pid;
            $q = (int)$q;
            if ($q <= 0) {
                unset($_SESSION['carrinho'][$pid]);
            } else {
                $_SESSION['carrinho'][$pid] = $q;
            }
        }
        flash('sucesso', 'Carrinho atualizado.');
    } elseif ($acao === 'remover') {
        unset($_SESSION['carrinho'][$id]);
        flash('sucesso', 'Produto removido do carrinho.');
    } elseif ($acao === 'esvaziar') {
        $_SESSION['carrinho'] = [];
    } elseif ($acao === 'cupao') {
        // Aplicar cupão de desconto
        $codigo = strtoupper(trim($_POST['codigo'] ?? ''));
        [$c, $erro] = validar_cupao($pdo, $codigo, (float)carrinho_detalhes($pdo)['total']);
        if ($c) {
            $_SESSION['cupao'] = $c['codigo'];
            flash('sucesso', 'Cupão ' . $c['codigo'] . ' aplicado: ' . $c['descricao'] . '.');
        } else {
            flash('erro', $erro);
        }
    } elseif ($acao === 'remover_cupao') {
        unset($_SESSION['cupao']);
        flash('sucesso', 'Cupão removido.');
    }
    redirecionar('carrinho.php');
}

$cupaoAntes = $_SESSION['cupao'] ?? null;
$dados = calcular_totais($pdo);
if ($cupaoAntes && !$dados['cupao']) {
    flash('erro', 'O cupão ' . $cupaoAntes . ' foi removido: ' . $dados['erro_cupao']);
}

$titulo = 'Carrinho';
require 'includes/header.php';
?>

<section class="cabecalho-pagina">
    <div class="contentor"><h1>O teu carrinho</h1></div>
</section>

<section class="contentor secao">
    <?php mostrar_flash(); ?>

    <?php if (!$dados['itens']): ?>
        <div class="vazio">
            <h3>O carrinho está vazio</h3>
            <p>Ainda não escolheste nenhum perfume.</p>
            <a href="loja.php" class="btn">Ir para a loja</a>
        </div>
    <?php else: ?>
        <div class="carrinho-layout">
            <form method="post" class="carrinho-lista">
                <?= csrf_campo() ?>
                <input type="hidden" name="acao" value="atualizar">
                <?php foreach ($dados['itens'] as $item): ?>
                    <div class="carrinho-item">
                        <img src="<?= e(img_produto($item['imagem'])) ?>" alt="<?= e($item['nome']) ?>">
                        <div class="carrinho-item-info">
                            <span class="marca"><?= e($item['marca']) ?></span>
                            <a href="produto.php?id=<?= (int)$item['id'] ?>"><strong><?= e($item['nome']) ?></strong></a>
                            <span class="volume"><?= (int)$item['volume_ml'] ?> ml · <?= preco($item['preco']) ?></span>
                        </div>
                        <input type="number" name="qtd[<?= (int)$item['id'] ?>]" value="<?= (int)$item['quantidade'] ?>" min="0" max="<?= (int)$item['stock'] ?>" class="input-qtd">
                        <strong class="subtotal"><?= preco($item['subtotal']) ?></strong>
                        <button type="submit" form="remover<?= (int)$item['id'] ?>" class="btn-remover" title="Remover">×</button>
                    </div>
                <?php endforeach; ?>
                <div class="carrinho-botoes">
                    <a href="loja.php" class="link-seta">← Continuar a comprar</a>
                    <button class="btn btn-contorno">Atualizar quantidades</button>
                </div>
            </form>

            <?php // Formulários de remover (fora do formulário principal) ?>
            <?php foreach ($dados['itens'] as $item): ?>
                <form method="post" id="remover<?= (int)$item['id'] ?>" hidden>
                    <?= csrf_campo() ?>
                    <input type="hidden" name="acao" value="remover">
                    <input type="hidden" name="id" value="<?= (int)$item['id'] ?>">
                </form>
            <?php endforeach; ?>

            <aside class="resumo">
                <h3>Resumo</h3>
                <div class="linha"><span>Subtotal</span><span><?= preco($dados['subtotal']) ?></span></div>
                <?php if ($dados['cupao']): ?>
                    <div class="linha desconto">
                        <span>Cupão <?= e($dados['cupao']['codigo']) ?>
                            <form method="post" class="inline">
                                <?= csrf_campo() ?>
                                <input type="hidden" name="acao" value="remover_cupao">
                                <button class="link-remover" title="Remover cupão">remover</button>
                            </form>
                        </span>
                        <span>−<?= preco($dados['desconto']) ?></span>
                    </div>
                <?php endif; ?>
                <div class="linha"><span>Portes</span><span><?= $dados['portes'] > 0 ? preco($dados['portes']) : 'Grátis' ?></span></div>
                <?php if ($dados['portes'] > 0): ?>
                    <p class="nota-portes">Faltam <?= preco(PORTES_GRATIS_A_PARTIR - ($dados['subtotal'] - $dados['desconto'])) ?> para portes grátis.</p>
                <?php endif; ?>
                <div class="linha total"><span>Total</span><span><?= preco($dados['total']) ?></span></div>

                <?php if (!$dados['cupao']): ?>
                    <form method="post" class="form-cupao">
                        <?= csrf_campo() ?>
                        <input type="hidden" name="acao" value="cupao">
                        <input type="text" name="codigo" placeholder="Código do cupão" required maxlength="30">
                        <button class="btn-cupao">Aplicar</button>
                    </form>
                <?php endif; ?>

                <a href="checkout.php" class="btn btn-bloco">Finalizar encomenda</a>
                <p class="nota-iva">Preços com IVA incluído.</p>
            </aside>
        </div>
    <?php endif; ?>
</section>

<?php require 'includes/footer.php'; ?>
