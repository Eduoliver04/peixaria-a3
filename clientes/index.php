<?php
/**
 * Clientes - listagem (READ) com filtros: texto, tipo (PF/PJ) e cidade.
 */
require_once __DIR__ . '/../includes/auth.php';
exigirLogin();

$db = conectar();
$busca  = get('busca');
$tipo   = get('tipo');
$cidade = get('cidade');

$where = ['(c.nome LIKE :busca1 OR c.documento LIKE :busca2 OR c.email LIKE :busca3)'];
$termo = '%' . $busca . '%';
// Com prepares nativos, cada marcador nomeado só pode aparecer uma vez
$params = [':busca1' => $termo, ':busca2' => $termo, ':busca3' => $termo];
if (in_array($tipo, ['PF', 'PJ'], true)) {
    $where[] = 'c.tipo = :tipo';
    $params[':tipo'] = $tipo;
}
if ($cidade !== '') {
    $where[] = 'c.cidade = :cidade';
    $params[':cidade'] = $cidade;
}

$stmt = $db->prepare('SELECT c.*, COUNT(p.id) AS qtd_pedidos
                        FROM clientes c
                        LEFT JOIN pedidos p ON p.cliente_id = c.id
                       WHERE ' . implode(' AND ', $where) . '
                       GROUP BY c.id
                       ORDER BY c.nome');
$stmt->execute($params);
$clientes = $stmt->fetchAll();

$cidades = $db->query('SELECT DISTINCT cidade FROM clientes ORDER BY cidade')->fetchAll(PDO::FETCH_COLUMN);

$titulo = 'Clientes';
$menuAtivo = 'clientes';
require __DIR__ . '/../includes/header.php';
?>
<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
    <h1 class="h3 mb-0"><i class="bi bi-people me-2"></i>Clientes</h1>
    <a href="form.php" class="btn btn-mar"><i class="bi bi-plus-lg me-1"></i>Novo cliente</a>
</div>

<form class="card card-body border-0 shadow-sm mb-3" method="get">
    <div class="row g-2">
        <div class="col-md-6"><input type="search" name="busca" class="form-control" placeholder="Nome, CPF/CNPJ ou e-mail" value="<?= e($busca) ?>"></div>
        <div class="col-md-2">
            <select name="tipo" class="form-select" aria-label="Tipo">
                <option value="">PF e PJ</option>
                <?= opcoes(['PF', 'PJ'], $tipo) ?>
            </select>
        </div>
        <div class="col-md-2">
            <select name="cidade" class="form-select" aria-label="Cidade">
                <option value="">Todas as cidades</option>
                <?= opcoes($cidades, $cidade) ?>
            </select>
        </div>
        <div class="col-md-2 d-grid"><button class="btn btn-outline-secondary"><i class="bi bi-search"></i> Filtrar</button></div>
    </div>
</form>

<div class="card border-0 shadow-sm">
    <div class="table-responsive">
        <table class="table table-hover mb-0">
            <thead class="table-light"><tr><th>Nome</th><th>Tipo</th><th>Documento</th><th>Contato</th><th>Cidade</th><th class="text-center">Pedidos</th><th class="acoes">Ações</th></tr></thead>
            <tbody>
            <?php foreach ($clientes as $c): ?>
                <tr>
                    <td class="fw-semibold"><?= e($c['nome']) ?></td>
                    <td><span class="badge text-bg-<?= $c['tipo'] === 'PJ' ? 'primary' : 'light' ?>"><?= e($c['tipo']) ?></span></td>
                    <td class="text-nowrap"><?= e($c['documento']) ?></td>
                    <td class="small"><?= e($c['telefone']) ?><br><?= e($c['email']) ?></td>
                    <td><?= e($c['cidade']) ?></td>
                    <td class="text-center"><a href="<?= url('/pedidos/index.php?cliente_id=' . $c['id']) ?>" class="badge text-bg-secondary text-decoration-none"><?= $c['qtd_pedidos'] ?></a></td>
                    <td class="acoes">
                        <a href="form.php?id=<?= $c['id'] ?>" class="btn btn-sm btn-outline-primary" title="Editar"><i class="bi bi-pencil"></i></a>
                        <button class="btn btn-sm btn-outline-danger" title="Excluir" data-bs-toggle="modal" data-bs-target="#modalExcluir"
                                data-acao="excluir.php?id=<?= $c['id'] ?>" data-nome="<?= e($c['nome']) ?>"><i class="bi bi-trash"></i></button>
                    </td>
                </tr>
            <?php endforeach; ?>
            <?php if (!$clientes): ?>
                <tr><td colspan="7" class="text-center text-body-secondary py-4">Nenhum cliente encontrado.</td></tr>
            <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<?php require __DIR__ . '/../includes/footer.php'; ?>
