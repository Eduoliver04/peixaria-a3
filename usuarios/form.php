<?php
/**
 * Usuários - inclusão e alteração (somente administradores).
 * A senha é gravada com password_hash(); na edição, deixar em branco mantém a atual.
 */
require_once __DIR__ . '/../includes/auth.php';
exigirAdmin();

$db = conectar();
$id = (int) ($_GET['id'] ?? 0);
$u = ['nome' => '', 'email' => '', 'perfil' => 'operador', 'ativo' => 1];
$erros = [];

if ($id) {
    $stmt = $db->prepare('SELECT id, nome, email, perfil, ativo FROM usuarios WHERE id = ?');
    $stmt->execute([$id]);
    $u = $stmt->fetch() ?: redirecionar('/usuarios/index.php');
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    validarCsrf();
    $u['nome']   = post('nome');
    $u['email']  = mb_strtolower(post('email'));
    $u['perfil'] = post('perfil');
    $u['ativo']  = isset($_POST['ativo']) ? 1 : 0;
    $senha       = $_POST['senha'] ?? '';
    $confirma    = $_POST['confirma'] ?? '';

    if ($u['nome'] === '') $erros['nome'] = 'Informe o nome.';
    if (!filter_var($u['email'], FILTER_VALIDATE_EMAIL)) {
        $erros['email'] = 'E-mail inválido.';
    } else {
        $stmt = $db->prepare('SELECT COUNT(*) FROM usuarios WHERE email = ? AND id <> ?');
        $stmt->execute([$u['email'], $id]);
        if ($stmt->fetchColumn() > 0) $erros['email'] = 'E-mail já cadastrado.';
    }
    if (!in_array($u['perfil'], ['admin', 'operador'], true)) $erros['perfil'] = 'Perfil inválido.';
    if (!$id || $senha !== '') {
        if (mb_strlen($senha) < 8) $erros['senha'] = 'A senha deve ter no mínimo 8 caracteres.';
        elseif ($senha !== $confirma) $erros['confirma'] = 'As senhas não conferem.';
    }
    if ($id === usuarioAtual()['id'] && (!$u['ativo'] || $u['perfil'] !== 'admin')) {
        $erros['perfil'] = 'Você não pode remover o próprio acesso de administrador.';
    }

    if (!$erros) {
        if ($id) {
            $db->prepare('UPDATE usuarios SET nome=?, email=?, perfil=?, ativo=? WHERE id=?')
               ->execute([$u['nome'], $u['email'], $u['perfil'], $u['ativo'], $id]);
            if ($senha !== '') {
                $db->prepare('UPDATE usuarios SET senha_hash=? WHERE id=?')->execute([password_hash($senha, PASSWORD_DEFAULT), $id]);
            }
            flash('success', 'Usuário atualizado.');
        } else {
            $db->prepare('INSERT INTO usuarios (nome, email, senha_hash, perfil, ativo) VALUES (?,?,?,?,?)')
               ->execute([$u['nome'], $u['email'], password_hash($senha, PASSWORD_DEFAULT), $u['perfil'], $u['ativo']]);
            flash('success', 'Usuário cadastrado.');
        }
        redirecionar('/usuarios/index.php');
    }
}

$inv = fn(string $k) => isset($erros[$k]) ? 'is-invalid' : '';
$msg = fn(string $k) => '<div class="invalid-feedback">' . e($erros[$k] ?? '') . '</div>';

$titulo = $id ? 'Editar usuário' : 'Novo usuário';
$menuAtivo = 'usuarios';
require __DIR__ . '/../includes/header.php';
?>
<nav aria-label="breadcrumb"><ol class="breadcrumb">
    <li class="breadcrumb-item"><a href="index.php">Usuários</a></li>
    <li class="breadcrumb-item active"><?= e($titulo) ?></li>
</ol></nav>

<div class="card border-0 shadow-sm" style="max-width: 720px">
    <div class="card-body">
        <h1 class="h4 mb-3"><?= e($titulo) ?></h1>
        <form method="post" novalidate>
            <?= csrfCampo() ?>
            <div class="row g-3">
                <div class="col-md-6">
                    <label for="nome" class="form-label">Nome *</label>
                    <input type="text" id="nome" name="nome" maxlength="100" class="form-control <?= $inv('nome') ?>" value="<?= e($u['nome']) ?>">
                    <?= $msg('nome') ?>
                </div>
                <div class="col-md-6">
                    <label for="email" class="form-label">E-mail *</label>
                    <input type="email" id="email" name="email" maxlength="120" class="form-control <?= $inv('email') ?>" value="<?= e($u['email']) ?>">
                    <?= $msg('email') ?>
                </div>
                <div class="col-md-6">
                    <label for="senha" class="form-label">Senha <?= $id ? '(deixe em branco para manter)' : '*' ?></label>
                    <input type="password" id="senha" name="senha" autocomplete="new-password" class="form-control <?= $inv('senha') ?>">
                    <?= $msg('senha') ?>
                </div>
                <div class="col-md-6">
                    <label for="confirma" class="form-label">Confirmar senha</label>
                    <input type="password" id="confirma" name="confirma" autocomplete="new-password" class="form-control <?= $inv('confirma') ?>">
                    <?= $msg('confirma') ?>
                </div>
                <div class="col-md-6">
                    <label for="perfil" class="form-label">Perfil *</label>
                    <select id="perfil" name="perfil" class="form-select <?= $inv('perfil') ?>">
                        <?= opcoes([['id' => 'operador', 'nome' => 'Operador'], ['id' => 'admin', 'nome' => 'Administrador']], $u['perfil']) ?>
                    </select>
                    <?= $msg('perfil') ?>
                </div>
                <div class="col-md-6 d-flex align-items-end">
                    <div class="form-check form-switch mb-2">
                        <input class="form-check-input" type="checkbox" role="switch" id="ativo" name="ativo" <?= $u['ativo'] ? 'checked' : '' ?>>
                        <label class="form-check-label" for="ativo">Usuário ativo</label>
                    </div>
                </div>
            </div>
            <div class="mt-4">
                <button class="btn btn-mar"><i class="bi bi-check-lg me-1"></i>Salvar</button>
                <a href="index.php" class="btn btn-outline-secondary">Cancelar</a>
            </div>
        </form>
    </div>
</div>

<?php require __DIR__ . '/../includes/footer.php'; ?>
