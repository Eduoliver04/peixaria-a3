<?php
/**
 * Usuários - listagem (somente administradores).
 */
require_once __DIR__ . '/../includes/auth.php';
exigirAdmin();

$usuarios = conectar()->query('SELECT id, nome, email, perfil, ativo, ultimo_acesso FROM usuarios ORDER BY nome')->fetchAll();

$titulo = 'Usuários';
$menuAtivo = 'usuarios';
require __DIR__ . '/../includes/header.php';
?>
<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
    <h1 class="h3 mb-0"><i class="bi bi-person-lock me-2"></i>Usuários</h1>
    <a href="form.php" class="btn btn-mar"><i class="bi bi-plus-lg me-1"></i>Novo usuário</a>
</div>

<div class="card border-0 shadow-sm">
    <div class="table-responsive">
        <table class="table table-hover mb-0">
            <thead class="table-light"><tr><th>Nome</th><th>E-mail</th><th>Perfil</th><th>Situação</th><th>Último acesso</th><th class="acoes">Ações</th></tr></thead>
            <tbody>
            <?php foreach ($usuarios as $u): ?>
                <tr>
                    <td class="fw-semibold"><?= e($u['nome']) ?></td>
                    <td><?= e($u['email']) ?></td>
                    <td><span class="badge text-bg-<?= $u['perfil'] === 'admin' ? 'dark' : 'light' ?>"><?= e($u['perfil']) ?></span></td>
                    <td><span class="badge text-bg-<?= $u['ativo'] ? 'success' : 'secondary' ?>"><?= $u['ativo'] ? 'Ativo' : 'Inativo' ?></span></td>
                    <td class="small"><?= $u['ultimo_acesso'] ? date('d/m/Y H:i', strtotime($u['ultimo_acesso'])) : '-' ?></td>
                    <td class="acoes">
                        <a href="form.php?id=<?= $u['id'] ?>" class="btn btn-sm btn-outline-primary" title="Editar"><i class="bi bi-pencil"></i></a>
                        <?php if ($u['id'] !== usuarioAtual()['id']): ?>
                        <button class="btn btn-sm btn-outline-danger" title="Excluir" data-bs-toggle="modal" data-bs-target="#modalExcluir"
                                data-acao="excluir.php?id=<?= $u['id'] ?>" data-nome="<?= e($u['nome']) ?>"><i class="bi bi-trash"></i></button>
                        <?php endif; ?>
                    </td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>

<?php require __DIR__ . '/../includes/footer.php'; ?>
