<?php
/**
 * Funções utilitárias usadas em todo o sistema.
 */

require_once __DIR__ . '/../config/config.php';

/** Escapa texto para exibição segura em HTML (proteção contra XSS). */
function e(?string $texto): string
{
    return htmlspecialchars($texto ?? '', ENT_QUOTES, 'UTF-8');
}

/** Monta uma URL a partir da raiz do projeto. */
function url(string $caminho): string
{
    return BASE_URL . $caminho;
}

/** Redireciona e encerra o script. */
function redirecionar(string $caminho): never
{
    header('Location: ' . url($caminho));
    exit;
}

/** Guarda uma mensagem para exibir na próxima página (flash message). */
function flash(string $tipo, string $mensagem): void
{
    $_SESSION['flash'][] = ['tipo' => $tipo, 'mensagem' => $mensagem];
}

/** Devolve e apaga as mensagens flash. */
function obterFlash(): array
{
    $mensagens = $_SESSION['flash'] ?? [];
    unset($_SESSION['flash']);
    return $mensagens;
}

/* ----------------------------- CSRF ----------------------------- */

/** Gera (uma vez por sessão) o token anti-CSRF. */
function csrfToken(): string
{
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

/** Campo oculto para colocar dentro dos formulários. */
function csrfCampo(): string
{
    return '<input type="hidden" name="csrf_token" value="' . csrfToken() . '">';
}

/** Valida o token enviado pelo formulário; aborta se for inválido. */
function validarCsrf(): void
{
    $enviado = $_POST['csrf_token'] ?? '';
    if (!hash_equals(csrfToken(), $enviado)) {
        http_response_code(403);
        exit('Requisição inválida (token CSRF). Volte e tente novamente.');
    }
}

/** Garante que a requisição é POST com CSRF válido. */
function exigirPost(): void
{
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        http_response_code(405);
        exit('Método não permitido.');
    }
    validarCsrf();
}

/* -------------------------- Formatação -------------------------- */

function moeda(float|string|null $valor): string
{
    return 'R$ ' . number_format((float) $valor, 2, ',', '.');
}

function peso(float|string|null $valor): string
{
    return number_format((float) $valor, 3, ',', '.') . ' kg';
}

function dataBr(?string $data): string
{
    return $data ? date('d/m/Y', strtotime($data)) : '';
}

/** Converte "1.234,56" ou "1234.56" em float. */
function paraDecimal(?string $valor): ?float
{
    $valor = trim((string) $valor);
    if ($valor === '') {
        return null;
    }
    if (str_contains($valor, ',')) {
        $valor = str_replace(['.', ','], ['', '.'], $valor);
    }
    return is_numeric($valor) ? (float) $valor : null;
}

/** Lê um parâmetro GET já limpo de espaços. */
function get(string $chave): string
{
    return trim((string) ($_GET[$chave] ?? ''));
}

/** Lê um parâmetro POST já limpo de espaços. */
function post(string $chave): string
{
    return trim((string) ($_POST[$chave] ?? ''));
}

/** Monta as <option> de um <select>, marcando a selecionada. */
function opcoes(array $itens, string|int|null $selecionado, string $chave = 'id', string $rotulo = 'nome'): string
{
    $html = '';
    foreach ($itens as $item) {
        $valor = is_array($item) ? $item[$chave] : $item;
        $texto = is_array($item) ? $item[$rotulo] : $item;
        $sel = ((string) $valor === (string) $selecionado) ? ' selected' : '';
        $html .= '<option value="' . e((string) $valor) . '"' . $sel . '>' . e((string) $texto) . '</option>';
    }
    return $html;
}

/** Cor do badge de status do pedido. */
function corStatus(string $status): string
{
    return match ($status) {
        'Aberto'    => 'warning',
        'Pago'      => 'info',
        'Entregue'  => 'success',
        'Cancelado' => 'secondary',
        default     => 'light',
    };
}

/**
 * Executa uma exclusão tratando erro de chave estrangeira
 * (registro usado em outra tabela não pode ser apagado).
 */
function excluirRegistro(string $tabela, int $id, string $mensagemVinculo): void
{
    try {
        $stmt = conectar()->prepare("DELETE FROM {$tabela} WHERE id = ?");
        $stmt->execute([$id]);
        flash('success', 'Registro excluído com sucesso.');
    } catch (PDOException $e) {
        if ($e->getCode() === '23000') {
            flash('danger', $mensagemVinculo);
        } else {
            throw $e;
        }
    }
}
