<?php
require_once 'includes/auth.php';

$titulo = 'Painel';
$pagina = 'painel';

// Estatísticas rápidas
$stats = [
    'produtos'   => $pdo->query("SELECT COUNT(*) FROM produtos")->fetchColumn(),
    'encomendas' => $pdo->query("SELECT COUNT(*) FROM encomendas")->fetchColumn(),
    'clientes'   => $pdo->query("SELECT COUNT(*) FROM utilizadores")->fetchColumn(),
    'faturado'   => $pdo->query("SELECT COALESCE(SUM(total),0) FROM encomendas WHERE estado <> 'Cancelada'")->fetchColumn(),
];
$pendentes = $pdo->query("SELECT COUNT(*) FROM encomendas WHERE estado = 'Pendente'")->fetchColumn();

$ultimas = $pdo->query(
    "SELECT e.*, u.email FROM encomendas e JOIN utilizadores u ON u.id = e.utilizador_id
     ORDER BY e.criado_em DESC LIMIT 6"
)->fetchAll();

$stockBaixo = $pdo->query("SELECT id, nome, marca, stock, imagem FROM produtos WHERE stock <= 5 ORDER BY stock ASC LIMIT 6")->fetchAll();

require 'includes/header.php';
?>

<div class="stats">
    <div class="stat"><span>Produtos</span><strong><?= (int)$stats['produtos'] ?></strong></div>
    <div class="stat"><span>Encomendas</span><strong><?= (int)$stats['encomendas'] ?></strong><small><?= (int)$pendentes ?> pendentes</small></div>
    <div class="stat"><span>Clientes</span><strong><?= (int)$stats['clientes'] ?></strong></div>
    <div class="stat destaque"><span>Total faturado</span><strong><?= preco($stats['faturado']) ?></strong></div>
</div>

<div class="duas-col">
    <section class="painel">
        <div class="painel-topo"><h2>Últimas encomendas</h2><a href="encomendas.php">Ver todas →</a></div>
        <?php if ($ultimas): ?>
            <table class="tabela">
                <thead><tr><th>Nº</th><th>Cliente</th><th>Total</th><th>Estado</th></tr></thead>
                <tbody>
                <?php foreach ($ultimas as $enc): ?>
                    <tr>
                        <td><a href="encomendas.php?id=<?= (int)$enc['id'] ?>">#<?= (int)$enc['id'] ?></a></td>
                        <td><?= e($enc['nome']) ?></td>
                        <td><?= preco($enc['total']) ?></td>
                        <td><span class="estado estado-<?= e(strtolower(str_replace(' ', '-', $enc['estado']))) ?>"><?= e($enc['estado']) ?></span></td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        <?php else: ?>
            <p class="vazio-txt">Ainda não há encomendas.</p>
        <?php endif; ?>
    </section>

    <section class="painel">
        <div class="painel-topo"><h2>Stock baixo</h2><a href="produtos.php">Produtos →</a></div>
        <?php if ($stockBaixo): ?>
            <ul class="lista-mini">
                <?php foreach ($stockBaixo as $p): ?>
                    <li>
                        <img src="<?= e(img_produto($p['imagem'], RAIZ)) ?>" alt="">
                        <div><strong><?= e($p['nome']) ?></strong><span><?= e($p['marca']) ?></span></div>
                        <a href="produto_form.php?id=<?= (int)$p['id'] ?>" class="pill <?= $p['stock'] == 0 ? 'pill-erro' : '' ?>"><?= (int)$p['stock'] ?> un.</a>
                    </li>
                <?php endforeach; ?>
            </ul>
        <?php else: ?>
            <p class="vazio-txt">Todos os produtos têm stock suficiente.</p>
        <?php endif; ?>
    </section>
</div>

<?php require 'includes/footer.php'; ?>
