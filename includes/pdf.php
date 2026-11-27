<?php
/**
 * Classe base para os PDFs do sistema, usando a biblioteca FPDF (lib/fpdf).
 * Adiciona cabeçalho, rodapé e tabela simples, e trata acentos (UTF-8).
 */

require_once __DIR__ . '/../lib/fpdf/fpdf.php';

class RelatorioPDF extends FPDF
{
    public string $tituloRelatorio = '';
    public string $subtitulo = '';

    /** FPDF trabalha em Windows-1252; convertemos o texto UTF-8. */
    public static function txt(?string $texto): string
    {
        return mb_convert_encoding($texto ?? '', 'Windows-1252', 'UTF-8');
    }

    public function Header(): void
    {
        $this->SetFillColor(11, 79, 108);
        $this->Rect(0, 0, $this->GetPageWidth(), 22, 'F');
        $this->SetTextColor(255);
        $this->SetFont('Helvetica', 'B', 15);
        $this->SetXY(10, 5);
        $this->Cell(0, 7, self::txt(APP_NOME), 0, 1);
        $this->SetFont('Helvetica', '', 10);
        $this->Cell(0, 6, self::txt($this->tituloRelatorio), 0, 1);
        $this->SetTextColor(0);
        $this->Ln(6);
        if ($this->subtitulo && $this->PageNo() === 1) {
            $this->SetFont('Helvetica', 'I', 8);
            $this->MultiCell(0, 4, self::txt($this->subtitulo));
            $this->Ln(2);
        }
    }

    public function Footer(): void
    {
        $this->SetY(-12);
        $this->SetFont('Helvetica', '', 8);
        $this->SetTextColor(120);
        $this->Cell(0, 5, self::txt('Emitido em ' . date('d/m/Y H:i') . ' por ' . (usuarioAtual()['nome'] ?? '')), 0, 0, 'L');
        $this->Cell(0, 5, self::txt('Página ' . $this->PageNo() . '/{nb}'), 0, 0, 'R');
    }

    /** Linha de cabeçalho da tabela. */
    public function cabecalhoTabela(array $colunas): void
    {
        $this->SetFont('Helvetica', 'B', 9);
        $this->SetFillColor(225, 236, 241);
        foreach ($colunas as [$texto, $largura, $alinhamento]) {
            $this->Cell($largura, 7, self::txt($texto), 1, 0, $alinhamento, true);
        }
        $this->Ln();
        $this->SetFont('Helvetica', '', 9);
    }

    /** Linha de dados; repete o cabeçalho quando muda de página. */
    public function linhaTabela(array $colunas, array $valores, bool $zebra): void
    {
        if ($this->GetY() > $this->GetPageHeight() - 20) {
            $this->AddPage();
            $this->cabecalhoTabela($colunas);
        }
        $this->SetFillColor(246, 248, 250);
        foreach ($colunas as $i => [, $largura, $alinhamento]) {
            $this->Cell($largura, 6, self::txt((string) $valores[$i]), 1, 0, $alinhamento, $zebra);
        }
        $this->Ln();
    }
}
