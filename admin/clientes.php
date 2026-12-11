<?php
require_once 'includes/auth.php';

$clientes = $pdo->query(
    "SELECT u.*, COUNT(e.id) AS n_encomendas, COALESCE(SUM(e.total), 0) AS gasto
     FROM utilizadores u LEFT JOIN encomendas e ON e.utilizador_id = u.id AND e.estado <> 'Cancelada'
     GROUP BY u.id ORDER BY u.criado_em DESC"
)->fetchAll();

$titulo = 'Clientes';
$pagina = 'clientes';
require 'includes/header.php';
?>

<section class="painel">
    <div class="tabela-scroll">
        <table class="tabela">
            <thead><tr><th>Nome</th><th>Email</th><th>Telefone</th><th>Cidade</th><th>Encomendas</th><th>Total gasto</th><th>Registo</th></tr></thead>
            <tbody>
            <?php foreach ($clientes as $c): ?>
                <tr>
                    <td><strong><?= e($c['nome']) ?></strong></td>
                    <td><?= e($c['email']) ?></td>
                    <td><?= e($c['telefone'] ?? '—') ?></td>
                    <td><?= e($c['cidade'] ?? '—') ?></td>
                    <td><?= (int)$c['n_encomendas'] ?></td>
                    <td><?= preco($c['gasto']) ?></td>
                    <td><?= date('d/m/Y', strtotime($c['criado_em'])) ?></td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</section>

<?php require 'includes/footer.php'; ?>
