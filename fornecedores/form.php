<?php
/**
 * Fornecedores - inclusão (CREATE) e alteração (UPDATE).
 */
require_once __DIR__ . '/../includes/auth.php';
exigirLogin();

const UFS = ['AC','AL','AP','AM','BA','CE','DF','ES','GO','MA','MT','MS','MG','PA','PB','PR','PE','PI','RJ','RN','RS','RO','RR','SC','SP','SE','TO'];

$db = conectar();
$id = (int) ($_GET['id'] ?? 0);
$f = ['razao_social' => '', 'cnpj' => '', 'telefone' => '', 'email' => '', 'cidade' => '', 'uf' => ''];
$erros = [];

if ($id) {
    $stmt = $db->prepare('SELECT * FROM fornecedores WHERE id = ?');
    $stmt->execute([$id]);
    $f = $stmt->fetch() ?: redirecionar('/fornecedores/index.php');
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    validarCsrf();
    foreach (array_keys($f) as $campo) {
        if ($campo !== 'id') {
            $f[$campo] = post($campo);
        }
    }

    if ($f['razao_social'] === '') $erros['razao_social'] = 'Informe a razão social.';
    if (!preg_match('/^\d{2}\.\d{3}\.\d{3}\/\d{4}-\d{2}$/', $f['cnpj'])) $erros['cnpj'] = 'Use o formato 00.000.000/0000-00.';
    if ($f['email'] !== '' && !filter_var($f['email'], FILTER_VALIDATE_EMAIL)) $erros['email'] = 'E-mail inválido.';
    if ($f['cidade'] === '') $erros['cidade'] = 'Informe a cidade.';
    if (!in_array($f['uf'], UFS, true)) $erros['uf'] = 'Selecione a UF.';

    if (!isset($erros['cnpj'])) {
        $stmt = $db->prepare('SELECT COUNT(*) FROM fornecedores WHERE cnpj = ? AND id <> ?');
        $stmt->execute([$f['cnpj'], $id]);
        if ($stmt->fetchColumn() > 0) $erros['cnpj'] = 'CNPJ já cadastrado.';
    }

    if (!$erros) {
        $dados = [$f['razao_social'], $f['cnpj'], $f['telefone'] ?: null, $f['email'] ?: null, $f['cidade'], $f['uf']];
        if ($id) {
            $db->prepare('UPDATE fornecedores SET razao_social=?, cnpj=?, telefone=?, email=?, cidade=?, uf=? WHERE id=?')
               ->execute([...$dados, $id]);
            flash('success', 'Fornecedor atualizado.');
        } else {
            $db->prepare('INSERT INTO fornecedores (razao_social, cnpj, telefone, email, cidade, uf) VALUES (?,?,?,?,?,?)')
               ->execute($dados);
            flash('success', 'Fornecedor cadastrado.');
        }
        redirecionar('/fornecedores/index.php');
    }
}

/** Atalho para classe de erro e mensagem do campo. */
$inv = fn(string $c) => isset($erros[$c]) ? 'is-invalid' : '';
$msg = fn(string $c) => '<div class="invalid-feedback">' . e($erros[$c] ?? '') . '</div>';

$titulo = $id ? 'Editar fornecedor' : 'Novo fornecedor';
$menuAtivo = 'fornecedores';
require __DIR__ . '/../includes/header.php';
?>
<nav aria-label="breadcrumb"><ol class="breadcrumb">
    <li class="breadcrumb-item"><a href="index.php">Fornecedores</a></li>
    <li class="breadcrumb-item active"><?= e($titulo) ?></li>
</ol></nav>

<div class="card border-0 shadow-sm" style="max-width: 820px">
    <div class="card-body">
        <h1 class="h4 mb-3"><?= e($titulo) ?></h1>
        <form method="post" novalidate>
            <?= csrfCampo() ?>
            <div class="row g-3">
                <div class="col-md-8">
                    <label for="razao_social" class="form-label">Razão social *</label>
                    <input type="text" id="razao_social" name="razao_social" maxlength="120" class="form-control <?= $inv('razao_social') ?>" value="<?= e($f['razao_social']) ?>">
                    <?= $msg('razao_social') ?>
                </div>
                <div class="col-md-4">
                    <label for="cnpj" class="form-label">CNPJ *</label>
                    <input type="text" id="cnpj" name="cnpj" maxlength="18" placeholder="00.000.000/0000-00" class="form-control <?= $inv('cnpj') ?>" value="<?= e($f['cnpj']) ?>">
                    <?= $msg('cnpj') ?>
                </div>
                <div class="col-md-4">
                    <label for="telefone" class="form-label">Telefone</label>
                    <input type="text" id="telefone" name="telefone" maxlength="20" class="form-control" value="<?= e($f['telefone']) ?>">
                </div>
                <div class="col-md-8">
                    <label for="email" class="form-label">E-mail</label>
                    <input type="email" id="email" name="email" maxlength="120" class="form-control <?= $inv('email') ?>" value="<?= e($f['email']) ?>">
                    <?= $msg('email') ?>
                </div>
                <div class="col-md-9">
                    <label for="cidade" class="form-label">Cidade *</label>
                    <input type="text" id="cidade" name="cidade" maxlength="80" class="form-control <?= $inv('cidade') ?>" value="<?= e($f['cidade']) ?>">
                    <?= $msg('cidade') ?>
                </div>
                <div class="col-md-3">
                    <label for="uf" class="form-label">UF *</label>
                    <select id="uf" name="uf" class="form-select <?= $inv('uf') ?>">
                        <option value="">--</option>
                        <?= opcoes(UFS, $f['uf']) ?>
                    </select>
                    <?= $msg('uf') ?>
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
