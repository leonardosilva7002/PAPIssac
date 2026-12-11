<?php
require_once 'includes/auth.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && csrf_valido()) {
    $acao = $_POST['acao'] ?? '';

    if ($acao === 'adicionar') {
        $nome = trim($_POST['nome'] ?? '');
        if ($nome === '') {
            flash('erro', 'Escreve o nome da categoria.');
        } else {
            try {
                $pdo->prepare("INSERT INTO categorias (nome) VALUES (?)")->execute([$nome]);
                flash('sucesso', 'Categoria adicionada.');
            } catch (PDOException $ex) {
                flash('erro', 'Essa categoria já existe.');
            }
        }
    } elseif ($acao === 'editar') {
        $nome = trim($_POST['nome'] ?? '');
        if ($nome !== '') {
            try {
                $pdo->prepare("UPDATE categorias SET nome = ? WHERE id = ?")->execute([$nome, (int)$_POST['id']]);
                flash('sucesso', 'Categoria atualizada.');
            } catch (PDOException $ex) {
                flash('erro', 'Já existe uma categoria com esse nome.');
            }
        }
    } elseif ($acao === 'apagar') {
        // Os produtos desta categoria ficam "sem categoria" (ON DELETE SET NULL)
        $pdo->prepare("DELETE FROM categorias WHERE id = ?")->execute([(int)$_POST['id']]);
        flash('sucesso', 'Categoria apagada.');
    }
    redirecionar('categorias.php');
}

$categorias = $pdo->query(
    "SELECT c.*, COUNT(p.id) AS total FROM categorias c
     LEFT JOIN produtos p ON p.categoria_id = c.id GROUP BY c.id ORDER BY c.nome"
)->fetchAll();

$titulo = 'Categorias';
$pagina = 'categorias';
require 'includes/header.php';
?>

<section class="painel painel-estreito">
    <h2>Nova categoria</h2>
    <form method="post" class="linha-form">
        <?= csrf_campo() ?>
        <input type="hidden" name="acao" value="adicionar">
        <input type="text" name="nome" placeholder="Ex.: Aquático" required>
        <button class="btn">Adicionar</button>
    </form>
</section>

<section class="painel painel-estreito">
    <h2>Categorias existentes</h2>
    <table class="tabela">
        <thead><tr><th>Nome</th><th>Produtos</th><th></th></tr></thead>
        <tbody>
        <?php foreach ($categorias as $c): ?>
            <tr>
                <td>
                    <form method="post" class="linha-form">
                        <?= csrf_campo() ?>
                        <input type="hidden" name="acao" value="editar">
                        <input type="hidden" name="id" value="<?= (int)$c['id'] ?>">
                        <input type="text" name="nome" value="<?= e($c['nome']) ?>" required>
                        <button class="btn-peq">Guardar</button>
                    </form>
                </td>
                <td><?= (int)$c['total'] ?></td>
                <td class="acoes">
                    <form method="post" class="confirmar" data-msg="Apagar a categoria &quot;<?= e($c['nome']) ?>&quot;? Os produtos ficam sem categoria.">
                        <?= csrf_campo() ?>
                        <input type="hidden" name="acao" value="apagar">
                        <input type="hidden" name="id" value="<?= (int)$c['id'] ?>">
                        <button class="btn-peq btn-perigo">Apagar</button>
                    </form>
                </td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
</section>

<?php require 'includes/footer.php'; ?>
