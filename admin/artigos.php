<?php
require_once 'includes/auth.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && csrf_valido()) {
    $id = (int)($_POST['id'] ?? 0);
    $acao = $_POST['acao'] ?? '';

    if ($acao === 'publicar') {
        $pdo->prepare("UPDATE artigos SET publicado = 1 - publicado WHERE id = ?")->execute([$id]);
    } elseif ($acao === 'apagar') {
        $stmt = $pdo->prepare("SELECT imagem FROM artigos WHERE id = ?");
        $stmt->execute([$id]);
        $imagem = $stmt->fetchColumn();
        $pdo->prepare("DELETE FROM artigos WHERE id = ?")->execute([$id]);
        apagar_imagem($imagem ?: null, PASTA_BLOG);   // apaga também o ficheiro da pasta uploads/blog/
        flash('sucesso', 'Artigo apagado.');
    }
    redirecionar('artigos.php');
}

$artigos = $pdo->query("SELECT * FROM artigos ORDER BY criado_em DESC")->fetchAll();

$titulo = 'Blog';
$pagina = 'blog';
require 'includes/header.php';
?>

<div class="acoes-topo">
    <span class="contador"><?= count($artigos) ?> artigo<?= count($artigos) === 1 ? '' : 's' ?></span>
    <a href="artigo_form.php" class="btn">+ Novo artigo</a>
</div>

<section class="painel">
    <?php if ($artigos): ?>
    <div class="tabela-scroll">
        <table class="tabela">
            <thead><tr><th>Imagem</th><th>Título</th><th>Data</th><th>Estado</th><th></th></tr></thead>
            <tbody>
            <?php foreach ($artigos as $a): $img = img_artigo($a['imagem'], RAIZ); ?>
                <tr>
                    <td><?php if ($img): ?><img class="thumb thumb-largo" src="<?= e($img) ?>" alt=""><?php else: ?><span class="thumb thumb-largo thumb-vazio">sem imagem</span><?php endif; ?></td>
                    <td><strong><?= e($a['titulo']) ?></strong><br><small><?= e(mb_strimwidth($a['resumo'], 0, 90, '…')) ?></small></td>
                    <td><?= data_pt($a['criado_em']) ?></td>
                    <td><?= $a['publicado'] ? '<span class="pill pill-ok">Publicado</span>' : '<span class="pill">Rascunho</span>' ?></td>
                    <td class="acoes">
                        <?php if ($a['publicado']): ?><a href="../artigo.php?id=<?= (int)$a['id'] ?>" target="_blank" class="btn-peq">Ver ↗</a><?php endif; ?>
                        <a href="artigo_form.php?id=<?= (int)$a['id'] ?>" class="btn-peq">Editar</a>
                        <form method="post">
                            <?= csrf_campo() ?>
                            <input type="hidden" name="acao" value="publicar">
                            <input type="hidden" name="id" value="<?= (int)$a['id'] ?>">
                            <button class="btn-peq"><?= $a['publicado'] ? 'Despublicar' : 'Publicar' ?></button>
                        </form>
                        <form method="post" class="confirmar" data-msg="Apagar o artigo &quot;<?= e($a['titulo']) ?>&quot;?">
                            <?= csrf_campo() ?>
                            <input type="hidden" name="acao" value="apagar">
                            <input type="hidden" name="id" value="<?= (int)$a['id'] ?>">
                            <button class="btn-peq btn-perigo">Apagar</button>
                        </form>
                    </td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
    <?php else: ?>
        <p class="vazio-txt">Ainda não há artigos.</p>
    <?php endif; ?>
</section>

<?php require 'includes/footer.php'; ?>
