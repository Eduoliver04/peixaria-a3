<?php
/**
 * Categorias - formulário de inclusão (CREATE) e alteração (UPDATE).
 * Sem ?id= é inclusão; com ?id= é alteração.
 */
require_once __DIR__ . '/../includes/auth.php';
exigirLogin();

$db = conectar();
$id = (int) ($_GET['id'] ?? 0);
$categoria = ['nome' => '', 'descricao' => ''];
$erros = [];

if ($id) {
    $stmt = $db->prepare('SELECT * FROM categorias WHERE id = ?');
    $stmt->execute([$id]);
    $categoria = $stmt->fetch() ?: redirecionar('/categorias/index.php');
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    validarCsrf();
    $categoria['nome'] = post('nome');
    $categoria['descricao'] = post('descricao');

    // Validações
    if ($categoria['nome'] === '') {
        $erros['nome'] = 'Informe o nome.';
    } elseif (mb_strlen($categoria['nome']) > 60) {
        $erros['nome'] = 'Máximo de 60 caracteres.';
    } else {
        $stmt = $db->prepare('SELECT COUNT(*) FROM categorias WHERE nome = ? AND id <> ?');
        $stmt->execute([$categoria['nome'], $id]);
        if ($stmt->fetchColumn() > 0) {
            $erros['nome'] = 'Já existe uma categoria com esse nome.';
        }
    }

    if (!$erros) {
        if ($id) {
            $stmt = $db->prepare('UPDATE categorias SET nome = ?, descricao = ? WHERE id = ?');
            $stmt->execute([$categoria['nome'], $categoria['descricao'] ?: null, $id]);
            flash('success', 'Categoria atualizada.');
        } else {
            $stmt = $db->prepare('INSERT INTO categorias (nome, descricao) VALUES (?, ?)');
            $stmt->execute([$categoria['nome'], $categoria['descricao'] ?: null]);
            flash('success', 'Categoria cadastrada.');
        }
        redirecionar('/categorias/index.php');
    }
}

$titulo = $id ? 'Editar categoria' : 'Nova categoria';
$menuAtivo = 'categorias';
require __DIR__ . '/../includes/header.php';
?>
<nav aria-label="breadcrumb"><ol class="breadcrumb">
    <li class="breadcrumb-item"><a href="index.php">Categorias</a></li>
    <li class="breadcrumb-item active"><?= e($titulo) ?></li>
</ol></nav>

<div class="card border-0 shadow-sm" style="max-width: 640px">
    <div class="card-body">
        <h1 class="h4 mb-3"><?= e($titulo) ?></h1>
        <form method="post" novalidate>
            <?= csrfCampo() ?>
            <div class="mb-3">
                <label for="nome" class="form-label">Nome *</label>
                <input type="text" id="nome" name="nome" maxlength="60" required
                       class="form-control <?= isset($erros['nome']) ? 'is-invalid' : '' ?>" value="<?= e($categoria['nome']) ?>">
                <div class="invalid-feedback"><?= e($erros['nome'] ?? '') ?></div>
            </div>
            <div class="mb-3">
                <label for="descricao" class="form-label">Descrição</label>
                <textarea id="descricao" name="descricao" maxlength="255" rows="3" class="form-control"><?= e($categoria['descricao']) ?></textarea>
            </div>
            <button class="btn btn-mar"><i class="bi bi-check-lg me-1"></i>Salvar</button>
            <a href="index.php" class="btn btn-outline-secondary">Cancelar</a>
        </form>
    </div>
</div>

<?php require __DIR__ . '/../includes/footer.php'; ?>
