<?php
require_once 'includes/auth.php';

$titulo = 'Painel';
$pagina = 'painel';

// Vendas válidas = encomendas que não foram canceladas
$valida = "estado <> 'Cancelada'";

$stats = [
    'vendas_mes'   => $pdo->query("SELECT COALESCE(SUM(total),0) FROM encomendas WHERE $valida AND criado_em >= DATE_FORMAT(CURDATE(), '%Y-%m-01')")->fetchColumn(),
    'vendas_total' => $pdo->query("SELECT COALESCE(SUM(total),0) FROM encomendas WHERE $valida")->fetchColumn(),
    'encomendas'   => $pdo->query("SELECT COUNT(*) FROM encomendas")->fetchColumn(),
    'pendentes'    => $pdo->query("SELECT COUNT(*) FROM encomendas WHERE estado = 'Pendente'")->fetchColumn(),
    'ticket'       => $pdo->query("SELECT COALESCE(AVG(total),0) FROM encomendas WHERE $valida")->fetchColumn(),
    'clientes'     => $pdo->query("SELECT COUNT(*) FROM utilizadores")->fetchColumn(),
    'novos'        => $pdo->query("SELECT COUNT(*) FROM utilizadores WHERE criado_em >= DATE_FORMAT(CURDATE(), '%Y-%m-01')")->fetchColumn(),
];

// Vendas dos últimos 14 dias (os dias sem vendas aparecem a zero)
$stmt = $pdo->query(
    "SELECT DATE(criado_em) AS dia, SUM(total) AS valor, COUNT(*) AS n FROM encomendas
     WHERE $valida AND criado_em >= CURDATE() - INTERVAL 13 DAY GROUP BY DATE(criado_em)"
);
$porDia = [];
foreach ($stmt->fetchAll() as $l) {
    $porDia[$l['dia']] = $l;
}
$dias = [];
for ($i = 13; $i >= 0; $i--) {
    $d = date('Y-m-d', strtotime("-$i days"));
    $dias[] = ['dia' => $d, 'valor' => (float)($porDia[$d]['valor'] ?? 0), 'n' => (int)($porDia[$d]['n'] ?? 0)];
}
$maxDia = max(1, max(array_column($dias, 'valor')));
$total14 = array_sum(array_column($dias, 'valor'));

// Perfumes mais vendidos
$top = $pdo->query(
    "SELECT i.nome_produto, SUM(i.quantidade) AS qtd, SUM(i.quantidade * i.preco) AS valor
     FROM encomenda_itens i JOIN encomendas e ON e.id = i.encomenda_id
     WHERE e.estado <> 'Cancelada' GROUP BY i.nome_produto ORDER BY qtd DESC, valor DESC LIMIT 5"
)->fetchAll();
$maxTop = $top ? max(array_column($top, 'qtd')) : 1;

$ultimas = $pdo->query("SELECT * FROM encomendas ORDER BY criado_em DESC LIMIT 6")->fetchAll();

// Alertas de stock: esgotados e com 5 ou menos unidades
$stockBaixo = $pdo->query("SELECT id, nome, marca, stock, imagem FROM produtos WHERE stock <= 5 AND ativo = 1 ORDER BY stock ASC LIMIT 6")->fetchAll();
$esgotados = (int)$pdo->query("SELECT COUNT(*) FROM produtos WHERE stock = 0 AND ativo = 1")->fetchColumn();
$mensagensNovas = (int)$pdo->query("SELECT COUNT(*) FROM mensagens WHERE lida = 0")->fetchColumn();

require 'includes/header.php';
?>

<?php if ($esgotados || $stats['pendentes'] || $mensagensNovas): ?>
<div class="alertas-painel">
    <?php if ($esgotados): ?><a href="produtos.php" class="alerta-card erro"><strong><?= $esgotados ?></strong> perfume<?= $esgotados > 1 ? 's' : '' ?> esgotado<?= $esgotados > 1 ? 's' : '' ?></a><?php endif; ?>
    <?php if ($stats['pendentes']): ?><a href="encomendas.php?estado=Pendente" class="alerta-card aviso"><strong><?= (int)$stats['pendentes'] ?></strong> encomenda<?= $stats['pendentes'] > 1 ? 's' : '' ?> por tratar</a><?php endif; ?>
    <?php if ($mensagensNovas): ?><a href="mensagens.php" class="alerta-card info"><strong><?= $mensagensNovas ?></strong> mensage<?= $mensagensNovas > 1 ? 'ns' : 'm' ?> por ler</a><?php endif; ?>
</div>
<?php endif; ?>

<div class="stats">
    <div class="stat destaque"><span>Vendas este mês</span><strong><?= preco($stats['vendas_mes']) ?></strong><small>Total: <?= preco($stats['vendas_total']) ?></small></div>
    <div class="stat"><span>Encomendas</span><strong><?= (int)$stats['encomendas'] ?></strong><small><?= (int)$stats['pendentes'] ?> pendentes</small></div>
    <div class="stat"><span>Valor médio</span><strong><?= preco($stats['ticket']) ?></strong><small>por encomenda</small></div>
    <div class="stat"><span>Clientes</span><strong><?= (int)$stats['clientes'] ?></strong><small><?= (int)$stats['novos'] ?> novos este mês</small></div>
</div>

<div class="duas-col">
    <section class="painel">
        <div class="painel-topo"><h2>Vendas dos últimos 14 dias</h2><span class="sub-total"><?= preco($total14) ?></span></div>
        <div class="grafico">
            <?php foreach ($dias as $d): ?>
                <div class="grafico-col" title="<?= data_pt($d['dia']) ?>: <?= preco($d['valor']) ?> (<?= $d['n'] ?> encomenda<?= $d['n'] === 1 ? '' : 's' ?>)">
                    <span class="grafico-valor"><?= $d['valor'] > 0 ? number_format($d['valor'], 0, ',', ' ') . '€' : '' ?></span>
                    <div class="grafico-barra" style="height: <?= round($d['valor'] / $maxDia * 100) ?>%"></div>
                    <span class="grafico-dia"><?= date('d/m', strtotime($d['dia'])) ?></span>
                </div>
            <?php endforeach; ?>
        </div>
    </section>

    <section class="painel">
        <div class="painel-topo"><h2>Mais vendidos</h2></div>
        <?php if ($top): ?>
            <ul class="ranking">
                <?php foreach ($top as $i => $t): ?>
                    <li>
                        <span class="pos"><?= $i + 1 ?></span>
                        <div>
                            <strong><?= e($t['nome_produto']) ?></strong>
                            <div class="ranking-fundo"><div class="ranking-barra" style="width: <?= round($t['qtd'] / $maxTop * 100) ?>%"></div></div>
                        </div>
                        <span class="ranking-num"><?= (int)$t['qtd'] ?> un.<br><small><?= preco($t['valor']) ?></small></span>
                    </li>
                <?php endforeach; ?>
            </ul>
        <?php else: ?>
            <p class="vazio-txt">Ainda não há vendas.</p>
        <?php endif; ?>
    </section>
</div>

<div class="duas-col">
    <section class="painel">
        <div class="painel-topo"><h2>Últimas encomendas</h2><a href="encomendas.php">Ver todas →</a></div>
        <?php if ($ultimas): ?>
            <table class="tabela">
                <thead><tr><th>Nº</th><th>Cliente</th><th>Data</th><th>Total</th><th>Estado</th></tr></thead>
                <tbody>
                <?php foreach ($ultimas as $enc): ?>
                    <tr>
                        <td><a href="encomendas.php?id=<?= (int)$enc['id'] ?>">#<?= (int)$enc['id'] ?></a></td>
                        <td><?= e($enc['nome']) ?></td>
                        <td><?= data_pt($enc['criado_em']) ?></td>
                        <td><?= preco($enc['total']) ?></td>
                        <td><span class="estado <?= classe_estado($enc['estado']) ?>"><?= e($enc['estado']) ?></span></td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        <?php else: ?>
            <p class="vazio-txt">Ainda não há encomendas.</p>
        <?php endif; ?>
    </section>

    <section class="painel">
        <div class="painel-topo"><h2>Alertas de stock</h2><a href="produtos.php">Produtos →</a></div>
        <?php if ($stockBaixo): ?>
            <ul class="lista-mini">
                <?php foreach ($stockBaixo as $p): ?>
                    <li>
                        <img src="<?= e(img_produto($p['imagem'], RAIZ)) ?>" alt="">
                        <div><strong><?= e($p['nome']) ?></strong><span><?= e($p['marca']) ?></span></div>
                        <a href="produto_form.php?id=<?= (int)$p['id'] ?>" class="pill <?= $p['stock'] == 0 ? 'pill-erro' : 'pill-aviso' ?>"><?= $p['stock'] == 0 ? 'Esgotado' : (int)$p['stock'] . ' un.' ?></a>
                    </li>
                <?php endforeach; ?>
            </ul>
        <?php else: ?>
            <p class="vazio-txt">Todos os produtos têm stock suficiente.</p>
        <?php endif; ?>
    </section>
</div>

<?php require 'includes/footer.php'; ?>
