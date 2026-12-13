<?php
// Menu lateral da área de cliente. Cada página define $seccaoConta antes de incluir.
$itensConta = [
    'encomendas' => ['conta.php', 'As minhas encomendas'],
    'perfil'     => ['perfil.php', 'Os meus dados'],
    'moradas'    => ['moradas.php', 'As minhas moradas'],
    'favoritos'  => ['favoritos.php', 'Favoritos'],
];
?>
<aside class="conta-menu">
    <div class="conta-ola">
        <span class="avatar"><?= e(mb_substr($cliente['nome'], 0, 1)) ?></span>
        <div>
            <strong><?= e($cliente['nome']) ?></strong>
            <small><?= e($cliente['email']) ?></small>
        </div>
    </div>
    <nav>
        <?php foreach ($itensConta as $chave => [$url, $nome]): ?>
            <a href="<?= $url ?>" class="<?= ($seccaoConta ?? '') === $chave ? 'ativo' : '' ?>"><?= $nome ?></a>
        <?php endforeach; ?>
        <a href="logout.php" class="sair">Terminar sessão</a>
    </nav>
</aside>
