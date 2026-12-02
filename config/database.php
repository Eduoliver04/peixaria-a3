<?php
/**
 * Conexão com o banco de dados via PDO.
 * A função conectar() devolve sempre a mesma conexão (padrão "singleton" simples).
 *
 * Tenta a porta configurada e, se falhar, as portas comuns do XAMPP (3306 e 3307),
 * para funcionar em computadores onde o MySQL não está na porta padrão.
 */

require_once __DIR__ . '/config.php';

function conectar(): PDO
{
    static $pdo = null;
    if ($pdo !== null) {
        return $pdo;
    }

    $opcoes = [
        PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION, // erros viram exceções
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,       // arrays associativos
        PDO::ATTR_EMULATE_PREPARES   => false,                  // prepared statements reais
    ];

    $portas = array_unique([defined('DB_PORT') ? (string) DB_PORT : '3306', '3306', '3307']);
    $hosts  = array_unique([DB_HOST, '127.0.0.1', 'localhost']);
    $erros  = [];

    foreach ($portas as $porta) {
        foreach ($hosts as $host) {
            $dsn = 'mysql:host=' . $host . ';port=' . $porta . ';dbname=' . DB_NAME . ';charset=utf8mb4';
            try {
                $pdo = new PDO($dsn, DB_USER, DB_PASS, $opcoes);
                return $pdo;
            } catch (PDOException $e) {
                $erros[] = $host . ':' . $porta . ' -> ' . $e->getMessage();
            }
        }
    }

    // Registra o motivo técnico no log do Apache
    error_log('Erro de conexão: ' . implode(' | ', $erros));
    http_response_code(500);
    echo 'Não foi possível conectar ao banco de dados. Verifique config/config.php.';

    // Os detalhes só aparecem para quem acessa do próprio computador (localhost)
    $ip = $_SERVER['REMOTE_ADDR'] ?? '';
    if (PHP_SAPI === 'cli' || in_array($ip, ['127.0.0.1', '::1'], true)) {
        echo '<pre>' . htmlspecialchars(implode("\n", $erros), ENT_QUOTES, 'UTF-8') . '</pre>';
    }
    exit;
}
