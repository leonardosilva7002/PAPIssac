<?php
require_once 'includes/auth.php';

$estados = ESTADOS_ENCOMENDA;

// Atualizar o estado e o código de envio de uma encomenda
if ($_SERVER['REQUEST_METHOD'] === 'POST' && csrf_valido()) {
    $id = (int)($_POST['id'] ?? 0);
    $novo = $_POST['estado'] ?? '';
    $codigo = strtoupper(trim($_POST['codigo_envio'] ?? ''));

    $stmt = $pdo->prepare("SELECT estado FROM encomendas WHERE id = ?");
    $stmt->execute([$id]);
    $atual = $stmt->fetchColumn();

    if ($atual !== false && in_array($novo, $estados, true)) {
        if ($codigo !== '' && !preg_match('/^[A-Z0-9\-]{4,40}$/', $codigo)) {
            flash('erro', 'O código de envio só pode ter letras, números e hífens.');
            redirecionar('encomendas.php?id=' . $id);
        }

        $pdo->beginTransaction();
        $pdo->prepare("UPDATE encomendas SET estado = ?, codigo_envio = ? WHERE id = ?")->execute([$novo, $codigo ?: null, $id]);

        // Cancelar devolve o stock; reativar uma cancelada volta a retirar
        if ($atual !== $novo && ($novo === 'Cancelada' || $atual === 'Cancelada')) {
            $sinal = $novo === 'Cancelada' ? '+' : '-';
            $pdo->prepare(
                "UPDATE produtos p JOIN encomenda_itens i ON i.produto_id = p.id
                 SET p.stock = GREATEST(0, p.stock $sinal i.quantidade) WHERE i.encomenda_id = ?"
            )->execute([$id]);
        }
        $pdo->commit();
        flash('sucesso', 'Encomenda #' . $id . ' atualizada' . ($atual !== $novo ? ' para "' . $novo . '"' : '') . '.');
    }
    redirecionar('encomendas.php?id=' . $id);
}

$titulo = 'Encomendas';
$pagina = 'encomendas';

/* ---------- Detalhe de uma encomenda ---------- */
$id = (int)($_GET['id'] ?? 0);
if ($id > 0) {
    $stmt = $pdo->prepare("SELECT * FROM encomendas WHERE id = ?");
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
            <dl class="totais">
                <dt>Subtotal</dt><dd><?= preco($enc['subtotal']) ?></dd>
                <?php if ($enc['desconto'] > 0): ?>
                    <dt>Desconto <?= $enc['cupao_codigo'] ? '(' . e($enc['cupao_codigo']) . ')' : '' ?></dt><dd class="verde">−<?= preco($enc['desconto']) ?></dd>
                <?php endif; ?>
                <dt>Portes</dt><dd><?= $enc['portes'] > 0 ? preco($enc['portes']) : 'Grátis' ?></dd>
                <dt class="total">Total</dt><dd class="total"><?= preco($enc['total']) ?></dd>
            </dl>
        </section>

        <section class="painel">
            <h2>Cliente e entrega</h2>
            <dl class="dados">
                <dt>Nome</dt><dd><?= e($enc['nome']) ?></dd>
                <dt>Email</dt><dd><?= e($enc['email']) ?></dd>
                <dt>Telefone</dt><dd><?= e($enc['telefone']) ?></dd>
                <dt>Morada</dt><dd><?= e($enc['morada']) ?><br><?= e($enc['codigo_postal']) ?> <?= e($enc['cidade']) ?></dd>
                <dt>Pagamento</dt><dd><?= e($enc['metodo_pagamento']) ?></dd>
                <dt>Data</dt><dd><?= data_pt($enc['criado_em'], true) ?></dd>
                <dt>Conta</dt><dd><?= $enc['utilizador_id'] ? '<a href="utilizador.php?id=' . (int)$enc['utilizador_id'] . '">Ver cliente →</a>' : '<em>conta apagada</em>' ?></dd>
            </dl>

            <h2>Estado e envio</h2>
            <form method="post" class="form">
                <?= csrf_campo() ?>
                <input type="hidden" name="id" value="<?= $id ?>">
                <label>Estado
                    <select name="estado">
                        <?php foreach ($estados as $es): ?>
                            <option <?= $enc['estado'] === $es ? 'selected' : '' ?>><?= $es ?></option>
                        <?php endforeach; ?>
                    </select>
                </label>
                <label>Código de envio (CTT ou transportadora)
                    <input type="text" name="codigo_envio" placeholder="Ex.: CT123456789PT" value="<?= e($enc['codigo_envio']) ?>">
                </label>
                <button class="btn">Guardar</button>
            </form>
            <p class="ajuda">O cliente vê o estado e o código de envio na sua área de cliente. Cancelar repõe o stock.</p>
        </section>
    </div>
    <?php
    require 'includes/footer.php';
    exit;
}

/* ---------- Lista de encomendas ---------- */
$filtro = $_GET['estado'] ?? '';
$q = trim($_GET['q'] ?? '');
$where = [];
$params = [];
if (in_array($filtro, $estados, true)) {
    $where[] = 'estado = ?';
    $params[] = $filtro;
}
if ($q !== '') {
    $where[] = '(id = ? OR nome LIKE ? OR email LIKE ?)';
    array_push($params, (int)ltrim($q, '#'), "%$q%", "%$q%");
}
$stmt = $pdo->prepare("SELECT * FROM encomendas" . ($where ? ' WHERE ' . implode(' AND ', $where) : '') . " ORDER BY criado_em DESC");
$stmt->execute($params);
$encomendas = $stmt->fetchAll();

$contagens = $pdo->query("SELECT estado, COUNT(*) FROM encomendas GROUP BY estado")->fetchAll(PDO::FETCH_KEY_PAIR);

require 'includes/header.php';
?>

<div class="acoes-topo">
    <div class="filtro-estados">
        <a href="encomendas.php" class="<?= $filtro === '' ? 'ativo' : '' ?>">Todas</a>
        <?php foreach ($estados as $es): ?>
            <a href="encomendas.php?estado=<?= urlencode($es) ?>" class="<?= $filtro === $es ? 'ativo' : '' ?>"><?= $es ?> <small>(<?= (int)($contagens[$es] ?? 0) ?>)</small></a>
        <?php endforeach; ?>
    </div>
    <form method="get" class="pesquisa">
        <?php if ($filtro): ?><input type="hidden" name="estado" value="<?= e($filtro) ?>"><?php endif; ?>
        <input type="search" name="q" placeholder="Nº, nome ou email..." value="<?= e($q) ?>">
    </form>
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
                    <td><?= data_pt($enc['criado_em']) ?></td>
                    <td><?= e($enc['nome']) ?><br><small><?= e($enc['email']) ?></small></td>
                    <td><?= e($enc['cidade']) ?></td>
                    <td><?= e($enc['metodo_pagamento']) ?></td>
                    <td><?= preco($enc['total']) ?><?= $enc['cupao_codigo'] ? '<br><small>' . e($enc['cupao_codigo']) . '</small>' : '' ?></td>
                    <td><span class="estado <?= classe_estado($enc['estado']) ?>"><?= e($enc['estado']) ?></span></td>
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
