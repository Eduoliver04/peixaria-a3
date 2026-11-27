<?php
/**
 * Cabeçalho comum: <head>, Bootstrap e barra de navegação.
 * Antes de incluir, a página pode definir $titulo e $menuAtivo.
 */
$titulo    = $titulo ?? APP_NOME;
$menuAtivo = $menuAtivo ?? '';
$usuario   = usuarioAtual();

function itemMenu(string $chave, string $href, string $icone, string $texto, string $ativo): string
{
    $classe = $chave === $ativo ? 'nav-link active' : 'nav-link';
    return '<li class="nav-item"><a class="' . $classe . '" href="' . url($href) . '"><i class="bi ' . $icone . ' me-1"></i>' . $texto . '</a></li>';
}
?>
<!doctype html>
<html lang="pt-BR">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= e($titulo) ?> · <?= e(APP_NOME) ?></title>
    <link href="<?= url('/assets/vendor/bootstrap/css/bootstrap.min.css') ?>" rel="stylesheet">
    <link href="<?= url('/assets/vendor/bootstrap-icons/bootstrap-icons.min.css') ?>" rel="stylesheet">
    <link href="<?= url('/assets/css/estilo.css') ?>" rel="stylesheet">
</head>
<body class="bg-body-tertiary">

<?php if ($usuario): ?>
<nav class="navbar navbar-expand-lg navbar-dark bg-mar shadow-sm">
    <div class="container-fluid">
        <a class="navbar-brand fw-semibold" href="<?= url('/index.php') ?>"><i class="bi bi-water me-1"></i><?= e(APP_NOME) ?></a>
        <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#menu" aria-controls="menu" aria-expanded="false" aria-label="Abrir menu">
            <span class="navbar-toggler-icon"></span>
        </button>
        <div class="collapse navbar-collapse" id="menu">
            <ul class="navbar-nav me-auto">
                <?= itemMenu('inicio', '/index.php', 'bi-house', 'Início', $menuAtivo) ?>
                <?= itemMenu('pedidos', '/pedidos/index.php', 'bi-receipt', 'Pedidos', $menuAtivo) ?>
                <?= itemMenu('produtos', '/produtos/index.php', 'bi-basket', 'Produtos', $menuAtivo) ?>
                <?= itemMenu('clientes', '/clientes/index.php', 'bi-people', 'Clientes', $menuAtivo) ?>
                <li class="nav-item dropdown">
                    <a class="nav-link dropdown-toggle <?= in_array($menuAtivo, ['categorias', 'fornecedores', 'usuarios']) ? 'active' : '' ?>" href="#" role="button" data-bs-toggle="dropdown" aria-expanded="false">
                        <i class="bi bi-gear me-1"></i>Cadastros
                    </a>
                    <ul class="dropdown-menu">
                        <li><a class="dropdown-item" href="<?= url('/categorias/index.php') ?>"><i class="bi bi-tags me-2"></i>Categorias</a></li>
                        <li><a class="dropdown-item" href="<?= url('/fornecedores/index.php') ?>"><i class="bi bi-truck me-2"></i>Fornecedores</a></li>
                        <?php if (ehAdmin()): ?>
                        <li><hr class="dropdown-divider"></li>
                        <li><a class="dropdown-item" href="<?= url('/usuarios/index.php') ?>"><i class="bi bi-person-lock me-2"></i>Usuários</a></li>
                        <?php endif; ?>
                    </ul>
                </li>
                <?= itemMenu('relatorios', '/relatorios/vendas.php', 'bi-bar-chart', 'Relatórios', $menuAtivo) ?>
            </ul>
            <div class="d-flex align-items-center gap-3 text-white">
                <span class="small"><i class="bi bi-person-circle me-1"></i><?= e($usuario['nome']) ?>
                    <span class="badge text-bg-light ms-1"><?= e($usuario['perfil']) ?></span></span>
                <form method="post" action="<?= url('/logout.php') ?>" class="m-0">
                    <?= csrfCampo() ?>
                    <button class="btn btn-outline-light btn-sm"><i class="bi bi-box-arrow-right me-1"></i>Sair</button>
                </form>
            </div>
        </div>
    </div>
</nav>
<?php endif; ?>

<main class="container py-4">
    <?php foreach (obterFlash() as $msg): ?>
        <div class="alert alert-<?= e($msg['tipo']) ?> alert-dismissible fade show" role="alert">
            <?= e($msg['mensagem']) ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Fechar"></button>
        </div>
    <?php endforeach; ?>
