<?php
/**
 * Produtos - montagem da BUSCA AVANÇADA.
 * Usado pela listagem (index.php) e pelo PDF (pdf.php), para que o PDF
 * saia exatamente com os mesmos filtros aplicados na tela.
 *
 * Filtros disponíveis (tipos diferentes de informação):
 *   - texto ......... nome do produto (LIKE)
 *   - categoria ..... chave estrangeira (select)
 *   - fornecedor .... chave estrangeira (select)
 *   - origem ........ ENUM Mar / Rio / Cultivo
 *   - preço mín/máx . faixa numérica (DECIMAL)
 *   - situação ...... ativo / inativo / estoque baixo
 */

function filtrosProdutos(): array
{
    return [
        'nome'          => get('nome'),
        'categoria_id'  => (int) get('categoria_id'),
        'fornecedor_id' => (int) get('fornecedor_id'),
        'origem'        => get('origem'),
        'preco_min'     => paraDecimal(get('preco_min')),
        'preco_max'     => paraDecimal(get('preco_max')),
        'situacao'      => get('situacao'),
    ];
}

/** Executa a consulta com os filtros e devolve as linhas. */
function buscarProdutos(array $f): array
{
    $where = [];
    $params = [];

    if ($f['nome'] !== '') {
        $where[] = 'p.nome LIKE :nome';
        $params[':nome'] = '%' . $f['nome'] . '%';
    }
    if ($f['categoria_id'] > 0) {
        $where[] = 'p.categoria_id = :categoria_id';
        $params[':categoria_id'] = $f['categoria_id'];
    }
    if ($f['fornecedor_id'] > 0) {
        $where[] = 'p.fornecedor_id = :fornecedor_id';
        $params[':fornecedor_id'] = $f['fornecedor_id'];
    }
    if (in_array($f['origem'], ['Mar', 'Rio', 'Cultivo'], true)) {
        $where[] = 'p.origem = :origem';
        $params[':origem'] = $f['origem'];
    }
    if ($f['preco_min'] !== null) {
        $where[] = 'p.preco_kg >= :preco_min';
        $params[':preco_min'] = $f['preco_min'];
    }
    if ($f['preco_max'] !== null) {
        $where[] = 'p.preco_kg <= :preco_max';
        $params[':preco_max'] = $f['preco_max'];
    }
    switch ($f['situacao']) {
        case 'ativo':   $where[] = 'p.ativo = 1'; break;
        case 'inativo': $where[] = 'p.ativo = 0'; break;
        case 'baixo':   $where[] = 'p.ativo = 1 AND p.estoque_kg < 10'; break;
    }

    $sql = 'SELECT p.*, c.nome AS categoria, f.razao_social AS fornecedor
              FROM produtos p
              JOIN categorias c   ON c.id = p.categoria_id
              JOIN fornecedores f ON f.id = p.fornecedor_id'
         . ($where ? ' WHERE ' . implode(' AND ', $where) : '')
         . ' ORDER BY c.nome, p.nome';

    $stmt = conectar()->prepare($sql);
    $stmt->execute($params);
    return $stmt->fetchAll();
}

/** Texto legível dos filtros aplicados (usado no cabeçalho do PDF). */
function descreverFiltros(array $f): string
{
    $db = conectar();
    $partes = [];
    if ($f['nome'] !== '') $partes[] = 'Nome contém "' . $f['nome'] . '"';
    if ($f['categoria_id']) {
        $s = $db->prepare('SELECT nome FROM categorias WHERE id = ?'); $s->execute([$f['categoria_id']]);
        $partes[] = 'Categoria: ' . $s->fetchColumn();
    }
    if ($f['fornecedor_id']) {
        $s = $db->prepare('SELECT razao_social FROM fornecedores WHERE id = ?'); $s->execute([$f['fornecedor_id']]);
        $partes[] = 'Fornecedor: ' . $s->fetchColumn();
    }
    if ($f['origem'] !== '') $partes[] = 'Origem: ' . $f['origem'];
    if ($f['preco_min'] !== null) $partes[] = 'Preço >= ' . moeda($f['preco_min']);
    if ($f['preco_max'] !== null) $partes[] = 'Preço <= ' . moeda($f['preco_max']);
    $situacoes = ['ativo' => 'Ativos', 'inativo' => 'Inativos', 'baixo' => 'Estoque baixo'];
    if (isset($situacoes[$f['situacao']])) $partes[] = 'Situação: ' . $situacoes[$f['situacao']];

    return $partes ? implode(' | ', $partes) : 'Nenhum (todos os produtos)';
}
