<?php
/**
 * Relatório consolidado de vendas em PDF.
 */
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/pdf.php';
require_once __DIR__ . '/dados.php';
exigirLogin();

$periodo = periodoRelatorio();
$d = dadosRelatorio($periodo);
$fat = (float) $d['resumo']['faturamento'];

$pdf = new RelatorioPDF('P', 'mm', 'A4');
$pdf->tituloRelatorio = 'Relatório consolidado de vendas';
$pdf->subtitulo = 'Período: ' . dataBr($periodo['inicio']) . ' a ' . dataBr($periodo['fim']) . ' (pedidos cancelados não são considerados)';
$pdf->AliasNbPages();
$pdf->SetAutoPageBreak(false);
$pdf->AddPage();

/** Título de seção */
$secao = function (string $texto) use ($pdf) {
    $pdf->Ln(4);
    $pdf->SetFont('Helvetica', 'B', 11);
    $pdf->SetTextColor(11, 79, 108);
    $pdf->Cell(0, 7, RelatorioPDF::txt($texto), 0, 1);
    $pdf->SetTextColor(0);
};

// Resumo
$secao('Resumo do período');
$colunas = [['Faturamento', 47.5, 'C'], ['Pedidos', 47.5, 'C'], ['Ticket médio', 47.5, 'C'], ['Volume vendido', 47.5, 'C']];
$pdf->cabecalhoTabela($colunas);
$pdf->linhaTabela($colunas, [moeda($fat), $d['resumo']['pedidos'], moeda($d['resumo']['ticket_medio']), peso($d['resumo']['kg'])], false);

// Por categoria
$secao('Vendas por categoria');
$colunas = [['Categoria', 80, 'L'], ['Volume', 35, 'R'], ['Valor', 45, 'R'], ['Part. %', 30, 'R']];
$pdf->cabecalhoTabela($colunas);
foreach ($d['porCategoria'] as $i => $c) {
    $pdf->linhaTabela($colunas, [$c['categoria'], peso($c['kg']), moeda($c['valor']),
        number_format($fat ? $c['valor'] / $fat * 100 : 0, 1, ',', '.') . '%'], $i % 2 === 1);
}

// Por mês
$secao('Faturamento por mês');
$colunas = [['Mês', 80, 'L'], ['Pedidos', 50, 'C'], ['Valor', 60, 'R']];
$pdf->cabecalhoTabela($colunas);
foreach ($d['porMes'] as $i => $m) {
    $pdf->linhaTabela($colunas, [nomeMes($m['mes']), $m['pedidos'], moeda($m['valor'])], $i % 2 === 1);
}

// Top clientes
$secao('Top 5 clientes');
$colunas = [['Cliente', 105, 'L'], ['Tipo', 20, 'C'], ['Pedidos', 25, 'C'], ['Valor', 40, 'R']];
$pdf->cabecalhoTabela($colunas);
foreach ($d['topClientes'] as $i => $c) {
    $pdf->linhaTabela($colunas, [$c['nome'], $c['tipo'], $c['pedidos'], moeda($c['valor'])], $i % 2 === 1);
}

// Top produtos
$secao('Top 5 produtos');
$colunas = [['Produto', 110, 'L'], ['Volume', 40, 'R'], ['Valor', 40, 'R']];
$pdf->cabecalhoTabela($colunas);
foreach ($d['topProdutos'] as $i => $p) {
    $pdf->linhaTabela($colunas, [$p['nome'], peso($p['kg']), moeda($p['valor'])], $i % 2 === 1);
}

$pdf->Output('I', 'relatorio_vendas_' . date('Ymd') . '.pdf');
