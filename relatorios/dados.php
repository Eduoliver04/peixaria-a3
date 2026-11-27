<?php
/**
 * Consultas do RELATÓRIO CONSOLIDADO DE VENDAS.
 * Usado pela tela (vendas.php) e pelo PDF (vendas_pdf.php).
 * Considera apenas pedidos não cancelados dentro do período.
 */

function periodoRelatorio(): array
{
    $inicio = get('data_inicio');
    $fim    = get('data_fim');
    $valida = fn($d) => (bool) preg_match('/^\d{4}-\d{2}-\d{2}$/', $d);

    return [
        'inicio' => $valida($inicio) ? $inicio : date('Y-01-01'),
        'fim'    => $valida($fim) ? $fim : date('Y-m-d'),
    ];
}

function dadosRelatorio(array $periodo): array
{
    $db = conectar();
    $params = [':inicio' => $periodo['inicio'], ':fim' => $periodo['fim']];
    $filtro = "pe.status <> 'Cancelado' AND pe.data_pedido BETWEEN :inicio AND :fim";

    $executar = function (string $sql) use ($db, $params) {
        $stmt = $db->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll();
    };

    $resumo = $executar("
        SELECT COUNT(DISTINCT pe.id) AS pedidos,
               COUNT(DISTINCT pe.cliente_id) AS clientes,
               COALESCE(SUM(i.quantidade_kg), 0) AS kg,
               COALESCE(SUM(i.quantidade_kg * i.preco_unitario), 0) AS faturamento
          FROM pedidos pe JOIN itens_pedido i ON i.pedido_id = pe.id
         WHERE {$filtro}")[0];
    $resumo['ticket_medio'] = $resumo['pedidos'] ? $resumo['faturamento'] / $resumo['pedidos'] : 0;

    $porCategoria = $executar("
        SELECT c.nome AS categoria,
               SUM(i.quantidade_kg) AS kg,
               SUM(i.quantidade_kg * i.preco_unitario) AS valor
          FROM itens_pedido i
          JOIN pedidos pe   ON pe.id = i.pedido_id
          JOIN produtos pr  ON pr.id = i.produto_id
          JOIN categorias c ON c.id = pr.categoria_id
         WHERE {$filtro}
         GROUP BY c.id
         ORDER BY valor DESC");

    $porMes = $executar("
        SELECT DATE_FORMAT(pe.data_pedido, '%Y-%m') AS mes,
               COUNT(DISTINCT pe.id) AS pedidos,
               SUM(i.quantidade_kg * i.preco_unitario) AS valor
          FROM pedidos pe JOIN itens_pedido i ON i.pedido_id = pe.id
         WHERE {$filtro}
         GROUP BY mes
         ORDER BY mes");

    $topClientes = $executar("
        SELECT cl.nome, cl.tipo, COUNT(DISTINCT pe.id) AS pedidos,
               SUM(i.quantidade_kg * i.preco_unitario) AS valor
          FROM pedidos pe
          JOIN clientes cl    ON cl.id = pe.cliente_id
          JOIN itens_pedido i ON i.pedido_id = pe.id
         WHERE {$filtro}
         GROUP BY cl.id
         ORDER BY valor DESC
         LIMIT 5");

    $topProdutos = $executar("
        SELECT pr.nome, SUM(i.quantidade_kg) AS kg,
               SUM(i.quantidade_kg * i.preco_unitario) AS valor
          FROM itens_pedido i
          JOIN pedidos pe  ON pe.id = i.pedido_id
          JOIN produtos pr ON pr.id = i.produto_id
         WHERE {$filtro}
         GROUP BY pr.id
         ORDER BY valor DESC
         LIMIT 5");

    return compact('resumo', 'porCategoria', 'porMes', 'topClientes', 'topProdutos');
}

/** "2026-10" -> "Out/2026" */
function nomeMes(string $anoMes): string
{
    $meses = ['Jan', 'Fev', 'Mar', 'Abr', 'Mai', 'Jun', 'Jul', 'Ago', 'Set', 'Out', 'Nov', 'Dez'];
    [$ano, $mes] = explode('-', $anoMes);
    return $meses[(int) $mes - 1] . '/' . $ano;
}
