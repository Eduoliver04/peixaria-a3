<?php
/**
 * Clientes - exclusão (DELETE).
 */
require_once __DIR__ . '/../includes/auth.php';
exigirLogin();
exigirPost();

excluirRegistro('clientes', (int) ($_GET['id'] ?? 0),
    'Este cliente possui pedidos registrados e não pode ser excluído.');

redirecionar('/clientes/index.php');
