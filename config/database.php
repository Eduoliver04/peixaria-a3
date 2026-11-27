<?php
/**
 * Conexão com o banco de dados via PDO.
 * A função conectar() devolve sempre a mesma conexão (padrão "singleton" simples).
 */

require_once __DIR__ . '/config.php';

function conectar(): PDO
{
    static $pdo = null;

    if ($pdo === null) {
        $dsn = 'mysql:host=' . DB_HOST . ';dbname=' . DB_NAME . ';charset=utf8mb4';
        try {
            $pdo = new PDO($dsn, DB_USER, DB_PASS, [
                PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION, // erros viram exceções
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,       // arrays associativos
                PDO::ATTR_EMULATE_PREPARES   => false,                  // prepared statements reais
            ]);
        } catch (PDOException $e) {
            // Não exibimos a mensagem técnica ao usuário (segurança)
            error_log('Erro de conexão: ' . $e->getMessage());
            http_response_code(500);
            exit('Não foi possível conectar ao banco de dados. Verifique config/config.php.');
        }
    }

    return $pdo;
}
