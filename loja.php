<?php
require_once 'includes/init.php';

$titulo = 'Perfumes';
$pagina = 'loja';

// Filtros vindos do URL
$q         = trim($_GET['q'] ?? '');
$genero    = $_GET['genero'] ?? '';
$categoria = (int)($_GET['categoria'] ?? 0);
$ordem     = $_GET['ordem'] ?? 'recentes';

$where  = ['p.ativo = 1'];
$params = [];

if ($q !== '') {
    $where[] = '(p.nome LIKE ? OR p.marca LIKE ? OR p.notas LIKE ?)';
    $params[] = "%$q%";
    $params[] = "%$q%";
    $params[] = "%$q%";
}
if (in_array($genero, ['Feminino', 'Masculino', 'Unissexo'], true)) {
    $where[] = 'p.genero = ?';
    $params[] = $genero;
}
if ($categoria > 0) {
    $where[] = 'p.categoria_id = ?';
    $params[] = $categoria;
}

$ordens = [
    'recentes'   => 'p.id DESC',
    'preco_asc'  => 'p.preco ASC',
    'preco_desc' => 'p.preco DESC',
    'nome'       => 'p.nome ASC',
];
$orderBy = $ordens[$ordem] ?? $ordens['recentes'];

$sql = "SELECT p.*, c.nome AS categoria FROM produtos p
        LEFT JOIN categorias c ON c.id = p.categoria_id
        WHERE " . implode(' AND ', $where) . " ORDER BY $orderBy";
$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$produtos = $stmt->fetchAll();

$categorias = $pdo->query("SELECT * FROM categorias ORDER BY nome")->fetchAll();

require 'includes/header.php';
?>

<section class="cabecalho-pagina">
    <div class="contentor">
        <h1><?= $q !== '' ? 'Resultados para “' . e($q) . '”' : ($genero ? 'Perfumes ' . e($genero) : 'Todos os perfumes') ?></h1>
        <p><?= count($produtos) ?> produto<?= count($produtos) === 1 ? '' : 's' ?></p>
    </div>
</section>

<section class="contentor loja-layout">
    <aside class="filtros">
        <form method="get" id="formFiltros">
            <label>Pesquisar
                <input type="search" name="q" value="<?= e($q) ?>" placeholder="Nome, marca ou nota">
            </label>

            <label>Género
                <select name="genero">
                    <option value="">Todos</option>
                    <?php foreach (['Feminino', 'Masculino', 'Unissexo'] as $g): ?>
                        <option value="<?= $g ?>" <?= $genero === $g ? 'selected' : '' ?>><?= $g ?></option>
                    <?php endforeach; ?>
                </select>
            </label>

            <label>Família olfativa
                <select name="categoria">
                    <option value="0">Todas</option>
                    <?php foreach ($categorias as $c): ?>
                        <option value="<?= (int)$c['id'] ?>" <?= $categoria === (int)$c['id'] ? 'selected' : '' ?>><?= e($c['nome']) ?></option>
                    <?php endforeach; ?>
                </select>
            </label>

            <label>Ordenar por
                <select name="ordem">
                    <option value="recentes" <?= $ordem === 'recentes' ? 'selected' : '' ?>>Mais recentes</option>
                    <option value="preco_asc" <?= $ordem === 'preco_asc' ? 'selected' : '' ?>>Preço: mais baixo</option>
                    <option value="preco_desc" <?= $ordem === 'preco_desc' ? 'selected' : '' ?>>Preço: mais alto</option>
                    <option value="nome" <?= $ordem === 'nome' ? 'selected' : '' ?>>Nome (A-Z)</option>
                </select>
            </label>

            <button class="btn btn-bloco">Aplicar filtros</button>
            <a href="loja.php" class="link-limpar">Limpar filtros</a>
        </form>
    </aside>

    <div>
        <?php if ($produtos): ?>
            <div class="grelha-produtos grelha-3">
                <?php foreach ($produtos as $p) { include 'includes/cartao_produto.php'; } ?>
            </div>
        <?php else: ?>
            <div class="vazio">
                <h3>Nenhum perfume encontrado</h3>
                <p>Experimenta mudar os filtros ou pesquisar outra palavra.</p>
                <a href="loja.php" class="btn">Ver todos</a>
            </div>
        <?php endif; ?>
    </div>
</section>

<?php require 'includes/footer.php'; ?>
