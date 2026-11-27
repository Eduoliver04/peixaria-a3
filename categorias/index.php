<?php
/**
 * Categorias - listagem (READ) com busca por nome.
 */
require_once __DIR__ . '/../includes/auth.php';
exigirLogin();

$busca = get('busca');

$sql = 'SELECT c.id, c.nome, c.descricao, COUNT(p.id) AS qtd_produtos
          FROM categorias c
          LEFT JOIN produtos p ON p.categoria_id = c.id
         WHERE c.nome LIKE ?
         GROUP BY c.id
         ORDER BY c.nome';
$stmt = conectar()->prepare($sql);
$stmt->execute(['%' . $busca . '%']);
$categorias = $stmt->fetchAll();

$titulo = 'Categorias';
$menuAtivo = 'categorias';
require __DIR__ . '/../includes/header.php';
?>
<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
    <h1 class="h3 mb-0"><i class="bi bi-tags me-2"></i>Categorias</h1>
    <a href="form.php" class="btn btn-mar"><i class="bi bi-plus-lg me-1"></i>Nova categoria</a>
</div>

<form class="card card-body border-0 shadow-sm mb-3" method="get">
    <div class="input-group">
        <input type="search" name="busca" class="form-control" placeholder="Buscar por nome" value="<?= e($busca) ?>">
        <button class="btn btn-outline-secondary"><i class="bi bi-search"></i> Buscar</button>
    </div>
</form>

<div class="card border-0 shadow-sm">
    <div class="table-responsive">
        <table class="table table-hover mb-0">
            <thead class="table-light"><tr><th>Nome</th><th>Descrição</th><th class="text-center">Produtos</th><th class="acoes">Ações</th></tr></thead>
            <tbody>
            <?php foreach ($categorias as $c): ?>
                <tr>
                    <td class="fw-semibold"><?= e($c['nome']) ?></td>
                    <td><?= e($c['descricao']) ?></td>
                    <td class="text-center"><span class="badge text-bg-secondary"><?= $c['qtd_produtos'] ?></span></td>
                    <td class="acoes">
                        <a href="form.php?id=<?= $c['id'] ?>" class="btn btn-sm btn-outline-primary" title="Editar"><i class="bi bi-pencil"></i></a>
                        <button class="btn btn-sm btn-outline-danger" title="Excluir" data-bs-toggle="modal" data-bs-target="#modalExcluir"
                                data-acao="excluir.php?id=<?= $c['id'] ?>" data-nome="<?= e($c['nome']) ?>"><i class="bi bi-trash"></i></button>
                    </td>
                </tr>
            <?php endforeach; ?>
            <?php if (!$categorias): ?>
                <tr><td colspan="4" class="text-center text-body-secondary py-4">Nenhuma categoria encontrada.</td></tr>
            <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<?php require __DIR__ . '/../includes/footer.php'; ?>
