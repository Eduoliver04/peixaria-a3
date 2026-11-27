<?php
/**
 * Funções de autenticação e controle de acesso.
 */

require_once __DIR__ . '/sessao.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/funcoes.php';

/**
 * Tenta autenticar o usuário. Retorna true em caso de sucesso
 * ou uma string com a mensagem de erro.
 */
function fazerLogin(string $email, string $senha): bool|string
{
    // Bloqueio por excesso de tentativas (proteção contra força bruta)
    $tentativas = $_SESSION['login_tentativas'] ?? 0;
    $bloqueioAte = $_SESSION['login_bloqueio_ate'] ?? 0;

    if ($bloqueioAte > time()) {
        $minutos = ceil(($bloqueioAte - time()) / 60);
        return "Muitas tentativas. Tente novamente em {$minutos} minuto(s).";
    }

    $stmt = conectar()->prepare('SELECT id, nome, email, senha_hash, perfil FROM usuarios WHERE email = ? AND ativo = 1');
    $stmt->execute([$email]);
    $usuario = $stmt->fetch();

    // password_verify compara a senha digitada com o hash salvo no banco
    if (!$usuario || !password_verify($senha, $usuario['senha_hash'])) {
        $tentativas++;
        $_SESSION['login_tentativas'] = $tentativas;
        if ($tentativas >= MAX_TENTATIVAS_LOGIN) {
            $_SESSION['login_bloqueio_ate'] = time() + BLOQUEIO_SEGUNDOS;
            $_SESSION['login_tentativas'] = 0;
        }
        // Mensagem genérica: não revela se o e-mail existe
        return 'E-mail ou senha inválidos.';
    }

    // Novo ID de sessão após o login (evita fixação de sessão)
    session_regenerate_id(true);

    unset($_SESSION['login_tentativas'], $_SESSION['login_bloqueio_ate']);
    $_SESSION['usuario'] = [
        'id'     => (int) $usuario['id'],
        'nome'   => $usuario['nome'],
        'email'  => $usuario['email'],
        'perfil' => $usuario['perfil'],
    ];
    $_SESSION['ultima_atividade'] = time();
    $_SESSION['user_agent'] = $_SERVER['HTTP_USER_AGENT'] ?? '';

    conectar()->prepare('UPDATE usuarios SET ultimo_acesso = NOW() WHERE id = ?')->execute([$usuario['id']]);

    return true;
}

/** Encerra a sessão completamente. */
function fazerLogout(): void
{
    $_SESSION = [];
    if (ini_get('session.use_cookies')) {
        $p = session_get_cookie_params();
        setcookie(session_name(), '', time() - 42000, $p['path'], $p['domain'], $p['secure'], $p['httponly']);
    }
    session_destroy();
}

/** Usuário está logado? */
function estaLogado(): bool
{
    return isset($_SESSION['usuario']);
}

/**
 * Protege uma página: redireciona para o login se não houver sessão válida.
 * Também verifica tempo de inatividade e troca de navegador (sequestro de sessão).
 */
function exigirLogin(): void
{
    if (!estaLogado()) {
        redirecionar('/login.php');
    }

    $expirou = (time() - ($_SESSION['ultima_atividade'] ?? 0)) > SESSAO_TIMEOUT;
    $outroNavegador = ($_SESSION['user_agent'] ?? '') !== ($_SERVER['HTTP_USER_AGENT'] ?? '');

    if ($expirou || $outroNavegador) {
        fazerLogout();
        session_start();
        flash('warning', 'Sua sessão expirou. Faça login novamente.');
        redirecionar('/login.php');
    }

    $_SESSION['ultima_atividade'] = time();
}

/** Restringe a página a administradores. */
function exigirAdmin(): void
{
    exigirLogin();
    if (usuarioAtual()['perfil'] !== 'admin') {
        flash('danger', 'Acesso permitido apenas para administradores.');
        redirecionar('/index.php');
    }
}

function usuarioAtual(): ?array
{
    return $_SESSION['usuario'] ?? null;
}

function ehAdmin(): bool
{
    return (usuarioAtual()['perfil'] ?? '') === 'admin';
}
