<?php
require_once 'includes/auth.php';

/* =============================================================
   Adicionar / editar produto
   - As imagens são guardadas na pasta  uploads/produtos/
   - Na base de dados fica guardado apenas o NOME do ficheiro
   ============================================================= */

$id = (int)($_GET['id'] ?? 0);
$editar = $id > 0;

$produto = [
    'nome' => '', 'marca' => '', 'categoria_id' => '', 'genero' => 'Unissexo', 'volume_ml' => 100,
    'preco' => '', 'stock' => 0, 'descricao' => '', 'notas' => '', 'imagem' => null, 'destaque' => 0, 'ativo' => 1,
];
$galeria = [];

if ($editar) {
    $stmt = $pdo->prepare("SELECT * FROM produtos WHERE id = ?");
    $stmt->execute([$id]);
    $produto = $stmt->fetch();
    if (!$produto) {
        flash('erro', 'Produto não encontrado.');
        redirecionar('produtos.php');
    }
    $stmt = $pdo->prepare("SELECT * FROM produto_imagens WHERE produto_id = ? ORDER BY id");
    $stmt->execute([$id]);
    $galeria = $stmt->fetchAll();
}

$categorias = $pdo->query("SELECT * FROM categorias ORDER BY nome")->fetchAll();
$generos = ['Feminino', 'Masculino', 'Unissexo'];
$erros = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Ler os campos do formulário
    $produto['nome']         = trim($_POST['nome'] ?? '');
    $produto['marca']        = trim($_POST['marca'] ?? '');
    $produto['categoria_id'] = (int)($_POST['categoria_id'] ?? 0) ?: null;
    $produto['genero']       = $_POST['genero'] ?? 'Unissexo';
    $produto['volume_ml']    = (int)($_POST['volume_ml'] ?? 0);
    $produto['preco']        = str_replace(',', '.', trim($_POST['preco'] ?? ''));
    $produto['stock']        = (int)($_POST['stock'] ?? 0);
    $produto['descricao']    = trim($_POST['descricao'] ?? '');
    $produto['notas']        = trim($_POST['notas'] ?? '');
    $produto['destaque']     = isset($_POST['destaque']) ? 1 : 0;
    $produto['ativo']        = isset($_POST['ativo']) ? 1 : 0;

    // Validações
    if (!csrf_valido()) $erros[] = 'Pedido inválido. Atualiza a página.';
    if ($produto['nome'] === '') $erros[] = 'O nome é obrigatório.';
    if ($produto['marca'] === '') $erros[] = 'A marca é obrigatória.';
    if (!is_numeric($produto['preco']) || $produto['preco'] <= 0) $erros[] = 'Preço inválido.';
    if ($produto['volume_ml'] <= 0) $erros[] = 'Volume inválido.';
    if ($produto['stock'] < 0) $erros[] = 'O stock não pode ser negativo.';
    if (!in_array($produto['genero'], $generos, true)) $erros[] = 'Género inválido.';

    // Upload das imagens (só se não houver erros nos campos)
    $novaPrincipal = null;
    $novasGaleria = [];
    if (!$erros) {
        try {
            if (isset($_FILES['imagem']) && $_FILES['imagem']['error'] !== UPLOAD_ERR_NO_FILE) {
                $novaPrincipal = guardar_imagem($_FILES['imagem']);
            }
            foreach (normalizar_ficheiros($_FILES['galeria'] ?? []) as $f) {
                $novasGaleria[] = guardar_imagem($f);
            }
        } catch (RuntimeException $ex) {
            // Se alguma imagem falhar, apaga as que já tinham sido guardadas neste pedido
            apagar_imagem($novaPrincipal);
            foreach ($novasGaleria as $n) apagar_imagem($n);
            $novaPrincipal = null;
            $novasGaleria = [];
            $erros[] = $ex->getMessage();
        }
    }

    if (!$erros) {
        $imagemAntiga = $produto['imagem'];

        if ($novaPrincipal) {
            $produto['imagem'] = $novaPrincipal;      // nova imagem substitui a antiga
        } elseif (isset($_POST['remover_principal'])) {
            $produto['imagem'] = null;
        }

        $valores = [
            $produto['nome'], $produto['marca'], $produto['categoria_id'], $produto['genero'], $produto['volume_ml'],
            $produto['preco'], $produto['stock'], $produto['descricao'], $produto['notas'], $produto['imagem'],
            $produto['destaque'], $produto['ativo'],
        ];

        if ($editar) {
            $valores[] = $id;
            $pdo->prepare(
                "UPDATE produtos SET nome=?, marca=?, categoria_id=?, genero=?, volume_ml=?, preco=?, stock=?,
                 descricao=?, notas=?, imagem=?, destaque=?, ativo=? WHERE id=?"
            )->execute($valores);
        } else {
            $pdo->prepare(
                "INSERT INTO produtos (nome, marca, categoria_id, genero, volume_ml, preco, stock, descricao, notas, imagem, destaque, ativo)
                 VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)"
            )->execute($valores);
            $id = (int)$pdo->lastInsertId();
        }

        // Apagar o ficheiro antigo da pasta se a imagem principal mudou
        if ($imagemAntiga && $imagemAntiga !== $produto['imagem']) {
            apagar_imagem($imagemAntiga);
        }

        // Guardar os nomes das novas imagens da galeria na base de dados
        $ins = $pdo->prepare("INSERT INTO produto_imagens (produto_id, imagem) VALUES (?, ?)");
        foreach ($novasGaleria as $nome) {
            $ins->execute([$id, $nome]);
        }

        // Apagar imagens da galeria que foram marcadas
        if (!empty($_POST['apagar_galeria'])) {
            $sel = $pdo->prepare("SELECT imagem FROM produto_imagens WHERE id = ? AND produto_id = ?");
            $del = $pdo->prepare("DELETE FROM produto_imagens WHERE id = ? AND produto_id = ?");
            foreach ($_POST['apagar_galeria'] as $imgId) {
                $sel->execute([(int)$imgId, $id]);
                if ($nome = $sel->fetchColumn()) {
                    apagar_imagem($nome);
                    $del->execute([(int)$imgId, $id]);
                }
            }
        }

        flash('sucesso', $editar ? 'Produto atualizado com sucesso.' : 'Produto adicionado com sucesso.');
        redirecionar('produto_form.php?id=' . $id);
    }
}

$titulo = $editar ? 'Editar produto' : 'Novo produto';
$pagina = 'produtos';
require 'includes/header.php';
?>

<a href="produtos.php" class="voltar-link">← Voltar aos produtos</a>

<?php foreach ($erros as $err): ?><div class="alerta alerta-erro"><?= e($err) ?></div><?php endforeach; ?>

<!-- enctype="multipart/form-data" é OBRIGATÓRIO para enviar ficheiros -->
<form method="post" enctype="multipart/form-data" class="form-produto">
    <?= csrf_campo() ?>

    <section class="painel">
        <h2>Informação</h2>
        <div class="grelha-form">
            <label class="col-2">Nome do perfume *
                <input type="text" name="nome" required value="<?= e($produto['nome']) ?>">
            </label>
            <label>Marca *
                <input type="text" name="marca" required value="<?= e($produto['marca']) ?>">
            </label>
            <label>Categoria
                <select name="categoria_id">
                    <option value="0">— Sem categoria —</option>
                    <?php foreach ($categorias as $c): ?>
                        <option value="<?= (int)$c['id'] ?>" <?= (int)$produto['categoria_id'] === (int)$c['id'] ? 'selected' : '' ?>><?= e($c['nome']) ?></option>
                    <?php endforeach; ?>
                </select>
            </label>
            <label>Género
                <select name="genero">
                    <?php foreach ($generos as $g): ?>
                        <option <?= $produto['genero'] === $g ? 'selected' : '' ?>><?= $g ?></option>
                    <?php endforeach; ?>
                </select>
            </label>
            <label>Volume (ml) *
                <input type="number" name="volume_ml" min="1" required value="<?= e($produto['volume_ml']) ?>">
            </label>
            <label>Preço (€) *
                <input type="text" name="preco" required placeholder="49,90" value="<?= e($produto['preco']) ?>">
            </label>
            <label>Stock *
                <input type="number" name="stock" min="0" required value="<?= e($produto['stock']) ?>">
            </label>
            <label class="col-2">Notas olfativas
                <input type="text" name="notas" placeholder="Ex.: Rosa, baunilha, sândalo" value="<?= e($produto['notas']) ?>">
            </label>
            <label class="col-2">Descrição
                <textarea name="descricao" rows="5"><?= e($produto['descricao']) ?></textarea>
            </label>
            <div class="col-2 checks">
                <label class="check"><input type="checkbox" name="ativo" <?= $produto['ativo'] ? 'checked' : '' ?>> Visível na loja</label>
                <label class="check"><input type="checkbox" name="destaque" <?= $produto['destaque'] ? 'checked' : '' ?>> Mostrar em destaque na página inicial</label>
            </div>
        </div>
    </section>

    <section class="painel">
        <h2>Imagens</h2>
        <p class="ajuda">Formatos: JPG, PNG, WEBP ou GIF · máximo 5 MB por imagem. As imagens ficam guardadas na pasta <code>uploads/produtos/</code>.</p>

        <div class="imagens-grid">
            <div>
                <h3>Imagem principal</h3>
                <div class="preview-principal">
                    <img id="previewPrincipal" src="<?= e(img_produto($produto['imagem'], RAIZ)) ?>" alt="Imagem principal">
                </div>
                <label class="upload">
                    <input type="file" name="imagem" id="inputPrincipal" accept="image/jpeg,image/png,image/webp,image/gif">
                    <span><?= $produto['imagem'] ? 'Substituir imagem' : 'Escolher imagem' ?></span>
                </label>
                <?php if ($produto['imagem']): ?>
                    <label class="check"><input type="checkbox" name="remover_principal"> Remover imagem principal</label>
                    <small class="nome-ficheiro">Ficheiro: <?= e($produto['imagem']) ?></small>
                <?php endif; ?>
            </div>

            <div>
                <h3>Galeria (fotografias extra)</h3>
                <?php if ($galeria): ?>
                    <div class="galeria-admin">
                        <?php foreach ($galeria as $g): ?>
                            <label class="galeria-item">
                                <img src="<?= e(img_produto($g['imagem'], RAIZ)) ?>" alt="">
                                <span><input type="checkbox" name="apagar_galeria[]" value="<?= (int)$g['id'] ?>"> apagar</span>
                            </label>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
                <div class="galeria-admin" id="previewGaleria"></div>
                <label class="upload">
                    <input type="file" name="galeria[]" id="inputGaleria" multiple accept="image/jpeg,image/png,image/webp,image/gif">
                    <span>Adicionar fotografias</span>
                </label>
            </div>
        </div>
    </section>

    <div class="form-botoes">
        <?php if ($editar): ?>
            <a href="../produto.php?id=<?= $id ?>" target="_blank" class="btn btn-contorno">Ver na loja ↗</a>
        <?php endif; ?>
        <button class="btn"><?= $editar ? 'Guardar alterações' : 'Adicionar produto' ?></button>
    </div>
</form>

<?php require 'includes/footer.php'; ?>
