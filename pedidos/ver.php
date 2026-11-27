<?php
/**
 * Pedidos - detalhes de um pedido (READ).
 */
require_once __DIR__ . '/../includes/auth.php';
exigirLogin();

$db = conectar();
$id = (int) ($_GET['id'] ?? 0);

$stmt = $db->prepare('SELECT p.*, c.nome AS cliente, c.documento, c.telefone, c.endereco, c.cidade, u.nome AS usuario
                        FROM pedidos p
                        JOIN clientes c ON c.id = p.cliente_id
                        JOIN usuarios u ON u.id = p.usuario_id
                       WHERE p.id = ?');
$stmt->execute([$id]);
$pedido = $stmt->fetch() ?: redirecionar('/pedidos/index.php');

$stmt = $db->prepare('SELECT i.*, pr.nome AS produto, (i.quantidade_kg * i.preco_unitario) AS subtotal
                        FROM itens_pedido i
                        JOIN produtos pr ON pr.id = i.produto_id
                       WHERE i.pedido_id = ?
                       ORDER BY i.id');
$stmt->execute([$id]);
$itens = $stmt->fetchAll();
$total = array_sum(array_column($itens, 'subtotal'));

$titulo = "Pedido #{$id}";
$menuAtivo = 'pedidos';
require __DIR__ . '/../includes/header.php';
?>
<nav aria-label="breadcrumb"><ol class="breadcrumb">
    <li class="breadcrumb-item"><a href="index.php">Pedidos</a></li>
    <li class="breadcrumb-item active"><?= e($titulo) ?></li>
</ol></nav>

<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
    <h1 class="h3 mb-0"><?= e($titulo) ?> <span class="badge fs-6 text-bg-<?= corStatus($pedido['status']) ?>"><?= e($pedido['status']) ?></span></h1>
    <a href="form.php?id=<?= $id ?>" class="btn btn-outline-primary"><i class="bi bi-pencil me-1"></i>Editar</a>
</div>

<div class="row g-3 mb-3">
    <div class="col-md-6">
        <div class="card border-0 shadow-sm h-100"><div class="card-body">
            <h2 class="h6 text-body-secondary">Cliente</h2>
            <p class="mb-1 fw-semibold"><?= e($pedido['cliente']) ?></p>
            <p class="mb-0 small"><?= e($pedido['documento']) ?> · <?= e($pedido['telefone']) ?><br><?= e($pedido['endereco']) ?> - <?= e($pedido['cidade']) ?></p>
        </div></div>
    </div>
    <div class="col-md-6">
        <div class="card border-0 shadow-sm h-100"><div class="card-body">
            <h2 class="h6 text-body-secondary">Pedido</h2>
            <dl class="row mb-0 small">
                <dt class="col-5">Data</dt><dd class="col-7"><?= dataBr($pedido['data_pedido']) ?></dd>
                <dt class="col-5">Pagamento</dt><dd class="col-7"><?= e($pedido['forma_pagamento']) ?></dd>
                <dt class="col-5">Registrado por</dt><dd class="col-7"><?= e($pedido['usuario']) ?></dd>
                <dt class="col-5">Observação</dt><dd class="col-7"><?= e($pedido['observacao'] ?: '-') ?></dd>
            </dl>
        </div></div>
    </div>
</div>

<div class="card border-0 shadow-sm">
    <div class="table-responsive">
        <table class="table mb-0">
            <thead class="table-light"><tr><th>Produto</th><th class="text-end">Quantidade</th><th class="text-end">Preço/kg</th><th class="text-end">Subtotal</th></tr></thead>
            <tbody>
            <?php foreach ($itens as $i): ?>
                <tr>
                    <td><?= e($i['produto']) ?></td>
                    <td class="text-end"><?= peso($i['quantidade_kg']) ?></td>
                    <td class="text-end"><?= moeda($i['preco_unitario']) ?></td>
                    <td class="text-end"><?= moeda($i['subtotal']) ?></td>
                </tr>
            <?php endforeach; ?>
            </tbody>
            <tfoot><tr><th colspan="3" class="text-end">Total</th><th class="text-end fs-5"><?= moeda($total) ?></th></tr></tfoot>
        </table>
    </div>
</div>

<?php require __DIR__ . '/../includes/footer.php'; ?>
