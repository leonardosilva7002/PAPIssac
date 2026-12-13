<?php
require_once 'includes/auth.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && csrf_valido()) {
    $id = (int)($_POST['id'] ?? 0);
    $acao = $_POST['acao'] ?? '';
    if ($acao === 'lida') {
        $pdo->prepare("UPDATE mensagens SET lida = 1 - lida WHERE id = ?")->execute([$id]);
    } elseif ($acao === 'apagar') {
        $pdo->prepare("DELETE FROM mensagens WHERE id = ?")->execute([$id]);
        flash('sucesso', 'Mensagem apagada.');
    }
    redirecionar('mensagens.php' . (isset($_GET['filtro']) ? '?filtro=' . urlencode($_GET['filtro']) : ''));
}

$filtro = $_GET['filtro'] ?? '';
$sql = "SELECT * FROM mensagens" . ($filtro === 'por_ler' ? " WHERE lida = 0" : '') . " ORDER BY lida ASC, criado_em DESC";
$mensagens = $pdo->query($sql)->fetchAll();

$titulo = 'Mensagens';
$pagina = 'mensagens';
require 'includes/header.php';
?>

<div class="filtro-estados">
    <a href="mensagens.php" class="<?= $filtro === '' ? 'ativo' : '' ?>">Todas</a>
    <a href="mensagens.php?filtro=por_ler" class="<?= $filtro === 'por_ler' ? 'ativo' : '' ?>">Por ler</a>
</div>

<?php if ($mensagens): ?>
    <div class="lista-mensagens">
        <?php foreach ($mensagens as $m): ?>
            <article class="mensagem <?= $m['lida'] ? '' : 'nova' ?>">
                <div class="mensagem-topo">
                    <div>
                        <strong><?= e($m['nome']) ?></strong> · <a href="mailto:<?= e($m['email']) ?>?subject=<?= rawurlencode('Re: ' . $m['assunto']) ?>"><?= e($m['email']) ?></a>
                        <div class="assunto"><?= e($m['assunto']) ?></div>
                    </div>
                    <span class="data-msg"><?= data_pt($m['criado_em'], true) ?></span>
                </div>
                <p><?= nl2br(e($m['mensagem'])) ?></p>
                <div class="acoes acoes-esq">
                    <a href="mailto:<?= e($m['email']) ?>?subject=<?= rawurlencode('Re: ' . $m['assunto']) ?>" class="btn-peq">Responder por email</a>
                    <form method="post">
                        <?= csrf_campo() ?>
                        <input type="hidden" name="acao" value="lida">
                        <input type="hidden" name="id" value="<?= (int)$m['id'] ?>">
                        <button class="btn-peq"><?= $m['lida'] ? 'Marcar como por ler' : 'Marcar como lida' ?></button>
                    </form>
                    <form method="post" class="confirmar" data-msg="Apagar esta mensagem?">
                        <?= csrf_campo() ?>
                        <input type="hidden" name="acao" value="apagar">
                        <input type="hidden" name="id" value="<?= (int)$m['id'] ?>">
                        <button class="btn-peq btn-perigo">Apagar</button>
                    </form>
                </div>
            </article>
        <?php endforeach; ?>
    </div>
<?php else: ?>
    <section class="painel"><p class="vazio-txt">Não há mensagens<?= $filtro ? ' por ler' : '' ?>.</p></section>
<?php endif; ?>

<?php require 'includes/footer.php'; ?>
