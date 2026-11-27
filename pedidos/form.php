<?php
/**
 * Pedidos - inclusão (CREATE) e alteração (UPDATE) do pedido e seus itens.
 * Cabeçalho (pedidos) e itens (itens_pedido) são gravados numa única
 * transação, junto com a atualização do estoque dos produtos.
 */
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/estoque.php';
exigirLogin();

const STATUS = ['Aberto', 'Pago', 'Entregue', 'Cancelado'];
const FORMAS = ['Dinheiro', 'PIX', 'Cartão', 'Boleto'];

$db = conectar();
$id = (int) ($_GET['id'] ?? 0);
$pedido = ['cliente_id' => '', 'data_pedido' => date('Y-m-d'), 'status' => 'Aberto', 'forma_pagamento' => 'PIX', 'observacao' => ''];
$itens = [];
$erros = [];

if ($id) {
    $stmt = $db->prepare('SELECT * FROM pedidos WHERE id = ?');
    $stmt->execute([$id]);
    $pedido = $stmt->fetch() ?: redirecionar('/pedidos/index.php');

    $stmt = $db->prepare('SELECT produto_id, quantidade_kg, preco_unitario FROM itens_pedido WHERE pedido_id = ? ORDER BY id');
    $stmt->execute([$id]);
    $itens = $stmt->fetchAll();
}
$statusAnterior = $pedido['status'];

$clientes = $db->query('SELECT id, nome FROM clientes ORDER BY nome')->fetchAll();
// Na edição, mostra também produtos inativos que já estão no pedido
$idsNoPedido = array_map('intval', array_column($itens, 'produto_id')) ?: [0];
$produtos = $db->query('SELECT id, nome, preco_kg, estoque_kg FROM produtos
                         WHERE ativo = 1 OR id IN (' . implode(',', $idsNoPedido) . ')
                         ORDER BY nome')->fetchAll();
$idsProdutos = array_column($produtos, 'id');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    validarCsrf();
    $pedido['cliente_id']      = (int) post('cliente_id');
    $pedido['data_pedido']     = post('data_pedido');
    $pedido['status']          = post('status');
    $pedido['forma_pagamento'] = post('forma_pagamento');
    $pedido['observacao']      = post('observacao');

    // Itens chegam como arrays paralelos: produto_id[], quantidade[], preco[]
    $itens = [];
    foreach ($_POST['produto_id'] ?? [] as $i => $produtoId) {
        if ($produtoId === '') continue;
        $itens[] = [
            'produto_id'     => (int) $produtoId,
            'quantidade_kg'  => paraDecimal($_POST['quantidade'][$i] ?? ''),
            'preco_unitario' => paraDecimal($_POST['preco'][$i] ?? ''),
        ];
    }

    if (!in_array($pedido['cliente_id'], array_column($clientes, 'id'))) $erros['cliente_id'] = 'Selecione o cliente.';
    $data = DateTime::createFromFormat('Y-m-d', $pedido['data_pedido']);
    if (!$data || $data->format('Y-m-d') !== $pedido['data_pedido']) $erros['data_pedido'] = 'Data inválida.';
    if (!in_array($pedido['status'], STATUS, true)) $erros['status'] = 'Status inválido.';
    if (!in_array($pedido['forma_pagamento'], FORMAS, true)) $erros['forma_pagamento'] = 'Forma de pagamento inválida.';
    if (!$itens) $erros['itens'] = 'Adicione pelo menos um item ao pedido.';
    foreach ($itens as $item) {
        if (!in_array($item['produto_id'], $idsProdutos)
            || !$item['quantidade_kg'] || $item['quantidade_kg'] <= 0
            || !$item['preco_unitario'] || $item['preco_unitario'] <= 0) {
            $erros['itens'] = 'Confira os itens: produto, quantidade e preço devem ser válidos e maiores que zero.';
            break;
        }
    }

    if (!$erros) {
        try {
            $db->beginTransaction();

            if ($id) {
                // Desfaz o efeito antigo no estoque antes de regravar os itens
                if ($statusAnterior !== 'Cancelado') {
                    devolverEstoque($db, $id);
                }
                $db->prepare('UPDATE pedidos SET cliente_id=?, data_pedido=?, status=?, forma_pagamento=?, observacao=? WHERE id=?')
                   ->execute([$pedido['cliente_id'], $pedido['data_pedido'], $pedido['status'], $pedido['forma_pagamento'], $pedido['observacao'] ?: null, $id]);
                $db->prepare('DELETE FROM itens_pedido WHERE pedido_id = ?')->execute([$id]);
            } else {
                $db->prepare('INSERT INTO pedidos (cliente_id, usuario_id, data_pedido, status, forma_pagamento, observacao) VALUES (?,?,?,?,?,?)')
                   ->execute([$pedido['cliente_id'], usuarioAtual()['id'], $pedido['data_pedido'], $pedido['status'], $pedido['forma_pagamento'], $pedido['observacao'] ?: null]);
                $id = (int) $db->lastInsertId();
            }

            $insereItem = $db->prepare('INSERT INTO itens_pedido (pedido_id, produto_id, quantidade_kg, preco_unitario) VALUES (?,?,?,?)');
            foreach ($itens as $item) {
                $insereItem->execute([$id, $item['produto_id'], $item['quantidade_kg'], $item['preco_unitario']]);
            }

            if ($pedido['status'] !== 'Cancelado') {
                baixarEstoque($db, $itens);
            }

            $db->commit();
            flash('success', "Pedido #{$id} salvo com sucesso.");
            redirecionar('/pedidos/ver.php?id=' . $id);
        } catch (RuntimeException $e) {
            $db->rollBack();
            $id = (int) ($_GET['id'] ?? 0);   // volta ao id original se era inclusão
            $erros['itens'] = $e->getMessage();
        }
    }
}

$inv = fn(string $k) => isset($erros[$k]) ? 'is-invalid' : '';
$msg = fn(string $k) => '<div class="invalid-feedback">' . e($erros[$k] ?? '') . '</div>';

if (!$itens) {
    $itens[] = ['produto_id' => '', 'quantidade_kg' => '', 'preco_unitario' => ''];
}

/** Gera as <option> de produto com preço e estoque em data-attributes (usados pelo JS). */
function opcoesProduto(array $produtos, $selecionado): string
{
    $html = '<option value="">Selecione</option>';
    foreach ($produtos as $p) {
        $sel = (string) $p['id'] === (string) $selecionado ? ' selected' : '';
        $html .= sprintf('<option value="%d" data-preco="%s"%s>%s (%s em estoque)</option>',
            $p['id'], $p['preco_kg'], $sel, e($p['nome']), e(peso($p['estoque_kg'])));
    }
    return $html;
}

$titulo = $id ? "Editar pedido #{$id}" : 'Novo pedido';
$menuAtivo = 'pedidos';
require __DIR__ . '/../includes/header.php';
?>
<nav aria-label="breadcrumb"><ol class="breadcrumb">
    <li class="breadcrumb-item"><a href="index.php">Pedidos</a></li>
    <li class="breadcrumb-item active"><?= e($titulo) ?></li>
</ol></nav>

<form method="post" novalidate>
    <?= csrfCampo() ?>
    <div class="card border-0 shadow-sm mb-3">
        <div class="card-body">
            <h1 class="h4 mb-3"><?= e($titulo) ?></h1>
            <div class="row g-3">
                <div class="col-md-6">
                    <label for="cliente_id" class="form-label">Cliente *</label>
                    <select id="cliente_id" name="cliente_id" class="form-select <?= $inv('cliente_id') ?>">
                        <option value="">Selecione</option>
                        <?= opcoes($clientes, $pedido['cliente_id']) ?>
                    </select>
                    <?= $msg('cliente_id') ?>
                </div>
                <div class="col-md-3">
                    <label for="data_pedido" class="form-label">Data *</label>
                    <input type="date" id="data_pedido" name="data_pedido" class="form-control <?= $inv('data_pedido') ?>" value="<?= e($pedido['data_pedido']) ?>">
                    <?= $msg('data_pedido') ?>
                </div>
                <div class="col-md-3">
                    <label for="status" class="form-label">Status *</label>
                    <select id="status" name="status" class="form-select <?= $inv('status') ?>"><?= opcoes(STATUS, $pedido['status']) ?></select>
                    <?= $msg('status') ?>
                </div>
                <div class="col-md-3">
                    <label for="forma_pagamento" class="form-label">Pagamento *</label>
                    <select id="forma_pagamento" name="forma_pagamento" class="form-select <?= $inv('forma_pagamento') ?>"><?= opcoes(FORMAS, $pedido['forma_pagamento']) ?></select>
                    <?= $msg('forma_pagamento') ?>
                </div>
                <div class="col-md-9">
                    <label for="observacao" class="form-label">Observação</label>
                    <input type="text" id="observacao" name="observacao" maxlength="255" class="form-control" value="<?= e($pedido['observacao']) ?>">
                </div>
            </div>
        </div>
    </div>

    <div class="card border-0 shadow-sm mb-3">
        <div class="card-header bg-white d-flex justify-content-between align-items-center">
            <span class="fw-semibold">Itens do pedido</span>
            <button type="button" class="btn btn-sm btn-outline-primary" id="btnAdicionar"><i class="bi bi-plus-lg me-1"></i>Adicionar item</button>
        </div>
        <?php if (isset($erros['itens'])): ?>
            <div class="alert alert-danger m-3 mb-0"><?= e($erros['itens']) ?></div>
        <?php endif; ?>
        <div class="table-responsive">
            <table class="table mb-0" id="tabelaItens">
                <thead class="table-light"><tr><th style="min-width:260px">Produto</th><th style="width:150px">Qtd. (kg)</th><th style="width:170px">Preço/kg (R$)</th><th class="text-end" style="width:140px">Subtotal</th><th class="acoes"></th></tr></thead>
                <tbody>
                <?php foreach ($itens as $item): ?>
                    <tr class="linha-item">
                        <td><select name="produto_id[]" class="form-select form-select-sm produto"><?= opcoesProduto($produtos, $item['produto_id']) ?></select></td>
                        <td><input type="number" step="0.001" min="0.001" name="quantidade[]" class="form-control form-control-sm quantidade" value="<?= e((string) $item['quantidade_kg']) ?>"></td>
                        <td><input type="number" step="0.01" min="0.01" name="preco[]" class="form-control form-control-sm preco" value="<?= e((string) $item['preco_unitario']) ?>"></td>
                        <td class="text-end subtotal">R$ 0,00</td>
                        <td class="acoes"><button type="button" class="btn btn-sm btn-outline-danger remover" title="Remover item"><i class="bi bi-x-lg"></i></button></td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
                <tfoot><tr><th colspan="3" class="text-end">Total do pedido</th><th class="text-end fs-5" id="totalPedido">R$ 0,00</th><th></th></tr></tfoot>
            </table>
        </div>
    </div>

    <button class="btn btn-mar"><i class="bi bi-check-lg me-1"></i>Salvar pedido</button>
    <a href="index.php" class="btn btn-outline-secondary">Cancelar</a>
</form>

<script>
// Itens dinâmicos: adicionar/remover linhas, preencher preço e recalcular totais
(function () {
    const corpo = document.querySelector('#tabelaItens tbody');
    const moeda = v => v.toLocaleString('pt-BR', { style: 'currency', currency: 'BRL' });

    function recalcular() {
        let total = 0;
        corpo.querySelectorAll('.linha-item').forEach(linha => {
            const qtd = parseFloat(linha.querySelector('.quantidade').value) || 0;
            const preco = parseFloat(linha.querySelector('.preco').value) || 0;
            linha.querySelector('.subtotal').textContent = moeda(qtd * preco);
            total += qtd * preco;
        });
        document.getElementById('totalPedido').textContent = moeda(total);
    }

    document.getElementById('btnAdicionar').addEventListener('click', () => {
        const nova = corpo.querySelector('.linha-item').cloneNode(true);
        nova.querySelectorAll('input').forEach(i => i.value = '');
        nova.querySelector('select').value = '';
        corpo.appendChild(nova);
        recalcular();
    });

    corpo.addEventListener('click', e => {
        const botao = e.target.closest('.remover');
        if (!botao) return;
        if (corpo.querySelectorAll('.linha-item').length > 1) {
            botao.closest('tr').remove();
        } else {
            botao.closest('tr').querySelectorAll('input, select').forEach(c => c.value = '');
        }
        recalcular();
    });

    corpo.addEventListener('change', e => {
        if (e.target.classList.contains('produto')) {
            const opcao = e.target.selectedOptions[0];
            const preco = e.target.closest('tr').querySelector('.preco');
            if (opcao && opcao.dataset.preco) preco.value = opcao.dataset.preco;
        }
        recalcular();
    });
    corpo.addEventListener('input', recalcular);
    recalcular();
})();
</script>

<?php require __DIR__ . '/../includes/footer.php'; ?>
