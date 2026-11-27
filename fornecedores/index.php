<?php
/**
 * Fornecedores - listagem (READ) com filtros por texto e UF.
 */
require_once __DIR__ . '/../includes/auth.php';
exigirLogin();

$db = conectar();
$busca = get('busca');
$uf = get('uf');

$where = ['(f.razao_social LIKE :busca1 OR f.cnpj LIKE :busca2 OR f.cidade LIKE :busca3)'];
$termo = '%' . $busca . '%';
// Com prepares nativos, cada marcador nomeado só pode aparecer uma vez
$params = [':busca1' => $termo, ':busca2' => $termo, ':busca3' => $termo];
if ($uf !== '') {
    $where[] = 'f.uf = :uf';
    $params[':uf'] = $uf;
}

$stmt = $db->prepare('SELECT f.*, COUNT(p.id) AS qtd_produtos
                        FROM fornecedores f
                        LEFT JOIN produtos p ON p.fornecedor_id = f.id
                       WHERE ' . implode(' AND ', $where) . '
                       GROUP BY f.id
                       ORDER BY f.razao_social');
$stmt->execute($params);
$fornecedores = $stmt->fetchAll();

$ufs = $db->query('SELECT DISTINCT uf FROM fornecedores ORDER BY uf')->fetchAll(PDO::FETCH_COLUMN);

$titulo = 'Fornecedores';
$menuAtivo = 'fornecedores';
require __DIR__ . '/../includes/header.php';
?>
<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
    <h1 class="h3 mb-0"><i class="bi bi-truck me-2"></i>Fornecedores</h1>
    <a href="form.php" class="btn btn-mar"><i class="bi bi-plus-lg me-1"></i>Novo fornecedor</a>
</div>

<form class="card card-body border-0 shadow-sm mb-3" method="get">
    <div class="row g-2">
        <div class="col-md-8"><input type="search" name="busca" class="form-control" placeholder="Razão social, CNPJ ou cidade" value="<?= e($busca) ?>"></div>
        <div class="col-md-2">
            <select name="uf" class="form-select" aria-label="UF">
                <option value="">Todas as UFs</option>
                <?= opcoes($ufs, $uf) ?>
            </select>
        </div>
        <div class="col-md-2 d-grid"><button class="btn btn-outline-secondary"><i class="bi bi-search"></i> Filtrar</button></div>
    </div>
</form>

<div class="card border-0 shadow-sm">
    <div class="table-responsive">
        <table class="table table-hover mb-0">
            <thead class="table-light"><tr><th>Razão social</th><th>CNPJ</th><th>Contato</th><th>Cidade/UF</th><th class="text-center">Produtos</th><th class="acoes">Ações</th></tr></thead>
            <tbody>
            <?php foreach ($fornecedores as $f): ?>
                <tr>
                    <td class="fw-semibold"><?= e($f['razao_social']) ?></td>
                    <td class="text-nowrap"><?= e($f['cnpj']) ?></td>
                    <td class="small"><?= e($f['telefone']) ?><br><?= e($f['email']) ?></td>
                    <td><?= e($f['cidade']) ?>/<?= e($f['uf']) ?></td>
                    <td class="text-center"><span class="badge text-bg-secondary"><?= $f['qtd_produtos'] ?></span></td>
                    <td class="acoes">
                        <a href="form.php?id=<?= $f['id'] ?>" class="btn btn-sm btn-outline-primary" title="Editar"><i class="bi bi-pencil"></i></a>
                        <button class="btn btn-sm btn-outline-danger" title="Excluir" data-bs-toggle="modal" data-bs-target="#modalExcluir"
                                data-acao="excluir.php?id=<?= $f['id'] ?>" data-nome="<?= e($f['razao_social']) ?>"><i class="bi bi-trash"></i></button>
                    </td>
                </tr>
            <?php endforeach; ?>
            <?php if (!$fornecedores): ?>
                <tr><td colspan="6" class="text-center text-body-secondary py-4">Nenhum fornecedor encontrado.</td></tr>
            <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<?php require __DIR__ . '/../includes/footer.php'; ?>
