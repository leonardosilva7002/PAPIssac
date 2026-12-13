<?php
require_once 'includes/init.php';
$cliente = exigir_login();

$id = (int)($_GET['id'] ?? 0);

// Só mostra encomendas do próprio cliente
$stmt = $pdo->prepare("SELECT * FROM encomendas WHERE id = ? AND utilizador_id = ?");
$stmt->execute([$id, $cliente['id']]);
$enc = $stmt->fetch();

if (!$enc) {
    require '404.php';
    exit;
}

// O cliente pode cancelar enquanto a encomenda estiver "Pendente" (o stock é reposto)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['acao'] ?? '') === 'cancelar' && csrf_valido()) {
    if ($enc['estado'] === 'Pendente') {
        $pdo->beginTransaction();
        $pdo->prepare("UPDATE encomendas SET estado = 'Cancelada' WHERE id = ?")->execute([$id]);
        $pdo->prepare(
            "UPDATE produtos p JOIN encomenda_itens i ON i.produto_id = p.id
             SET p.stock = p.stock + i.quantidade WHERE i.encomenda_id = ?"
        )->execute([$id]);
        $pdo->commit();
        flash('sucesso', 'A encomenda #' . $id . ' foi cancelada.');
    }
    redirecionar('encomenda.php?id=' . $id);
}

$stmt = $pdo->prepare(
    "SELECT i.*, p.imagem FROM encomenda_itens i LEFT JOIN produtos p ON p.id = i.produto_id WHERE i.encomenda_id = ?"
);
$stmt->execute([$id]);
$itens = $stmt->fetchAll();

// Passos do envio (para a barra de progresso)
$passos = ['Pendente', 'Em preparação', 'Enviada', 'Entregue'];
$passoAtual = array_search($enc['estado'], $passos, true);

// Valores da fatura (os preços já incluem IVA)
$iva = $enc['total'] - $enc['total'] / (1 + TAXA_IVA / 100);
$numeroFatura = 'FT ' . date('Y', strtotime($enc['criado_em'])) . '/' . str_pad($enc['id'], 5, '0', STR_PAD_LEFT);

$titulo = 'Encomenda #' . $id;
$seccaoConta = 'encomendas';
require 'includes/header.php';
?>

<section class="contentor secao conta-layout">
    <?php require 'includes/conta_menu.php'; ?>

    <div class="conta-conteudo">
        <?php mostrar_flash(); ?>
        <div class="nao-imprimir">
            <a href="conta.php" class="link-seta">← Todas as encomendas</a>
            <div class="encomenda-topo">
                <div>
                    <h1 class="titulo-conta">Encomenda #<?= $id ?></h1>
                    <p class="sub">Feita a <?= data_pt($enc['criado_em'], true) ?></p>
                </div>
                <span class="estado <?= classe_estado($enc['estado']) ?>"><?= e($enc['estado']) ?></span>
            </div>

            <?php if ($passoAtual !== false): ?>
                <ol class="progresso">
                    <?php foreach ($passos as $i => $passo): ?>
                        <li class="<?= $i <= $passoAtual ? 'feito' : '' ?>"><span><?= $i + 1 ?></span><?= e($passo) ?></li>
                    <?php endforeach; ?>
                </ol>
            <?php endif; ?>

            <?php if ($enc['codigo_envio']): ?>
                <div class="alerta alerta-info fixo">Código de envio: <strong><?= e($enc['codigo_envio']) ?></strong></div>
            <?php endif; ?>

            <div class="acoes-encomenda">
                <button type="button" class="btn" data-imprimir>Imprimir / guardar fatura em PDF</button>
                <?php if ($enc['estado'] === 'Pendente'): ?>
                    <form method="post" data-confirmar="Cancelar a encomenda #<?= $id ?>?">
                        <?= csrf_campo() ?>
                        <input type="hidden" name="acao" value="cancelar">
                        <button class="btn btn-contorno">Cancelar encomenda</button>
                    </form>
                <?php endif; ?>
            </div>
        </div>

        <!-- FATURA (é a única parte que aparece ao imprimir) -->
        <div class="fatura">
            <div class="fatura-topo">
                <div>
                    <div class="logo">Âmbar<span>perfumaria</span></div>
                    <p>Avenida da Liberdade, 120<br>4710-249 Braga · geral@ambar.pt</p>
                </div>
                <div class="fatura-numero">
                    <h2>Fatura</h2>
                    <p><strong><?= e($numeroFatura) ?></strong><br>Data: <?= data_pt($enc['criado_em']) ?><br>Encomenda #<?= $id ?></p>
                </div>
            </div>

            <div class="fatura-cliente">
                <div>
                    <h4>Cliente</h4>
                    <p><?= e($enc['nome']) ?><br><?= e($enc['email']) ?><br>NIF: Consumidor final</p>
                </div>
                <div>
                    <h4>Morada de entrega</h4>
                    <p><?= e($enc['morada']) ?><br><?= e($enc['codigo_postal']) ?> <?= e($enc['cidade']) ?><br>Tel.: <?= e($enc['telefone']) ?></p>
                </div>
                <div>
                    <h4>Pagamento</h4>
                    <p><?= e($enc['metodo_pagamento']) ?></p>
                </div>
            </div>

            <table class="fatura-tabela">
                <thead><tr><th>Produto</th><th>Qtd.</th><th>Preço unit.</th><th>Total</th></tr></thead>
                <tbody>
                <?php foreach ($itens as $it): ?>
                    <tr>
                        <td>
                            <div class="fatura-produto">
                                <img src="<?= e(img_produto($it['imagem'])) ?>" alt="">
                                <?php if ($it['produto_id']): ?>
                                    <a href="produto.php?id=<?= (int)$it['produto_id'] ?>"><?= e($it['nome_produto']) ?></a>
                                <?php else: ?>
                                    <?= e($it['nome_produto']) ?>
                                <?php endif; ?>
                            </div>
                        </td>
                        <td><?= (int)$it['quantidade'] ?></td>
                        <td><?= preco($it['preco']) ?></td>
                        <td><?= preco($it['preco'] * $it['quantidade']) ?></td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>

            <div class="fatura-totais">
                <div class="linha"><span>Subtotal</span><span><?= preco($enc['subtotal']) ?></span></div>
                <?php if ($enc['desconto'] > 0): ?>
                    <div class="linha desconto"><span>Desconto<?= $enc['cupao_codigo'] ? ' (' . e($enc['cupao_codigo']) . ')' : '' ?></span><span>−<?= preco($enc['desconto']) ?></span></div>
                <?php endif; ?>
                <div class="linha"><span>Portes</span><span><?= $enc['portes'] > 0 ? preco($enc['portes']) : 'Grátis' ?></span></div>
                <div class="linha total"><span>Total</span><span><?= preco($enc['total']) ?></span></div>
                <div class="linha iva"><span>IVA incluído (<?= TAXA_IVA ?>%)</span><span><?= preco($iva) ?></span></div>
            </div>

            <p class="fatura-nota">Documento de demonstração gerado pela loja Âmbar Perfumaria (projeto PAP). Sem validade fiscal.</p>
        </div>
    </div>
</section>

<?php require 'includes/footer.php'; ?>
