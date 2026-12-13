<?php
require_once 'includes/init.php';
$cliente = exigir_login();

// Encomendas do cliente (com o número de artigos de cada uma)
$stmt = $pdo->prepare(
    "SELECT e.*, (SELECT SUM(quantidade) FROM encomenda_itens WHERE encomenda_id = e.id) AS n_artigos
     FROM encomendas e WHERE e.utilizador_id = ? ORDER BY e.criado_em DESC"
);
$stmt->execute([$cliente['id']]);
$encomendas = $stmt->fetchAll();

$titulo = 'As minhas encomendas';
$seccaoConta = 'encomendas';
require 'includes/header.php';
?>

<section class="contentor secao conta-layout">
    <?php require 'includes/conta_menu.php'; ?>

    <div class="conta-conteudo">
        <?php mostrar_flash(); ?>
        <h1 class="titulo-conta">As minhas encomendas</h1>

        <?php if (!$encomendas): ?>
            <div class="vazio">
                <h3>Ainda não fizeste nenhuma encomenda</h3>
                <a href="loja.php" class="btn">Começar a comprar</a>
            </div>
        <?php else: ?>
            <div class="tabela-cliente">
                <table>
                    <thead><tr><th>Encomenda</th><th>Data</th><th>Artigos</th><th>Total</th><th>Estado</th><th></th></tr></thead>
                    <tbody>
                    <?php foreach ($encomendas as $enc): ?>
                        <tr>
                            <td><strong>#<?= (int)$enc['id'] ?></strong></td>
                            <td><?= data_pt($enc['criado_em']) ?></td>
                            <td><?= (int)$enc['n_artigos'] ?></td>
                            <td><?= preco($enc['total']) ?></td>
                            <td><span class="estado <?= classe_estado($enc['estado']) ?>"><?= e($enc['estado']) ?></span></td>
                            <td><a href="encomenda.php?id=<?= (int)$enc['id'] ?>" class="btn-peq">Ver detalhe</a></td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </div>
</section>

<?php require 'includes/footer.php'; ?>
