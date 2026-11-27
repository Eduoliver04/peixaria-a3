<?php
/**
 * Produtos - exclusão (DELETE).
 */
require_once __DIR__ . '/../includes/auth.php';
exigirLogin();
exigirPost();

excluirRegistro('produtos', (int) ($_GET['id'] ?? 0),
    'Este produto já aparece em pedidos e não pode ser excluído. Marque-o como inativo.');

redirecionar('/produtos/index.php');
