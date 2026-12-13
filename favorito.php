<?php
/* Adiciona ou remove um perfume dos favoritos (só por POST) e volta à página anterior */
require_once 'includes/init.php';

$voltar = url_segura($_POST['voltar'] ?? null, 'favoritos.php');

if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !csrf_valido()) {
    redirecionar($voltar);
}

if (!$cliente) {
    flash('info', 'Inicia sessão para guardares perfumes nos favoritos.');
    redirecionar('login.php?voltar=' . urlencode($voltar));
}

$id = (int)($_POST['id'] ?? 0);

if (in_array($id, $favoritos_ids, true)) {
    $pdo->prepare("DELETE FROM favoritos WHERE utilizador_id = ? AND produto_id = ?")->execute([$cliente['id'], $id]);
} else {
    $stmt = $pdo->prepare("SELECT id FROM produtos WHERE id = ? AND ativo = 1");
    $stmt->execute([$id]);
    if ($stmt->fetch()) {
        $pdo->prepare("INSERT IGNORE INTO favoritos (utilizador_id, produto_id) VALUES (?, ?)")->execute([$cliente['id'], $id]);
    }
}

redirecionar($voltar);
