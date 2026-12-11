<?php
require_once 'includes/auth.php';

$titulo = 'Produtos';
$pagina = 'produtos';

$q = trim($_GET['q'] ?? '');
if ($q !== '') {
    $stmt = $pdo->prepare(
        "SELECT p.*, c.nome AS categoria FROM produtos p LEFT JOIN categorias c ON c.id = p.categoria_id
         WHERE p.nome LIKE ? OR p.marca LIKE ? ORDER BY p.id DESC"
    );
    $stmt->execute(["%$q%", "%$q%"]);
} else {
    $stmt = $pdo->query(
        "SELECT p.*, c.nome AS categoria FROM produtos p LEFT JOIN categorias c ON c.id = p.categoria_id ORDER BY p.id DESC"
    );
}
$produtos = $stmt->fetchAll();

require 'includes/header.php';
?>

<div class="acoes-topo">
    <form method="get" class="pesquisa">
        <input type="search" name="q" placeholder="Pesquisar por nome ou marca..." value="<?= e($q) ?>">
    </form>
    <a href="produto_form.php" class="btn">+ Novo produto</a>
</div>

<section class="painel">
    <?php if ($produtos): ?>
    <div class="tabela-scroll">
        <table class="tabela">
            <thead>
                <tr><th>Imagem</th><th>Produto</th><th>Categoria</th><th>Preço</th><th>Stock</th><th>Estado</th><th></th></tr>
            </thead>
            <tbody>
            <?php foreach ($produtos as $p): ?>
                <tr>
                    <td><img class="thumb" src="<?= e(img_produto($p['imagem'], RAIZ)) ?>" alt=""></td>
                    <td>
                        <strong><?= e($p['nome']) ?></strong><br>
                        <small><?= e($p['marca']) ?> · <?= (int)$p['volume_ml'] ?> ml · <?= e($p['genero']) ?></small>
                    </td>
                    <td><?= e($p['categoria'] ?? '—') ?></td>
                    <td><?= preco($p['preco']) ?></td>
                    <td><span class="pill <?= $p['stock'] == 0 ? 'pill-erro' : ($p['stock'] <= 5 ? 'pill-aviso' : '') ?>"><?= (int)$p['stock'] ?></span></td>
                    <td>
                        <?= $p['ativo'] ? '<span class="pill pill-ok">Visível</span>' : '<span class="pill">Oculto</span>' ?>
                        <?= $p['destaque'] ? '<span class="pill pill-ambar">Destaque</span>' : '' ?>
                    </td>
                    <td class="acoes">
                        <a href="produto_form.php?id=<?= (int)$p['id'] ?>" class="btn-peq">Editar</a>
                        <form action="produto_apagar.php" method="post" class="confirmar" data-msg="Apagar o produto &quot;<?= e($p['nome']) ?>&quot; e as suas imagens?">
                            <?= csrf_campo() ?>
                            <input type="hidden" name="id" value="<?= (int)$p['id'] ?>">
                            <button class="btn-peq btn-perigo">Apagar</button>
                        </form>
                    </td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
    <?php else: ?>
        <p class="vazio-txt">Nenhum produto encontrado.</p>
    <?php endif; ?>
</section>

<?php require 'includes/footer.php'; ?>
