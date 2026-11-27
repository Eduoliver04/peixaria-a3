<?php
/**
 * Produtos - inclusão (CREATE) e alteração (UPDATE).
 */
require_once __DIR__ . '/../includes/auth.php';
exigirLogin();

$db = conectar();
$id = (int) ($_GET['id'] ?? 0);
$p = ['nome' => '', 'categoria_id' => '', 'fornecedor_id' => '', 'origem' => 'Mar', 'preco_kg' => '', 'estoque_kg' => '0', 'ativo' => 1];
$erros = [];

if ($id) {
    $stmt = $db->prepare('SELECT * FROM produtos WHERE id = ?');
    $stmt->execute([$id]);
    $p = $stmt->fetch() ?: redirecionar('/produtos/index.php');
}

$categorias   = $db->query('SELECT id, nome FROM categorias ORDER BY nome')->fetchAll();
$fornecedores = $db->query('SELECT id, razao_social AS nome FROM fornecedores ORDER BY razao_social')->fetchAll();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    validarCsrf();
    $p['nome']          = post('nome');
    $p['categoria_id']  = (int) post('categoria_id');
    $p['fornecedor_id'] = (int) post('fornecedor_id');
    $p['origem']        = post('origem');
    $p['preco_kg']      = post('preco_kg');
    $p['estoque_kg']    = post('estoque_kg');
    $p['ativo']         = isset($_POST['ativo']) ? 1 : 0;

    $preco   = paraDecimal($p['preco_kg']);
    $estoque = paraDecimal($p['estoque_kg']);

    if ($p['nome'] === '') $erros['nome'] = 'Informe o nome.';
    if (!in_array($p['categoria_id'], array_column($categorias, 'id'))) $erros['categoria_id'] = 'Selecione a categoria.';
    if (!in_array($p['fornecedor_id'], array_column($fornecedores, 'id'))) $erros['fornecedor_id'] = 'Selecione o fornecedor.';
    if (!in_array($p['origem'], ['Mar', 'Rio', 'Cultivo'], true)) $erros['origem'] = 'Origem inválida.';
    if ($preco === null || $preco <= 0) $erros['preco_kg'] = 'Informe um preço maior que zero.';
    if ($estoque === null || $estoque < 0) $erros['estoque_kg'] = 'Estoque não pode ser negativo.';

    if (!$erros) {
        $dados = [$p['nome'], $p['categoria_id'], $p['fornecedor_id'], $p['origem'], $preco, $estoque, $p['ativo']];
        if ($id) {
            $db->prepare('UPDATE produtos SET nome=?, categoria_id=?, fornecedor_id=?, origem=?, preco_kg=?, estoque_kg=?, ativo=? WHERE id=?')
               ->execute([...$dados, $id]);
            flash('success', 'Produto atualizado.');
        } else {
            $db->prepare('INSERT INTO produtos (nome, categoria_id, fornecedor_id, origem, preco_kg, estoque_kg, ativo, data_cadastro) VALUES (?,?,?,?,?,?,?, CURDATE())')
               ->execute($dados);
            flash('success', 'Produto cadastrado.');
        }
        redirecionar('/produtos/index.php');
    }
}

$inv = fn(string $k) => isset($erros[$k]) ? 'is-invalid' : '';
$msg = fn(string $k) => '<div class="invalid-feedback">' . e($erros[$k] ?? '') . '</div>';

$titulo = $id ? 'Editar produto' : 'Novo produto';
$menuAtivo = 'produtos';
require __DIR__ . '/../includes/header.php';
?>
<nav aria-label="breadcrumb"><ol class="breadcrumb">
    <li class="breadcrumb-item"><a href="index.php">Produtos</a></li>
    <li class="breadcrumb-item active"><?= e($titulo) ?></li>
</ol></nav>

<div class="card border-0 shadow-sm" style="max-width: 820px">
    <div class="card-body">
        <h1 class="h4 mb-3"><?= e($titulo) ?></h1>
        <form method="post" novalidate>
            <?= csrfCampo() ?>
            <div class="row g-3">
                <div class="col-12">
                    <label for="nome" class="form-label">Nome *</label>
                    <input type="text" id="nome" name="nome" maxlength="100" class="form-control <?= $inv('nome') ?>" value="<?= e($p['nome']) ?>">
                    <?= $msg('nome') ?>
                </div>
                <div class="col-md-6">
                    <label for="categoria_id" class="form-label">Categoria *</label>
                    <select id="categoria_id" name="categoria_id" class="form-select <?= $inv('categoria_id') ?>">
                        <option value="">Selecione</option>
                        <?= opcoes($categorias, $p['categoria_id']) ?>
                    </select>
                    <?= $msg('categoria_id') ?>
                </div>
                <div class="col-md-6">
                    <label for="fornecedor_id" class="form-label">Fornecedor *</label>
                    <select id="fornecedor_id" name="fornecedor_id" class="form-select <?= $inv('fornecedor_id') ?>">
                        <option value="">Selecione</option>
                        <?= opcoes($fornecedores, $p['fornecedor_id']) ?>
                    </select>
                    <?= $msg('fornecedor_id') ?>
                </div>
                <div class="col-md-4">
                    <label for="origem" class="form-label">Origem *</label>
                    <select id="origem" name="origem" class="form-select <?= $inv('origem') ?>">
                        <?= opcoes(['Mar', 'Rio', 'Cultivo'], $p['origem']) ?>
                    </select>
                    <?= $msg('origem') ?>
                </div>
                <div class="col-md-4">
                    <label for="preco_kg" class="form-label">Preço por kg *</label>
                    <div class="input-group has-validation">
                        <span class="input-group-text">R$</span>
                        <input type="number" step="0.01" min="0.01" id="preco_kg" name="preco_kg" class="form-control <?= $inv('preco_kg') ?>" value="<?= e((string) $p['preco_kg']) ?>">
                        <?= $msg('preco_kg') ?>
                    </div>
                </div>
                <div class="col-md-4">
                    <label for="estoque_kg" class="form-label">Estoque *</label>
                    <div class="input-group has-validation">
                        <input type="number" step="0.001" min="0" id="estoque_kg" name="estoque_kg" class="form-control <?= $inv('estoque_kg') ?>" value="<?= e((string) $p['estoque_kg']) ?>">
                        <span class="input-group-text">kg</span>
                        <?= $msg('estoque_kg') ?>
                    </div>
                </div>
                <div class="col-12">
                    <div class="form-check form-switch">
                        <input class="form-check-input" type="checkbox" role="switch" id="ativo" name="ativo" <?= $p['ativo'] ? 'checked' : '' ?>>
                        <label class="form-check-label" for="ativo">Produto ativo (disponível para venda)</label>
                    </div>
                </div>
            </div>
            <div class="mt-4">
                <button class="btn btn-mar"><i class="bi bi-check-lg me-1"></i>Salvar</button>
                <a href="index.php" class="btn btn-outline-secondary">Cancelar</a>
            </div>
        </form>
    </div>
</div>

<?php require __DIR__ . '/../includes/footer.php'; ?>
