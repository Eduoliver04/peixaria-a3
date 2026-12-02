<?php
/**
 * Configurações gerais do sistema.
 * Ajuste os dados de conexão conforme o seu ambiente (XAMPP usa root sem senha).
 */

define('DB_HOST', getenv('DB_HOST') ?: '127.0.0.1');
define('DB_PORT', getenv('DB_PORT') ?: '3306'); // no XAMPP de alguns PCs a porta é 3307
define('DB_NAME', getenv('DB_NAME') ?: 'peixaria_a3');
define('DB_USER', getenv('DB_USER') ?: 'root');
define('DB_PASS', getenv('DB_PASS') !== false ? getenv('DB_PASS') : '');

define('APP_NOME', 'Peixaria Mar Aberto');

// URL base do projeto (pasta dentro do htdocs). Ex.: /peixaria-a3
define('BASE_URL', getenv('BASE_URL') !== false ? getenv('BASE_URL') : '/peixaria-a3');

// Tempo máximo de inatividade da sessão, em segundos (30 minutos)
define('SESSAO_TIMEOUT', 1800);

// Quantidade de tentativas de login antes do bloqueio temporário
define('MAX_TENTATIVAS_LOGIN', 5);
define('BLOQUEIO_SEGUNDOS', 300);

date_default_timezone_set('America/Sao_Paulo');
