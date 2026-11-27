<?php
/**
 * Inicialização segura da sessão.
 * Incluído por todas as páginas antes de qualquer saída HTML.
 */

require_once __DIR__ . '/../config/config.php';

if (session_status() === PHP_SESSION_NONE) {
    // Configurações de segurança do cookie de sessão
    ini_set('session.use_strict_mode', '1');   // rejeita IDs de sessão não gerados pelo servidor
    ini_set('session.use_only_cookies', '1');  // nunca aceita ID de sessão pela URL

    session_set_cookie_params([
        'lifetime' => 0,                                   // expira ao fechar o navegador
        'path'     => '/',
        'secure'   => !empty($_SERVER['HTTPS']),           // só HTTPS quando disponível
        'httponly' => true,                                // JavaScript não lê o cookie (XSS)
        'samesite' => 'Strict',                            // dificulta CSRF
    ]);

    session_name('PEIXARIA_SESSID');
    session_start();
}
