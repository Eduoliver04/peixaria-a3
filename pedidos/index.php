<?php
/**
 * Pedidos - listagem (READ) com BUSCA AVANÇADA:
 * cliente (FK), status (ENUM), forma de pagamento (ENUM),
 * período (DATA) e valor mínimo do pedido (NÚMERO).
 */
require_once __DIR__ . '/../includes/auth.php';
exigirLogin();

$db = conectar();

$f = [
    'cliente_id'      => (int) get('cliente_id'),
    'status'          => get('status'),
    'forma_pagamento' => get('forma_pagamento'),
    'data_inicio'     => get('data_inicio'),
    'data_fim'        => get('data_fim'),
    'valor_min'       => paraDecimal(get('valor_min')),
];

$where = [];
$params = [];
if ($f['cliente_id']) {
    $where[] = 'p.cliente_id = :cliente_id';
    $params[':cliente_id'] = $f['cliente_id'];
}
if (in_array($f['status'], ['Aberto', 'Pago', 'Entregue', 'Cancelado'], true)) {
    $where[] = 'p.status = :status';
    $params[':status'] = $f['status'];
}
if (in_array($f['forma_pagamento'], ['Dinheiro', 'PIX', 'Cartão', 'Boleto'], true)) {
    $where[] = 'p.forma_pagamento = :forma';
    $params[':forma'] = $f['forma_pagamento'];
}
if (preg_match('/^\d{4}-\d{2}-\d{2}$/', $f['data_inicio'])) {
    $where[] = 'p.data_pedido >= :data_inicio';
    $params[':data_inicio'] = $f['data_inicio'];
}
if (preg_match('/^\d{4}-\d{2}-\d{2}$/', $f['data_fim'])) {
    $where[] = 'p.data_pedido <= :data_fim';
    $params[':data_fim'] = $f['data_fim'];
}
// Filtro sobre valor agregado vai no HAVING
$having = '';
if ($f['valor_min'] !== null) {
    $having = 'HAVING total >= :valor_min';
    $params[':valor_min'] = $f['valor_min'];
}

$sql = 'SELECT p.id, p.data_pedido, p.status, p.forma_pagamento, c.nome AS cliente, u.nome AS usuario,
               COUNT(i.id) AS qtd_itens,
               COALESCE(SUM(i.quantidade_kg * i.preco_unitario), 0) AS total
          FROM pedidos p
          JOIN clientes c ON c.id = p.cliente_id
          JOIN usuarios u ON u.id = p.usuario_id
          LEFT JOIN itens_pedido i ON i.pedido_id = p.id'
     . ($where ? ' WHERE ' . implode(' AND ', $where) : '')
     . ' GROUP BY p.id ' . $having
     . ' ORDER BY p.data_pedido DESC, p.id DESC';

$stmt = $db->prepare($sql);
$stmt->execute($params);
$pedidos = $stmt->fetchAll();

$totalGeral = array_sum(array_map(fn($p) => $p['status'] === 'Cancelado' ? 0 : $p['total'], $pedidos));
$clientes = $db->query('SELECT id, nome FROM clientes ORDER BY nome')->fetchAll();

$titulo = 'Pedidos';
$menuAtivo = 'pedidos';
require __DIR__ . '/../includes/header.php';
?>
<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
    <h1 class="h3 mb-0"><i class="bi bi-receipt me-2"></i>Pedidos</h1>
    <a href="form.php" class="btn btn-mar"><i class="bi bi-plus-lg me-1"></i>Novo pedido</a>
</div>

<form class="card border-0 shadow-sm mb-3" method="get">
    <div class="card-header bg-white fw-semibold"><i class="bi bi-funnel me-1"></i>Busca avançada</div>
    <div class="card-body">
        <div class="row g-3">
            <div class="col-md-4">
                <label for="cliente_id" class="form-label small">Cliente</label>
                <select id="cliente_id" name="cliente_id" class="form-select">
                    <option value="">Todos</option>
                    <?= opcoes($clientes, $f['cliente_id']) ?>
                </select>
            </div>
            <div class="col-md-4 col-lg-2">
                <label for="status" class="form-label small">Status</label>
                <select id="status" name="status" class="form-select">
                    <option value="">Todos</option>
                    <?= opcoes(['Aberto', 'Pago', 'Entregue', 'Cancelado'], $f['status']) ?>
                </select>
            </div>
            <div class="col-md-4 col-lg-2">
                <label for="forma_pagamento" class="form-label small">Pagamento</label>
                <select id="forma_pagamento" name="forma_pagamento" class="form-select">
                    <option value="">Todos</option>
                    <?= opcoes(['Dinheiro', 'PIX', 'Cartão', 'Boleto'], $f['forma_pagamento']) ?>
                </select>
            </div>
            <div class="col-md-8 col-lg-4">
                <label class="form-label small">Período</label>
                <div class="input-group">
                    <input type="date" name="data_inicio" class="form-control" value="<?= e($f['data_inicio']) ?>" aria-label="Data inicial">
                    <span class="input-group-text">até</span>
                    <input type="date" name="data_fim" class="form-control" value="<?= e($f['data_fim']) ?>" aria-label="Data final">
                </div>
            </div>
            <div class="col-md-4 col-lg-3">
                <label for="valor_min" class="form-label small">Valor mínimo (R$)</label>
                <input type="number" step="0.01" min="0" id="valor_min" name="valor_min" class="form-control" value="<?= e((string) $f['valor_min']) ?>">
            </div>
        </div>
        <div class="mt-3 d-flex gap-2">
            <button class="btn btn-mar"><i class="bi bi-search me-1"></i>Buscar</button>
            <a href="index.php" class="btn btn-outline-secondary">Limpar filtros</a>
        </div>
    </div>
</form>

<div class="card border-0 shadow-sm">
    <div class="card-header bg-white d-flex justify-content-between small text-body-secondary">
        <span><?= count($pedidos) ?> pedido(s)</span>
        <span>Total (sem cancelados): <strong class="text-body"><?= moeda($totalGeral) ?></strong></span>
    </div>
    <div class="table-responsive">
        <table class="table table-hover mb-0">
            <thead class="table-light"><tr><th>#</th><th>Data</th><th>Cliente</th><th>Pagamento</th><th>Status</th><th class="text-center">Itens</th><th class="text-end">Total</th><th class="acoes">Ações</th></tr></thead>
            <tbody>
            <?php foreach ($pedidos as $p): ?>
                <tr>
                    <td><?= $p['id'] ?></td>
                    <td><?= dataBr($p['data_pedido']) ?></td>
                    <td class="fw-semibold"><?= e($p['cliente']) ?></td>
                    <td><?= e($p['forma_pagamento']) ?></td>
                    <td><span class="badge text-bg-<?= corStatus($p['status']) ?>"><?= e($p['status']) ?></span></td>
                    <td class="text-center"><?= $p['qtd_itens'] ?></td>
                    <td class="text-end text-nowrap"><?= moeda($p['total']) ?></td>
                    <td class="acoes">
                        <a href="ver.php?id=<?= $p['id'] ?>" class="btn btn-sm btn-outline-secondary" title="Ver"><i class="bi bi-eye"></i></a>
                        <a href="form.php?id=<?= $p['id'] ?>" class="btn btn-sm btn-outline-primary" title="Editar"><i class="bi bi-pencil"></i></a>
                        <button class="btn btn-sm btn-outline-danger" title="Excluir" data-bs-toggle="modal" data-bs-target="#modalExcluir"
                                data-acao="excluir.php?id=<?= $p['id'] ?>" data-nome="o pedido #<?= $p['id'] ?>"><i class="bi bi-trash"></i></button>
                    </td>
                </tr>
            <?php endforeach; ?>
            <?php if (!$pedidos): ?>
                <tr><td colspan="8" class="text-center text-body-secondary py-4">Nenhum pedido encontrado com esses filtros.</td></tr>
            <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<?php require __DIR__ . '/../includes/footer.php'; ?>
