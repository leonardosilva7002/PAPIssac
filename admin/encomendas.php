<?php
require_once 'includes/auth.php';

$estados = ['Pendente', 'Em preparação', 'Enviada', 'Entregue', 'Cancelada'];

// Mudar o estado de uma encomenda
if ($_SERVER['REQUEST_METHOD'] === 'POST' && csrf_valido()) {
    $id = (int)($_POST['id'] ?? 0);
    $novo = $_POST['estado'] ?? '';

    if (in_array($novo, $estados, true)) {
        $stmt = $pdo->prepare("SELECT estado FROM encomendas WHERE id = ?");
        $stmt->execute([$id]);
        $atual = $stmt->fetchColumn();

        if ($atual !== false && $atual !== $novo) {
            $pdo->beginTransaction();
            $pdo->prepare("UPDATE encomendas SET estado = ? WHERE id = ?")->execute([$novo, $id]);

            // Cancelar devolve o stock; reativar uma cancelada volta a retirar
            if ($novo === 'Cancelada' || $atual === 'Cancelada') {
                $sinal = $novo === 'Cancelada' ? '+' : '-';
                $pdo->prepare(
                    "UPDATE produtos p JOIN encomenda_itens i ON i.produto_id = p.id
                     SET p.stock = GREATEST(0, p.stock $sinal i.quantidade) WHERE i.encomenda_id = ?"
                )->execute([$id]);
            }
            $pdo->commit();
            flash('sucesso', 'Encomenda #' . $id . ' passou para "' . $novo . '".');
        }
    }
    redirecionar('encomendas.php?id=' . $id);
}

$titulo = 'Encomendas';
$pagina = 'encomendas';

/* ---------- Detalhe de uma encomenda ---------- */
$id = (int)($_GET['id'] ?? 0);
if ($id > 0) {
    $stmt = $pdo->prepare("SELECT e.*, u.email FROM encomendas e JOIN utilizadores u ON u.id = e.utilizador_id WHERE e.id = ?");
    $stmt->execute([$id]);
    $enc = $stmt->fetch();
    if (!$enc) {
        redirecionar('encomendas.php');
    }
    $stmt = $pdo->prepare(
        "SELECT i.*, p.imagem FROM encomenda_itens i LEFT JOIN produtos p ON p.id = i.produto_id WHERE i.encomenda_id = ?"
    );
    $stmt->execute([$id]);
    $itens = $stmt->fetchAll();

    $titulo = 'Encomenda #' . $id;
    require 'includes/header.php';
    ?>
    <a href="encomendas.php" class="voltar-link">← Todas as encomendas</a>
    <div class="duas-col">
        <section class="painel">
            <h2>Produtos</h2>
            <ul class="lista-mini">
                <?php foreach ($itens as $it): ?>
                    <li>
                        <img src="<?= e(img_produto($it['imagem'], RAIZ)) ?>" alt="">
                        <div><strong><?= e($it['nome_produto']) ?></strong><span><?= (int)$it['quantidade'] ?> × <?= preco($it['preco']) ?></span></div>
                        <strong><?= preco($it['preco'] * $it['quantidade']) ?></strong>
                    </li>
                <?php endforeach; ?>
            </ul>
            <p class="total-enc">Total (com portes): <strong><?= preco($enc['total']) ?></strong></p>
        </section>

        <section class="painel">
            <h2>Cliente e entrega</h2>
            <dl class="dados">
                <dt>Nome</dt><dd><?= e($enc['nome']) ?></dd>
                <dt>Email</dt><dd><?= e($enc['email']) ?></dd>
                <dt>Telefone</dt><dd><?= e($enc['telefone']) ?></dd>
                <dt>Morada</dt><dd><?= e($enc['morada']) ?><br><?= e($enc['codigo_postal']) ?> <?= e($enc['cidade']) ?></dd>
                <dt>Pagamento</dt><dd><?= e($enc['metodo_pagamento']) ?></dd>
                <dt>Data</dt><dd><?= date('d/m/Y H:i', strtotime($enc['criado_em'])) ?></dd>
            </dl>

            <form method="post" class="linha-form">
                <?= csrf_campo() ?>
                <input type="hidden" name="id" value="<?= $id ?>">
                <select name="estado">
                    <?php foreach ($estados as $es): ?>
                        <option <?= $enc['estado'] === $es ? 'selected' : '' ?>><?= $es ?></option>
                    <?php endforeach; ?>
                </select>
                <button class="btn">Atualizar estado</button>
            </form>
        </section>
    </div>
    <?php
    require 'includes/footer.php';
    exit;
}

/* ---------- Lista de encomendas ---------- */
$filtro = $_GET['estado'] ?? '';
if (in_array($filtro, $estados, true)) {
    $stmt = $pdo->prepare("SELECT * FROM encomendas WHERE estado = ? ORDER BY criado_em DESC");
    $stmt->execute([$filtro]);
} else {
    $stmt = $pdo->query("SELECT * FROM encomendas ORDER BY criado_em DESC");
}
$encomendas = $stmt->fetchAll();

require 'includes/header.php';
?>

<div class="filtro-estados">
    <a href="encomendas.php" class="<?= $filtro === '' ? 'ativo' : '' ?>">Todas</a>
    <?php foreach ($estados as $es): ?>
        <a href="encomendas.php?estado=<?= urlencode($es) ?>" class="<?= $filtro === $es ? 'ativo' : '' ?>"><?= $es ?></a>
    <?php endforeach; ?>
</div>

<section class="painel">
    <?php if ($encomendas): ?>
    <div class="tabela-scroll">
        <table class="tabela">
            <thead><tr><th>Nº</th><th>Data</th><th>Cliente</th><th>Cidade</th><th>Pagamento</th><th>Total</th><th>Estado</th><th></th></tr></thead>
            <tbody>
            <?php foreach ($encomendas as $enc): ?>
                <tr>
                    <td>#<?= (int)$enc['id'] ?></td>
                    <td><?= date('d/m/Y', strtotime($enc['criado_em'])) ?></td>
                    <td><?= e($enc['nome']) ?></td>
                    <td><?= e($enc['cidade']) ?></td>
                    <td><?= e($enc['metodo_pagamento']) ?></td>
                    <td><?= preco($enc['total']) ?></td>
                    <td><span class="estado estado-<?= e(strtolower(str_replace(' ', '-', $enc['estado']))) ?>"><?= e($enc['estado']) ?></span></td>
                    <td><a href="encomendas.php?id=<?= (int)$enc['id'] ?>" class="btn-peq">Ver</a></td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
    <?php else: ?>
        <p class="vazio-txt">Sem encomendas.</p>
    <?php endif; ?>
</section>

<?php require 'includes/footer.php'; ?>
