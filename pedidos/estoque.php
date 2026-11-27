<?php
/**
 * Regras de estoque dos pedidos.
 * Pedidos não cancelados "consomem" estoque dos produtos.
 * Todas as funções devem ser chamadas dentro de uma transação.
 */

/** Devolve ao estoque os itens atuais de um pedido. */
function devolverEstoque(PDO $db, int $pedidoId): void
{
    $db->prepare('UPDATE produtos p
                    JOIN itens_pedido i ON i.produto_id = p.id
                     SET p.estoque_kg = p.estoque_kg + i.quantidade_kg
                   WHERE i.pedido_id = ?')
       ->execute([$pedidoId]);
}

/**
 * Baixa do estoque os itens informados.
 * Lança exceção se algum produto não tiver estoque suficiente.
 */
function baixarEstoque(PDO $db, array $itens): void
{
    $consulta = $db->prepare('SELECT nome, estoque_kg FROM produtos WHERE id = ? FOR UPDATE');
    $atualiza = $db->prepare('UPDATE produtos SET estoque_kg = estoque_kg - ? WHERE id = ?');

    foreach ($itens as $item) {
        $consulta->execute([$item['produto_id']]);
        $produto = $consulta->fetch();
        if ($produto['estoque_kg'] < $item['quantidade_kg']) {
            throw new RuntimeException(sprintf(
                'Estoque insuficiente de "%s": disponível %s.', $produto['nome'], peso($produto['estoque_kg'])
            ));
        }
        $atualiza->execute([$item['quantidade_kg'], $item['produto_id']]);
    }
}
