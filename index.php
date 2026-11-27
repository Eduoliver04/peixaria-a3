<?php
/**
 * Painel inicial com indicadores rápidos.
 */
require_once __DIR__ . '/includes/auth.php';
exigirLogin();

$db = conectar();

// Indicadores do mês atual (pedidos cancelados não entram no faturamento)
$indicadores = $db->query("
    SELECT
        (SELECT COUNT(*) FROM pedidos WHERE status = 'Aberto') AS pedidos_abertos,
        (SELECT COALESCE(SUM(i.quantidade_kg * i.preco_unitario), 0)
           FROM itens_pedido i JOIN pedidos p ON p.id = i.pedido_id
          WHERE p.status <> 'Cancelado'
            AND DATE_FORMAT(p.data_pedido, '%Y-%m') = DATE_FORMAT(CURDATE(), '%Y-%m')) AS faturamento_mes,
        (SELECT COUNT(*) FROM clientes) AS total_clientes,
        (SELECT COUNT(*) FROM produtos WHERE ativo = 1 AND estoque_kg < 10) AS estoque_baixo
")->fetch();

$ultimosPedidos = $db->query("
    SELECT p.id, p.data_pedido, p.status, c.nome AS cliente,
           COALESCE(SUM(i.quantidade_kg * i.preco_unitario), 0) AS total
      FROM pedidos p
      JOIN clientes c ON c.id = p.cliente_id
      LEFT JOIN itens_pedido i ON i.pedido_id = p.id
     GROUP BY p.id
     ORDER BY p.data_pedido DESC, p.id DESC
     LIMIT 5
")->fetchAll();

$estoqueBaixo = $db->query("
    SELECT id, nome, estoque_kg FROM produtos
     WHERE ativo = 1 AND estoque_kg < 10
     ORDER BY estoque_kg
")->fetchAll();

$cards = [
    ['Pedidos em aberto', $indicadores['pedidos_abertos'], 'bi-hourglass-split', 'warning'],
    ['Faturamento do mês', moeda($indicadores['faturamento_mes']), 'bi-cash-coin', 'success'],
    ['Clientes', $indicadores['total_clientes'], 'bi-people', 'primary'],
    ['Produtos com estoque baixo', $indicadores['estoque_baixo'], 'bi-exclamation-triangle', 'danger'],
];

$titulo = 'Início';
$menuAtivo = 'inicio';
require __DIR__ . '/includes/header.php';
?>
<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-4">
    <h1 class="h3 mb-0">Painel</h1>
    <a href="<?= url('/pedidos/form.php') ?>" class="btn btn-mar"><i class="bi bi-plus-lg me-1"></i>Novo pedido</a>
</div>

<div class="row g-3 mb-4">
    <?php foreach ($cards as [$rotulo, $valor, $icone, $cor]): ?>
    <div class="col-sm-6 col-xl-3">
        <div class="card card-indicador border-0 shadow-sm h-100">
            <div class="card-body d-flex align-items-center gap-3">
                <div class="icone bg-<?= $cor ?>-subtle text-<?= $cor ?>"><i class="bi <?= $icone ?>"></i></div>
                <div>
                    <div class="text-body-secondary small"><?= e($rotulo) ?></div>
                    <div class="fs-4 fw-semibold"><?= e((string) $valor) ?></div>
                </div>
            </div>
        </div>
    </div>
    <?php endforeach; ?>
</div>

<div class="row g-3">
    <div class="col-lg-7">
        <div class="card border-0 shadow-sm h-100">
            <div class="card-header bg-white fw-semibold">Últimos pedidos</div>
            <div class="table-responsive">
                <table class="table table-hover mb-0">
                    <thead><tr><th>#</th><th>Data</th><th>Cliente</th><th>Status</th><th class="text-end">Total</th></tr></thead>
                    <tbody>
                    <?php foreach ($ultimosPedidos as $p): ?>
                        <tr>
                            <td><a href="<?= url('/pedidos/ver.php?id=' . $p['id']) ?>"><?= $p['id'] ?></a></td>
                            <td><?= dataBr($p['data_pedido']) ?></td>
                            <td><?= e($p['cliente']) ?></td>
                            <td><span class="badge text-bg-<?= corStatus($p['status']) ?>"><?= e($p['status']) ?></span></td>
                            <td class="text-end"><?= moeda($p['total']) ?></td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
    <div class="col-lg-5">
        <div class="card border-0 shadow-sm h-100">
            <div class="card-header bg-white fw-semibold">Estoque baixo (&lt; 10 kg)</div>
            <ul class="list-group list-group-flush">
                <?php foreach ($estoqueBaixo as $prod): ?>
                    <li class="list-group-item d-flex justify-content-between">
                        <a href="<?= url('/produtos/form.php?id=' . $prod['id']) ?>"><?= e($prod['nome']) ?></a>
                        <span class="badge text-bg-danger"><?= peso($prod['estoque_kg']) ?></span>
                    </li>
                <?php endforeach; ?>
                <?php if (!$estoqueBaixo): ?>
                    <li class="list-group-item text-body-secondary">Nenhum produto com estoque baixo.</li>
                <?php endif; ?>
            </ul>
        </div>
    </div>
</div>

<?php require __DIR__ . '/includes/footer.php'; ?>
