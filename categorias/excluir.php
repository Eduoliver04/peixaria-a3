<?php
/**
 * Categorias - exclusão (DELETE). Só aceita POST com token CSRF.
 */
require_once __DIR__ . '/../includes/auth.php';
exigirLogin();
exigirPost();

excluirRegistro('categorias', (int) ($_GET['id'] ?? 0),
    'Esta categoria possui produtos vinculados e não pode ser excluída.');

redirecionar('/categorias/index.php');
