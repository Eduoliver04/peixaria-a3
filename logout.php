<?php
/**
 * Encerra a sessão (somente via POST com token CSRF).
 */
require_once __DIR__ . '/includes/auth.php';

exigirPost();
fazerLogout();

session_start();
flash('info', 'Você saiu do sistema.');
redirecionar('/login.php');
