<?php
/**
 * Fornecedores - exclusão (DELETE).
 */
require_once __DIR__ . '/../includes/auth.php';
exigirLogin();
exigirPost();

excluirRegistro('fornecedores', (int) ($_GET['id'] ?? 0),
    'Este fornecedor possui produtos vinculados e não pode ser excluído.');

redirecionar('/fornecedores/index.php');
