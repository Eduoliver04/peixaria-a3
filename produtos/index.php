<?php
/**
 * Produtos - listagem (READ) com BUSCA AVANÇADA e exportação em PDF.
 */
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/filtros.php';
exigirLogin();

$db = conectar();
$f = filtrosProdutos();
$produtos = buscarProdutos($f);

$categorias   = $db->query('SELECT id, nome FROM categorias ORDER BY nome')->fetchAll();
$fornecedores = $db->query('SELECT id, razao_social AS nome FROM fornecedores ORDER BY razao_social')->fetchAll();

// Repassa os filtros atuais para o link do PDF
$queryPdf = http_build_query($_GET);

$titulo = 'Produtos';
$menuAtivo = 'produtos';
require __DIR__ . '/../includes/header.php';
?>
<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
    <h1 class="h3 mb-0"><i class="bi bi-basket me-2"></i>Produtos</h1>
    <div class="d-flex gap-2">
        <a href="pdf.php?<?= e($queryPdf) ?>" target="_blank" class="btn btn-outline-danger"><i class="bi bi-file-earmark-pdf me-1"></i>Exportar PDF</a>
        <a href="form.php" class="btn btn-mar"><i class="bi bi-plus-lg me-1"></i>Novo produto</a>
    </div>
</div>

<form class="card border-0 shadow-sm mb-3" method="get">
    <div class="card-header bg-white fw-semibold"><i class="bi bi-funnel me-1"></i>Busca avançada</div>
    <div class="card-body">
        <div class="row g-3">
            <div class="col-md-4">
                <label for="nome" class="form-label small">Nome do produto</label>
                <input type="search" id="nome" name="nome" class="form-control" placeholder="Ex.: salmão" value="<?= e($f['nome']) ?>">
            </div>
            <div class="col-md-4">
                <label for="categoria_id" class="form-label small">Categoria</label>
                <select id="categoria_id" name="categoria_id" class="form-select">
                    <option value="">Todas</option>
                    <?= opcoes($categorias, $f['categoria_id']) ?>
                </select>
            </div>
            <div class="col-md-4">
                <label for="fornecedor_id" class="form-label small">Fornecedor</label>
                <select id="fornecedor_id" name="fornecedor_id" class="form-select">
                    <option value="">Todos</option>
                    <?= opcoes($fornecedores, $f['fornecedor_id']) ?>
                </select>
            </div>
            <div class="col-md-3">
                <label for="origem" class="form-label small">Origem</label>
                <select id="origem" name="origem" class="form-select">
                    <option value="">Todas</option>
                    <?= opcoes(['Mar', 'Rio', 'Cultivo'], $f['origem']) ?>
                </select>
            </div>
            <div class="col-md-5">
                <label class="form-label small">Preço por kg (R$)</label>
                <div class="input-group">
                    <input type="number" step="0.01" min="0" name="preco_min" class="form-control" placeholder="mínimo" value="<?= e((string) $f['preco_min']) ?>" aria-label="Preço mínimo">
                    <span class="input-group-text">até</span>
                    <input type="number" step="0.01" min="0" name="preco_max" class="form-control" placeholder="máximo" value="<?= e((string) $f['preco_max']) ?>" aria-label="Preço máximo">
                </div>
            </div>
            <div class="col-md-4">
                <label for="situacao" class="form-label small">Situação</label>
                <select id="situacao" name="situacao" class="form-select">
                    <option value="">Todas</option>
                    <?= opcoes([['id' => 'ativo', 'nome' => 'Ativos'], ['id' => 'inativo', 'nome' => 'Inativos'], ['id' => 'baixo', 'nome' => 'Estoque baixo (< 10 kg)']], $f['situacao']) ?>
                </select>
            </div>
        </div>
        <div class="mt-3 d-flex gap-2">
            <button class="btn btn-mar"><i class="bi bi-search me-1"></i>Buscar</button>
            <a href="index.php" class="btn btn-outline-secondary">Limpar filtros</a>
        </div>
    </div>
</form>

<div class="card border-0 shadow-sm">
    <div class="card-header bg-white small text-body-secondary"><?= count($produtos) ?> produto(s) encontrado(s)</div>
    <div class="table-responsive">
        <table class="table table-hover mb-0">
            <thead class="table-light"><tr><th>Produto</th><th>Categoria</th><th>Fornecedor</th><th>Origem</th><th class="text-end">Preço/kg</th><th class="text-end">Estoque</th><th>Situação</th><th class="acoes">Ações</th></tr></thead>
            <tbody>
            <?php foreach ($produtos as $p): ?>
                <tr class="<?= $p['ativo'] ? '' : 'text-body-secondary' ?>">
                    <td class="fw-semibold"><?= e($p['nome']) ?></td>
                    <td><?= e($p['categoria']) ?></td>
                    <td class="small"><?= e($p['fornecedor']) ?></td>
                    <td><?= e($p['origem']) ?></td>
                    <td class="text-end text-nowrap"><?= moeda($p['preco_kg']) ?></td>
                    <td class="text-end text-nowrap <?= $p['estoque_kg'] < 10 ? 'text-danger fw-semibold' : '' ?>"><?= peso($p['estoque_kg']) ?></td>
                    <td><span class="badge text-bg-<?= $p['ativo'] ? 'success' : 'secondary' ?>"><?= $p['ativo'] ? 'Ativo' : 'Inativo' ?></span></td>
                    <td class="acoes">
                        <a href="form.php?id=<?= $p['id'] ?>" class="btn btn-sm btn-outline-primary" title="Editar"><i class="bi bi-pencil"></i></a>
                        <button class="btn btn-sm btn-outline-danger" title="Excluir" data-bs-toggle="modal" data-bs-target="#modalExcluir"
                                data-acao="excluir.php?id=<?= $p['id'] ?>" data-nome="<?= e($p['nome']) ?>"><i class="bi bi-trash"></i></button>
                    </td>
                </tr>
            <?php endforeach; ?>
            <?php if (!$produtos): ?>
                <tr><td colspan="8" class="text-center text-body-secondary py-4">Nenhum produto encontrado com esses filtros.</td></tr>
            <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<?php require __DIR__ . '/../includes/footer.php'; ?>
