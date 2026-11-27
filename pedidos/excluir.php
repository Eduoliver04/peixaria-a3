<?php
/**
 * Pedidos - exclusão (DELETE).
 * Devolve o estoque (se o pedido não estava cancelado) e apaga o pedido;
 * os itens são apagados automaticamente pelo ON DELETE CASCADE.
 */
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/estoque.php';
exigirLogin();
exigirPost();

$db = conectar();
$id = (int) ($_GET['id'] ?? 0);

$stmt = $db->prepare('SELECT status FROM pedidos WHERE id = ?');
$stmt->execute([$id]);
$status = $stmt->fetchColumn();

if ($status !== false) {
    $db->beginTransaction();
    if ($status !== 'Cancelado') {
        devolverEstoque($db, $id);
    }
    $db->prepare('DELETE FROM pedidos WHERE id = ?')->execute([$id]);
    $db->commit();
    flash('success', "Pedido #{$id} excluído.");
}

redirecionar('/pedidos/index.php');
