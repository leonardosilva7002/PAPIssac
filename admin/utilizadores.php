<?php
require_once 'includes/auth.php';

$q = trim($_GET['q'] ?? '');
$sql = "SELECT u.*,
               (SELECT COUNT(*) FROM encomendas e WHERE e.utilizador_id = u.id AND e.estado <> 'Cancelada') AS n_encomendas,
               (SELECT COALESCE(SUM(total), 0) FROM encomendas e WHERE e.utilizador_id = u.id AND e.estado <> 'Cancelada') AS gasto,
               (SELECT cidade FROM moradas m WHERE m.utilizador_id = u.id ORDER BY predefinida DESC LIMIT 1) AS cidade
        FROM utilizadores u";
if ($q !== '') {
    $stmt = $pdo->prepare($sql . " WHERE u.nome LIKE ? OR u.email LIKE ? OR u.telefone LIKE ? ORDER BY u.criado_em DESC");
    $stmt->execute(["%$q%", "%$q%", "%$q%"]);
} else {
    $stmt = $pdo->query($sql . " ORDER BY u.criado_em DESC");
}
$utilizadores = $stmt->fetchAll();

$titulo = 'Utilizadores';
$pagina = 'utilizadores';
require 'includes/header.php';
?>

<div class="acoes-topo">
    <form method="get" class="pesquisa">
        <input type="search" name="q" placeholder="Pesquisar por nome, email ou telefone..." value="<?= e($q) ?>">
    </form>
    <span class="contador"><?= count($utilizadores) ?> cliente<?= count($utilizadores) === 1 ? '' : 's' ?></span>
</div>

<section class="painel">
    <?php if ($utilizadores): ?>
    <div class="tabela-scroll">
        <table class="tabela">
            <thead><tr><th>Cliente</th><th>Telefone</th><th>Cidade</th><th>Encomendas</th><th>Total gasto</th><th>Registo</th><th></th></tr></thead>
            <tbody>
            <?php foreach ($utilizadores as $u): ?>
                <tr>
                    <td><strong><?= e($u['nome']) ?></strong><br><small><?= e($u['email']) ?></small></td>
                    <td><?= e($u['telefone'] ?? '—') ?></td>
                    <td><?= e($u['cidade'] ?? '—') ?></td>
                    <td><?= (int)$u['n_encomendas'] ?></td>
                    <td><?= preco($u['gasto']) ?></td>
                    <td><?= data_pt($u['criado_em']) ?></td>
                    <td><a href="utilizador.php?id=<?= (int)$u['id'] ?>" class="btn-peq">Gerir</a></td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
    <?php else: ?>
        <p class="vazio-txt">Nenhum cliente encontrado.</p>
    <?php endif; ?>
</section>

<?php require 'includes/footer.php'; ?>
