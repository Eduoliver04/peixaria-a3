<?php
/**
 * Produtos - LISTAGEM EM PDF, respeitando os filtros da busca avançada.
 */
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/pdf.php';
require_once __DIR__ . '/filtros.php';
exigirLogin();

$f = filtrosProdutos();
$produtos = buscarProdutos($f);

$pdf = new RelatorioPDF('L', 'mm', 'A4');   // paisagem
$pdf->tituloRelatorio = 'Listagem de produtos';
$pdf->subtitulo = 'Filtros aplicados: ' . descreverFiltros($f);
$pdf->AliasNbPages();
$pdf->SetAutoPageBreak(false);
$pdf->AddPage();

$colunas = [
    ['Produto', 62, 'L'], ['Categoria', 45, 'L'], ['Fornecedor', 70, 'L'],
    ['Origem', 22, 'C'], ['Preço/kg', 26, 'R'], ['Estoque', 28, 'R'], ['Situação', 24, 'C'],
];
$pdf->cabecalhoTabela($colunas);

$valorEstoque = 0;
foreach ($produtos as $i => $p) {
    $pdf->linhaTabela($colunas, [
        mb_strimwidth($p['nome'], 0, 34, '...'),
        $p['categoria'],
        mb_strimwidth($p['fornecedor'], 0, 40, '...'),
        $p['origem'],
        moeda($p['preco_kg']),
        peso($p['estoque_kg']),
        $p['ativo'] ? 'Ativo' : 'Inativo',
    ], $i % 2 === 1);
    $valorEstoque += $p['preco_kg'] * $p['estoque_kg'];
}

$pdf->Ln(3);
$pdf->SetFont('Helvetica', 'B', 10);
$pdf->Cell(0, 6, RelatorioPDF::txt('Total de produtos: ' . count($produtos) . '    Valor total em estoque: ' . moeda($valorEstoque)), 0, 1, 'R');

$pdf->Output('I', 'produtos_' . date('Ymd_His') . '.pdf');
