<?php
require_once 'includes/auth.php';

/* Adicionar / editar artigo do blog.
   A imagem de capa é guardada em uploads/blog/ e o nome do ficheiro na base de dados. */

$id = (int)($_GET['id'] ?? 0);
$editar = $id > 0;
$artigo = ['titulo' => '', 'resumo' => '', 'conteudo' => '', 'imagem' => null, 'publicado' => 1];

if ($editar) {
    $stmt = $pdo->prepare("SELECT * FROM artigos WHERE id = ?");
    $stmt->execute([$id]);
    $artigo = $stmt->fetch();
    if (!$artigo) {
        flash('erro', 'Artigo não encontrado.');
        redirecionar('artigos.php');
    }
}

$erros = [];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $artigo['titulo']    = trim($_POST['titulo'] ?? '');
    $artigo['resumo']    = trim($_POST['resumo'] ?? '');
    $artigo['conteudo']  = trim($_POST['conteudo'] ?? '');
    $artigo['publicado'] = isset($_POST['publicado']) ? 1 : 0;

    if (!csrf_valido()) $erros[] = 'Pedido inválido. Atualiza a página.';
    if (mb_strlen($artigo['titulo']) < 5) $erros[] = 'O título tem de ter pelo menos 5 caracteres.';
    if (mb_strlen($artigo['resumo']) < 10 || mb_strlen($artigo['resumo']) > 300) $erros[] = 'O resumo tem de ter entre 10 e 300 caracteres.';
    if (mb_strlen($artigo['conteudo']) < 50) $erros[] = 'O conteúdo tem de ter pelo menos 50 caracteres.';

    $novaImagem = null;
    if (!$erros && isset($_FILES['imagem']) && $_FILES['imagem']['error'] !== UPLOAD_ERR_NO_FILE) {
        try {
            $novaImagem = guardar_imagem($_FILES['imagem'], PASTA_BLOG, 'blog');
        } catch (RuntimeException $ex) {
            $erros[] = $ex->getMessage();
        }
    }

    if (!$erros) {
        $antiga = $artigo['imagem'];
        if ($novaImagem) {
            $artigo['imagem'] = $novaImagem;
        } elseif (isset($_POST['remover_imagem'])) {
            $artigo['imagem'] = null;
        }

        $valores = [$artigo['titulo'], $artigo['resumo'], $artigo['conteudo'], $artigo['imagem'], $artigo['publicado']];
        if ($editar) {
            $pdo->prepare("UPDATE artigos SET titulo = ?, resumo = ?, conteudo = ?, imagem = ?, publicado = ? WHERE id = ?")->execute([...$valores, $id]);
        } else {
            $pdo->prepare("INSERT INTO artigos (titulo, resumo, conteudo, imagem, publicado) VALUES (?, ?, ?, ?, ?)")->execute($valores);
            $id = (int)$pdo->lastInsertId();
        }
        if ($antiga && $antiga !== $artigo['imagem']) {
            apagar_imagem($antiga, PASTA_BLOG);
        }
        flash('sucesso', $editar ? 'Artigo atualizado.' : 'Artigo criado.');
        redirecionar('artigo_form.php?id=' . $id);
    }
}

$imgAtual = img_artigo($artigo['imagem'], RAIZ);
$titulo = $editar ? 'Editar artigo' : 'Novo artigo';
$pagina = 'blog';
require 'includes/header.php';
?>

<a href="artigos.php" class="voltar-link">← Voltar aos artigos</a>
<?php foreach ($erros as $err): ?><div class="alerta alerta-erro"><?= e($err) ?></div><?php endforeach; ?>

<form method="post" enctype="multipart/form-data" class="form-produto">
    <?= csrf_campo() ?>
    <div class="duas-col">
        <section class="painel">
            <h2>Conteúdo</h2>
            <div class="form">
                <label>Título
                    <input type="text" name="titulo" required maxlength="160" value="<?= e($artigo['titulo']) ?>">
                </label>
                <label>Resumo (aparece nos cartões do blog)
                    <textarea name="resumo" rows="2" maxlength="300" required><?= e($artigo['resumo']) ?></textarea>
                </label>
                <label>Texto do artigo
                    <textarea name="conteudo" rows="16" required><?= e($artigo['conteudo']) ?></textarea>
                </label>
                <p class="ajuda">Deixa uma linha em branco entre parágrafos.</p>
            </div>
        </section>

        <section class="painel">
            <h2>Imagem de capa</h2>
            <p class="ajuda">JPG, PNG, WEBP ou GIF até 5 MB · guardada em <code>uploads/blog/</code></p>
            <div class="preview-principal preview-largo">
                <img id="previewPrincipal" src="<?= e($imgAtual ?? '../assets/img/sem-imagem.svg') ?>" alt="">
            </div>
            <label class="upload">
                <input type="file" name="imagem" id="inputPrincipal" accept="image/jpeg,image/png,image/webp,image/gif">
                <span><?= $imgAtual ? 'Substituir imagem' : 'Escolher imagem' ?></span>
            </label>
            <?php if ($imgAtual): ?>
                <label class="check"><input type="checkbox" name="remover_imagem"> Remover imagem</label>
            <?php endif; ?>
            <hr class="sep">
            <label class="check"><input type="checkbox" name="publicado" <?= $artigo['publicado'] ? 'checked' : '' ?>> Publicado (visível no site)</label>
            <div class="form-botoes mt">
                <?php if ($editar && $artigo['publicado']): ?>
                    <a href="../artigo.php?id=<?= $id ?>" target="_blank" class="btn btn-contorno">Ver no site ↗</a>
                <?php endif; ?>
                <button class="btn"><?= $editar ? 'Guardar' : 'Criar artigo' ?></button>
            </div>
        </section>
    </div>
</form>

<?php require 'includes/footer.php'; ?>
