<?php
/**
 * Clientes - inclusão (CREATE) e alteração (UPDATE).
 */
require_once __DIR__ . '/../includes/auth.php';
exigirLogin();

$db = conectar();
$id = (int) ($_GET['id'] ?? 0);
$c = ['nome' => '', 'tipo' => 'PF', 'documento' => '', 'telefone' => '', 'email' => '', 'endereco' => '', 'cidade' => ''];
$erros = [];

if ($id) {
    $stmt = $db->prepare('SELECT * FROM clientes WHERE id = ?');
    $stmt->execute([$id]);
    $c = $stmt->fetch() ?: redirecionar('/clientes/index.php');
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    validarCsrf();
    foreach (['nome', 'tipo', 'documento', 'telefone', 'email', 'endereco', 'cidade'] as $campo) {
        $c[$campo] = post($campo);
    }

    if ($c['nome'] === '') $erros['nome'] = 'Informe o nome.';
    if (!in_array($c['tipo'], ['PF', 'PJ'], true)) $erros['tipo'] = 'Tipo inválido.';

    // CPF (000.000.000-00) para PF, CNPJ (00.000.000/0000-00) para PJ
    $formato = $c['tipo'] === 'PJ' ? '/^\d{2}\.\d{3}\.\d{3}\/\d{4}-\d{2}$/' : '/^\d{3}\.\d{3}\.\d{3}-\d{2}$/';
    if (!preg_match($formato, $c['documento'])) {
        $erros['documento'] = $c['tipo'] === 'PJ' ? 'CNPJ no formato 00.000.000/0000-00.' : 'CPF no formato 000.000.000-00.';
    } else {
        $stmt = $db->prepare('SELECT COUNT(*) FROM clientes WHERE documento = ? AND id <> ?');
        $stmt->execute([$c['documento'], $id]);
        if ($stmt->fetchColumn() > 0) $erros['documento'] = 'Documento já cadastrado.';
    }
    if ($c['email'] !== '' && !filter_var($c['email'], FILTER_VALIDATE_EMAIL)) $erros['email'] = 'E-mail inválido.';
    if ($c['cidade'] === '') $erros['cidade'] = 'Informe a cidade.';

    if (!$erros) {
        $dados = [$c['nome'], $c['tipo'], $c['documento'], $c['telefone'] ?: null, $c['email'] ?: null, $c['endereco'] ?: null, $c['cidade']];
        if ($id) {
            $db->prepare('UPDATE clientes SET nome=?, tipo=?, documento=?, telefone=?, email=?, endereco=?, cidade=? WHERE id=?')
               ->execute([...$dados, $id]);
            flash('success', 'Cliente atualizado.');
        } else {
            $db->prepare('INSERT INTO clientes (nome, tipo, documento, telefone, email, endereco, cidade) VALUES (?,?,?,?,?,?,?)')
               ->execute($dados);
            flash('success', 'Cliente cadastrado.');
        }
        redirecionar('/clientes/index.php');
    }
}

$inv = fn(string $k) => isset($erros[$k]) ? 'is-invalid' : '';
$msg = fn(string $k) => '<div class="invalid-feedback">' . e($erros[$k] ?? '') . '</div>';

$titulo = $id ? 'Editar cliente' : 'Novo cliente';
$menuAtivo = 'clientes';
require __DIR__ . '/../includes/header.php';
?>
<nav aria-label="breadcrumb"><ol class="breadcrumb">
    <li class="breadcrumb-item"><a href="index.php">Clientes</a></li>
    <li class="breadcrumb-item active"><?= e($titulo) ?></li>
</ol></nav>

<div class="card border-0 shadow-sm" style="max-width: 820px">
    <div class="card-body">
        <h1 class="h4 mb-3"><?= e($titulo) ?></h1>
        <form method="post" novalidate>
            <?= csrfCampo() ?>
            <div class="row g-3">
                <div class="col-md-9">
                    <label for="nome" class="form-label">Nome / Razão social *</label>
                    <input type="text" id="nome" name="nome" maxlength="120" class="form-control <?= $inv('nome') ?>" value="<?= e($c['nome']) ?>">
                    <?= $msg('nome') ?>
                </div>
                <div class="col-md-3">
                    <label class="form-label d-block">Tipo *</label>
                    <div class="btn-group w-100" role="group">
                        <input type="radio" class="btn-check" name="tipo" id="tipoPF" value="PF" <?= $c['tipo'] === 'PF' ? 'checked' : '' ?>>
                        <label class="btn btn-outline-secondary" for="tipoPF">PF</label>
                        <input type="radio" class="btn-check" name="tipo" id="tipoPJ" value="PJ" <?= $c['tipo'] === 'PJ' ? 'checked' : '' ?>>
                        <label class="btn btn-outline-secondary" for="tipoPJ">PJ</label>
                    </div>
                </div>
                <div class="col-md-4">
                    <label for="documento" class="form-label">CPF / CNPJ *</label>
                    <input type="text" id="documento" name="documento" maxlength="18" class="form-control <?= $inv('documento') ?>" value="<?= e($c['documento']) ?>">
                    <?= $msg('documento') ?>
                </div>
                <div class="col-md-3">
                    <label for="telefone" class="form-label">Telefone</label>
                    <input type="text" id="telefone" name="telefone" maxlength="20" class="form-control" value="<?= e($c['telefone']) ?>">
                </div>
                <div class="col-md-5">
                    <label for="email" class="form-label">E-mail</label>
                    <input type="email" id="email" name="email" maxlength="120" class="form-control <?= $inv('email') ?>" value="<?= e($c['email']) ?>">
                    <?= $msg('email') ?>
                </div>
                <div class="col-md-8">
                    <label for="endereco" class="form-label">Endereço</label>
                    <input type="text" id="endereco" name="endereco" maxlength="150" class="form-control" value="<?= e($c['endereco']) ?>">
                </div>
                <div class="col-md-4">
                    <label for="cidade" class="form-label">Cidade *</label>
                    <input type="text" id="cidade" name="cidade" maxlength="80" class="form-control <?= $inv('cidade') ?>" value="<?= e($c['cidade']) ?>">
                    <?= $msg('cidade') ?>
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
