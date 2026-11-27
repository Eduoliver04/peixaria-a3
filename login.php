<?php
/**
 * Tela de login.
 */
require_once __DIR__ . '/includes/auth.php';

if (estaLogado()) {
    redirecionar('/index.php');
}

$erro = '';
$email = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    validarCsrf();
    $email = post('email');
    $senha = $_POST['senha'] ?? '';

    if ($email === '' || $senha === '') {
        $erro = 'Informe e-mail e senha.';
    } else {
        $resultado = fazerLogin($email, $senha);
        if ($resultado === true) {
            flash('success', 'Bem-vindo(a), ' . usuarioAtual()['nome'] . '!');
            redirecionar('/index.php');
        }
        $erro = $resultado;
    }
}
?>
<!doctype html>
<html lang="pt-BR">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Login · <?= e(APP_NOME) ?></title>
    <link href="<?= url('/assets/vendor/bootstrap/css/bootstrap.min.css') ?>" rel="stylesheet">
    <link href="<?= url('/assets/vendor/bootstrap-icons/bootstrap-icons.min.css') ?>" rel="stylesheet">
    <link href="<?= url('/assets/css/estilo.css') ?>" rel="stylesheet">
</head>
<body>
<div class="pagina-login d-flex align-items-center justify-content-center px-3">
    <div class="card shadow-lg border-0" style="max-width: 400px; width: 100%;">
        <div class="card-body p-4 p-md-5">
            <div class="text-center mb-4">
                <i class="bi bi-water text-mar" style="font-size: 3rem;"></i>
                <h1 class="h4 mt-2 mb-0"><?= e(APP_NOME) ?></h1>
                <p class="text-body-secondary small">Sistema de gestão</p>
            </div>

            <?php foreach (obterFlash() as $msg): ?>
                <div class="alert alert-<?= e($msg['tipo']) ?> py-2"><?= e($msg['mensagem']) ?></div>
            <?php endforeach; ?>
            <?php if ($erro): ?>
                <div class="alert alert-danger py-2"><i class="bi bi-x-circle me-1"></i><?= e($erro) ?></div>
            <?php endif; ?>

            <form method="post" novalidate>
                <?= csrfCampo() ?>
                <div class="form-floating mb-3">
                    <input type="email" class="form-control" id="email" name="email" placeholder="seu@email.com" value="<?= e($email) ?>" required autofocus>
                    <label for="email">E-mail</label>
                </div>
                <div class="form-floating mb-4">
                    <input type="password" class="form-control" id="senha" name="senha" placeholder="Senha" required>
                    <label for="senha">Senha</label>
                </div>
                <button type="submit" class="btn btn-mar w-100 py-2"><i class="bi bi-box-arrow-in-right me-1"></i>Entrar</button>
            </form>
            <p class="text-center text-body-secondary small mt-4 mb-0">Teste: admin@peixaria.com / peixaria123</p>
        </div>
    </div>
</div>
</body>
</html>
