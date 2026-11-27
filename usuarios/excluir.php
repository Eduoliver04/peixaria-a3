<?php
/**
 * Usuários - exclusão (somente administradores; não permite excluir a si mesmo).
 */
require_once __DIR__ . '/../includes/auth.php';
exigirAdmin();
exigirPost();

$id = (int) ($_GET['id'] ?? 0);
if ($id === usuarioAtual()['id']) {
    flash('danger', 'Você não pode excluir o próprio usuário.');
} else {
    excluirRegistro('usuarios', $id,
        'Este usuário registrou pedidos e não pode ser excluído. Desative-o na edição.');
}

redirecionar('/usuarios/index.php');
