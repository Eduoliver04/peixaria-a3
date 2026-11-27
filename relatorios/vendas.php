<?php
/**
 * Relatório consolidado de vendas (tela).
 */
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/dados.php';
exigirLogin();

$periodo = periodoRelatorio();
$d = dadosRelatorio($periodo);
$fat = (float) $d['resumo']['faturamento'];
$maxMes = max(array_column($d['porMes'], 'valor') ?: [1]);

$titulo = 'Relatório de vendas';
$menuAtivo = 'relatorios';
require __DIR__ . '/../includes/header.php';
?>
<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
    <h1 class="h3 mb-0"><i class="bi bi-bar-chart me-2"></i>Relatório consolidado de vendas</h1>
    <a href="vendas_pdf.php?<?= e(http_build_query(['data_inicio' => $periodo['inicio'], 'data_fim' => $periodo['fim']])) ?>" target="_blank" class="btn btn-outline-danger">
        <i class="bi bi-file-earmark-pdf me-1"></i>Gerar PDF</a>
</div>

<form class="card card-body border-0 shadow-sm mb-3" method="get">
    <div class="row g-2 align-items-end">
        <div class="col-sm-5 col-md-4">
            <label for="data_inicio" class="form-label small">De</label>
            <input type="date" id="data_inicio" name="data_inicio" class="form-control" value="<?= e($periodo['inicio']) ?>">
        </div>
        <div class="col-sm-5 col-md-4">
            <label for="data_fim" class="form-label small">Até</label>
            <input type="date" id="data_fim" name="data_fim" class="form-control" value="<?= e($periodo['fim']) ?>">
        </div>
        <div class="col-sm-2 col-md-2 d-grid"><button class="btn btn-mar">Aplicar</button></div>
    </div>
</form>

<div class="row g-3 mb-3">
    <?php foreach ([
        ['Faturamento', moeda($fat)],
        ['Pedidos', $d['resumo']['pedidos']],
        ['Ticket médio', moeda($d['resumo']['ticket_medio'])],
        ['Volume vendido', peso($d['resumo']['kg'])],
    ] as [$rotulo, $valor]): ?>
    <div class="col-6 col-lg-3">
        <div class="card border-0 shadow-sm h-100"><div class="card-body">
            <div class="small text-body-secondary"><?= e($rotulo) ?></div>
            <div class="fs-4 fw-semibold"><?= e((string) $valor) ?></div>
        </div></div>
    </div>
    <?php endforeach; ?>
</div>

<div class="row g-3">
    <div class="col-lg-7">
        <div class="card border-0 shadow-sm h-100">
            <div class="card-header bg-white fw-semibold">Vendas por categoria</div>
            <div class="table-responsive">
                <table class="table mb-0">
                    <thead class="table-light"><tr><th>Categoria</th><th class="text-end">Volume</th><th class="text-end">Valor</th><th style="width:30%">Participação</th></tr></thead>
                    <tbody>
                    <?php foreach ($d['porCategoria'] as $c): $pct = $fat ? $c['valor'] / $fat * 100 : 0; ?>
                        <tr>
                            <td><?= e($c['categoria']) ?></td>
                            <td class="text-end text-nowrap"><?= peso($c['kg']) ?></td>
                            <td class="text-end text-nowrap"><?= moeda($c['valor']) ?></td>
                            <td>
                                <div class="d-flex align-items-center gap-2">
                                    <div class="flex-grow-1 bg-body-secondary rounded"><div class="barra-relatorio" style="width: <?= round($pct, 1) ?>%"></div></div>
                                    <span class="small text-nowrap"><?= number_format($pct, 1, ',', '.') ?>%</span>
                                </div>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                    <?php if (!$d['porCategoria']): ?><tr><td colspan="4" class="text-center text-body-secondary py-4">Sem vendas no período.</td></tr><?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
    <div class="col-lg-5">
        <div class="card border-0 shadow-sm h-100">
            <div class="card-header bg-white fw-semibold">Faturamento por mês</div>
            <ul class="list-group list-group-flush">
                <?php foreach ($d['porMes'] as $m): ?>
                    <li class="list-group-item">
                        <div class="d-flex justify-content-between small mb-1">
                            <span><?= nomeMes($m['mes']) ?> · <?= $m['pedidos'] ?> pedido(s)</span>
                            <strong><?= moeda($m['valor']) ?></strong>
                        </div>
                        <div class="barra-relatorio" style="width: <?= round($m['valor'] / $maxMes * 100, 1) ?>%"></div>
                    </li>
                <?php endforeach; ?>
                <?php if (!$d['porMes']): ?><li class="list-group-item text-body-secondary">Sem vendas no período.</li><?php endif; ?>
            </ul>
        </div>
    </div>
    <div class="col-lg-6">
        <div class="card border-0 shadow-sm h-100">
            <div class="card-header bg-white fw-semibold">Top 5 clientes</div>
            <table class="table mb-0">
                <thead class="table-light"><tr><th>Cliente</th><th class="text-center">Pedidos</th><th class="text-end">Valor</th></tr></thead>
                <tbody>
                <?php foreach ($d['topClientes'] as $c): ?>
                    <tr><td><?= e($c['nome']) ?> <span class="badge text-bg-light"><?= e($c['tipo']) ?></span></td><td class="text-center"><?= $c['pedidos'] ?></td><td class="text-end text-nowrap"><?= moeda($c['valor']) ?></td></tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
    <div class="col-lg-6">
        <div class="card border-0 shadow-sm h-100">
            <div class="card-header bg-white fw-semibold">Top 5 produtos</div>
            <table class="table mb-0">
                <thead class="table-light"><tr><th>Produto</th><th class="text-end">Volume</th><th class="text-end">Valor</th></tr></thead>
                <tbody>
                <?php foreach ($d['topProdutos'] as $p): ?>
                    <tr><td><?= e($p['nome']) ?></td><td class="text-end text-nowrap"><?= peso($p['kg']) ?></td><td class="text-end text-nowrap"><?= moeda($p['valor']) ?></td></tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<?php require __DIR__ . '/../includes/footer.php'; ?>
