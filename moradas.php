<?php
require_once 'includes/init.php';
$cliente = exigir_login();

$erros = [];
$editarId = (int)($_GET['editar'] ?? 0);
$form = ['etiqueta' => 'Casa', 'nome' => $cliente['nome'], 'telefone' => '', 'morada' => '', 'codigo_postal' => '', 'cidade' => '', 'predefinida' => 0];

// Ir buscar uma morada do próprio cliente
function morada_do_cliente(PDO $pdo, int $id, int $clienteId)
{
    $stmt = $pdo->prepare("SELECT * FROM moradas WHERE id = ? AND utilizador_id = ?");
    $stmt->execute([$id, $clienteId]);
    return $stmt->fetch();
}

if ($editarId) {
    $form = morada_do_cliente($pdo, $editarId, $cliente['id']) ?: $form;
    if (empty($form['id'])) $editarId = 0;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && csrf_valido()) {
    $acao = $_POST['acao'] ?? '';
    $id = (int)($_POST['id'] ?? 0);

    if ($acao === 'guardar') {
        foreach (['etiqueta', 'nome', 'telefone', 'morada', 'codigo_postal', 'cidade'] as $c) {
            $form[$c] = trim($_POST[$c] ?? '');
        }
        $form['predefinida'] = isset($_POST['predefinida']) ? 1 : 0;

        if ($form['etiqueta'] === '' || $form['nome'] === '' || $form['morada'] === '' || $form['cidade'] === '') $erros[] = 'Preenche todos os campos.';
        if (!preg_match('/^[29]\d{8}$/', $form['telefone'])) $erros[] = 'Telefone inválido (9 dígitos).';
        if (!preg_match('/^\d{4}-\d{3}$/', $form['codigo_postal'])) $erros[] = 'Código postal inválido (formato 0000-000).';
        if ($id && !morada_do_cliente($pdo, $id, $cliente['id'])) $erros[] = 'Morada não encontrada.';

        if (!$erros) {
            // A primeira morada é sempre a predefinida
            $stmt = $pdo->prepare("SELECT COUNT(*) FROM moradas WHERE utilizador_id = ?");
            $stmt->execute([$cliente['id']]);
            if ($stmt->fetchColumn() == 0) $form['predefinida'] = 1;

            if ($form['predefinida']) {
                $pdo->prepare("UPDATE moradas SET predefinida = 0 WHERE utilizador_id = ?")->execute([$cliente['id']]);
            }
            $valores = [$form['etiqueta'], $form['nome'], $form['telefone'], $form['morada'], $form['codigo_postal'], $form['cidade'], $form['predefinida']];
            if ($id) {
                $pdo->prepare("UPDATE moradas SET etiqueta=?, nome=?, telefone=?, morada=?, codigo_postal=?, cidade=?, predefinida=? WHERE id=? AND utilizador_id=?")
                    ->execute([...$valores, $id, $cliente['id']]);
                flash('sucesso', 'Morada atualizada.');
            } else {
                $pdo->prepare("INSERT INTO moradas (etiqueta, nome, telefone, morada, codigo_postal, cidade, predefinida, utilizador_id) VALUES (?, ?, ?, ?, ?, ?, ?, ?)")
                    ->execute([...$valores, $cliente['id']]);
                flash('sucesso', 'Morada adicionada.');
            }
            redirecionar('moradas.php');
        }
        $editarId = $id;

    } elseif ($acao === 'predefinida' && morada_do_cliente($pdo, $id, $cliente['id'])) {
        $pdo->prepare("UPDATE moradas SET predefinida = (id = ?) WHERE utilizador_id = ?")->execute([$id, $cliente['id']]);
        flash('sucesso', 'Morada predefinida alterada.');
        redirecionar('moradas.php');

    } elseif ($acao === 'apagar' && ($m = morada_do_cliente($pdo, $id, $cliente['id']))) {
        $pdo->prepare("DELETE FROM moradas WHERE id = ?")->execute([$id]);
        // Se apagou a predefinida, a mais antiga passa a ser a predefinida
        if ($m['predefinida']) {
            $pdo->prepare("UPDATE moradas SET predefinida = 1 WHERE utilizador_id = ? ORDER BY id LIMIT 1")->execute([$cliente['id']]);
        }
        flash('sucesso', 'Morada apagada.');
        redirecionar('moradas.php');
    }
}

$stmt = $pdo->prepare("SELECT * FROM moradas WHERE utilizador_id = ? ORDER BY predefinida DESC, id");
$stmt->execute([$cliente['id']]);
$moradas = $stmt->fetchAll();

$titulo = 'As minhas moradas';
$seccaoConta = 'moradas';
require 'includes/header.php';
?>

<section class="contentor secao conta-layout">
    <?php require 'includes/conta_menu.php'; ?>

    <div class="conta-conteudo">
        <?php mostrar_flash(); ?>
        <h1 class="titulo-conta">As minhas moradas</h1>

        <?php if ($moradas): ?>
            <div class="grelha-moradas">
                <?php foreach ($moradas as $m): ?>
                    <div class="morada-cartao <?= $m['predefinida'] ? 'predefinida' : '' ?>">
                        <div class="morada-topo">
                            <strong><?= e($m['etiqueta']) ?></strong>
                            <?php if ($m['predefinida']): ?><span class="pill-ambar">Predefinida</span><?php endif; ?>
                        </div>
                        <p><?= e($m['nome']) ?><br><?= e($m['morada']) ?><br><?= e($m['codigo_postal']) ?> <?= e($m['cidade']) ?><br>Tel.: <?= e($m['telefone']) ?></p>
                        <div class="morada-acoes">
                            <a href="moradas.php?editar=<?= (int)$m['id'] ?>#formMorada" class="btn-peq">Editar</a>
                            <?php if (!$m['predefinida']): ?>
                                <form method="post">
                                    <?= csrf_campo() ?>
                                    <input type="hidden" name="acao" value="predefinida">
                                    <input type="hidden" name="id" value="<?= (int)$m['id'] ?>">
                                    <button class="btn-peq">Tornar predefinida</button>
                                </form>
                            <?php endif; ?>
                            <form method="post" data-confirmar="Apagar a morada &quot;<?= e($m['etiqueta']) ?>&quot;?">
                                <?= csrf_campo() ?>
                                <input type="hidden" name="acao" value="apagar">
                                <input type="hidden" name="id" value="<?= (int)$m['id'] ?>">
                                <button class="btn-peq btn-perigo-txt">Apagar</button>
                            </form>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php else: ?>
            <p class="sub">Ainda não tens moradas guardadas. Adiciona uma para finalizar encomendas mais depressa.</p>
        <?php endif; ?>

        <form method="post" class="caixa-form form-coluna" id="formMorada">
            <?= csrf_campo() ?>
            <input type="hidden" name="acao" value="guardar">
            <input type="hidden" name="id" value="<?= $editarId ?>">
            <h3><?= $editarId ? 'Editar morada' : 'Nova morada' ?></h3>
            <?php foreach ($erros as $err): ?><div class="alerta alerta-erro"><?= e($err) ?></div><?php endforeach; ?>
            <div class="duas-colunas">
                <label>Nome da morada
                    <input type="text" name="etiqueta" required maxlength="40" placeholder="Casa, Trabalho..." value="<?= e($form['etiqueta']) ?>">
                </label>
                <label>Nome de quem recebe
                    <input type="text" name="nome" required value="<?= e($form['nome']) ?>">
                </label>
            </div>
            <label>Morada
                <input type="text" name="morada" required value="<?= e($form['morada']) ?>">
            </label>
            <div class="tres-colunas">
                <label>Código postal
                    <input type="text" name="codigo_postal" required placeholder="0000-000" value="<?= e($form['codigo_postal']) ?>">
                </label>
                <label>Cidade
                    <input type="text" name="cidade" required value="<?= e($form['cidade']) ?>">
                </label>
                <label>Telefone
                    <input type="tel" name="telefone" required placeholder="912345678" value="<?= e($form['telefone']) ?>">
                </label>
            </div>
            <label class="check-linha">
                <input type="checkbox" name="predefinida" <?= $form['predefinida'] ? 'checked' : '' ?>>
                <span>Usar como morada predefinida</span>
            </label>
            <div class="botoes-linha">
                <button class="btn"><?= $editarId ? 'Guardar alterações' : 'Adicionar morada' ?></button>
                <?php if ($editarId): ?><a href="moradas.php" class="link-seta">Cancelar</a><?php endif; ?>
            </div>
        </form>
    </div>
</section>

<?php require 'includes/footer.php'; ?>
