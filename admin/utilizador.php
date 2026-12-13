<?php
require_once 'includes/auth.php';

$id = (int)($_GET['id'] ?? 0);
$stmt = $pdo->prepare("SELECT * FROM utilizadores WHERE id = ?");
$stmt->execute([$id]);
$u = $stmt->fetch();
if (!$u) {
    flash('erro', 'Cliente não encontrado.');
    redirecionar('utilizadores.php');
}

$erros = [];
if ($_SERVER['REQUEST_METHOD'] === 'POST' && csrf_valido()) {
    $acao = $_POST['acao'] ?? '';

    if ($acao === 'guardar') {
        $nome  = trim($_POST['nome'] ?? '');
        $email = trim($_POST['email'] ?? '');
        $tel   = trim($_POST['telefone'] ?? '');
        $nova  = $_POST['nova_password'] ?? '';

        if (mb_strlen($nome) < 3) $erros[] = 'O nome tem de ter pelo menos 3 letras.';
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) $erros[] = 'Email inválido.';
        if ($tel !== '' && !preg_match('/^[29]\d{8}$/', $tel)) $erros[] = 'Telefone inválido.';
        if ($nova !== '' && strlen($nova) < 8) $erros[] = 'A nova password tem de ter pelo menos 8 caracteres.';
        $stmt = $pdo->prepare("SELECT id FROM utilizadores WHERE email = ? AND id <> ?");
        $stmt->execute([$email, $id]);
        if ($stmt->fetch()) $erros[] = 'Esse email já pertence a outro cliente.';

        if (!$erros) {
            $pdo->prepare("UPDATE utilizadores SET nome = ?, email = ?, telefone = ? WHERE id = ?")->execute([$nome, $email, $tel ?: null, $id]);
            if ($nova !== '') {
                $pdo->prepare("UPDATE utilizadores SET password = ? WHERE id = ?")->execute([password_hash($nova, PASSWORD_DEFAULT), $id]);
            }
            flash('sucesso', 'Cliente atualizado' . ($nova !== '' ? ' (password alterada)' : '') . '.');
            redirecionar('utilizador.php?id=' . $id);
        }

    } elseif ($acao === 'apagar') {
        // As encomendas ficam guardadas (utilizador_id passa a NULL) para não se perder o histórico de vendas
        $pdo->prepare("DELETE FROM utilizadores WHERE id = ?")->execute([$id]);
        flash('sucesso', 'Conta de ' . $u['nome'] . ' apagada. As encomendas foram mantidas.');
        redirecionar('utilizadores.php');
    }
}

$stmt = $pdo->prepare("SELECT * FROM encomendas WHERE utilizador_id = ? ORDER BY criado_em DESC");
$stmt->execute([$id]);
$encomendas = $stmt->fetchAll();

$stmt = $pdo->prepare("SELECT * FROM moradas WHERE utilizador_id = ? ORDER BY predefinida DESC, id");
$stmt->execute([$id]);
$moradas = $stmt->fetchAll();

$stmt = $pdo->prepare("SELECT p.nome FROM favoritos f JOIN produtos p ON p.id = f.produto_id WHERE f.utilizador_id = ?");
$stmt->execute([$id]);
$favoritos = $stmt->fetchAll(PDO::FETCH_COLUMN);

$titulo = $u['nome'];
$pagina = 'utilizadores';
require 'includes/header.php';
?>

<a href="utilizadores.php" class="voltar-link">← Todos os utilizadores</a>

<div class="duas-col">
    <div>
        <section class="painel">
            <h2>Encomendas (<?= count($encomendas) ?>)</h2>
            <?php if ($encomendas): ?>
                <table class="tabela">
                    <thead><tr><th>Nº</th><th>Data</th><th>Total</th><th>Estado</th></tr></thead>
                    <tbody>
                    <?php foreach ($encomendas as $enc): ?>
                        <tr>
                            <td><a href="encomendas.php?id=<?= (int)$enc['id'] ?>">#<?= (int)$enc['id'] ?></a></td>
                            <td><?= data_pt($enc['criado_em']) ?></td>
                            <td><?= preco($enc['total']) ?></td>
                            <td><span class="estado <?= classe_estado($enc['estado']) ?>"><?= e($enc['estado']) ?></span></td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            <?php else: ?>
                <p class="vazio-txt">Este cliente ainda não fez encomendas.</p>
            <?php endif; ?>
        </section>

        <section class="painel">
            <h2>Moradas</h2>
            <?php if ($moradas): ?>
                <ul class="lista-simples">
                    <?php foreach ($moradas as $m): ?>
                        <li><strong><?= e($m['etiqueta']) ?></strong><?= $m['predefinida'] ? ' <span class="pill pill-ambar">predefinida</span>' : '' ?><br>
                            <?= e($m['morada']) ?>, <?= e($m['codigo_postal']) ?> <?= e($m['cidade']) ?> · <?= e($m['telefone']) ?></li>
                    <?php endforeach; ?>
                </ul>
            <?php else: ?>
                <p class="vazio-txt">Sem moradas guardadas.</p>
            <?php endif; ?>
            <h3 class="sub-h">Favoritos</h3>
            <p><?= $favoritos ? e(implode(', ', $favoritos)) : '<span class="vazio-txt">Nenhum</span>' ?></p>
        </section>
    </div>

    <div>
        <section class="painel">
            <h2>Dados do cliente</h2>
            <?php foreach ($erros as $err): ?><div class="alerta alerta-erro"><?= e($err) ?></div><?php endforeach; ?>
            <form method="post" class="form">
                <?= csrf_campo() ?>
                <input type="hidden" name="acao" value="guardar">
                <label>Nome <input type="text" name="nome" required value="<?= e($_POST['nome'] ?? $u['nome']) ?>"></label>
                <label>Email <input type="email" name="email" required value="<?= e($_POST['email'] ?? $u['email']) ?>"></label>
                <label>Telefone <input type="text" name="telefone" value="<?= e($_POST['telefone'] ?? $u['telefone']) ?>"></label>
                <label>Definir nova password <input type="password" name="nova_password" minlength="8" placeholder="Deixa vazio para não alterar" autocomplete="new-password"></label>
                <button class="btn">Guardar</button>
            </form>
            <dl class="dados mt">
                <dt>Registo</dt><dd><?= data_pt($u['criado_em'], true) ?></dd>
                <dt>Nascimento</dt><dd><?= $u['data_nascimento'] ? data_pt($u['data_nascimento']) : '—' ?></dd>
                <dt>Newsletter</dt><dd><?= $u['newsletter'] ? 'Sim' : 'Não' ?></dd>
            </dl>
        </section>

        <section class="painel zona-perigo">
            <h2>Apagar conta</h2>
            <p class="ajuda">Apaga os dados pessoais, moradas e favoritos. As encomendas ficam guardadas por razões fiscais.</p>
            <form method="post" class="confirmar" data-msg="Apagar a conta de <?= e($u['nome']) ?>? Esta ação não pode ser desfeita.">
                <?= csrf_campo() ?>
                <input type="hidden" name="acao" value="apagar">
                <button class="btn btn-perigo-cheio">Apagar conta</button>
            </form>
        </section>
    </div>
</div>

<?php require 'includes/footer.php'; ?>
