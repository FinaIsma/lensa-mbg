<?php

namespace App\Services;

use App\Models\Purchase;
use Illuminate\Support\Carbon;

/**
 * Generator PDF A4 murni PHP (PDF 1.4) untuk Nota Pembelian (Purchase Order) tanpa dependensi eksternal.
 */
class PurchaseOrderPdfService
{
    private const PAGE_WIDTH = 595.28;

    private const PAGE_HEIGHT = 841.89;

    private const MARGIN_LEFT = 42.0;

    private const MARGIN_RIGHT = 42.0;

    private const CONTENT_WIDTH = 511.28;

    /** @var array<int, string> */
    private array $pages = [];

    private string $stream = '';

    private float $y = 795.0;

    /**
     * Bangun konten biner PDF untuk sebuah Purchase Order.
     */
    public function generate(Purchase $purchase): string
    {
        $this->pages = [];
        $this->startNewPage();

        $this->renderHeader($purchase);
        $this->renderMetadata($purchase);
        $this->renderItemsTable($purchase);
        $this->renderTotalBox($purchase);
        $this->renderSignatures($purchase);
        $this->renderFooters();

        return $this->compilePdf();
    }

    private function startNewPage(): void
    {
        if ($this->stream !== '') {
            $this->pages[] = $this->stream;
        }
        $this->stream = '';
        $this->y = self::PAGE_HEIGHT - 44.0;
    }

    private function renderHeader(Purchase $purchase): void
    {
        $sppgName = $purchase->sppg->nama_sppg ?? 'SPPG MBG';
        $sppgSub = $purchase->sppg->alamat_sppg ?? 'Sistem Manajemen Pengadaan Pangan MBG';
        if (! empty($purchase->sppg->no_telepon)) {
            $sppgSub .= ' | Telp: '.$purchase->sppg->no_telepon;
        }

        // Kiri: Nama & alamat SPPG
        $this->drawText(self::MARGIN_LEFT, $this->y, $sppgName, 'F2', 15, [0.027, 0.118, 0.286]);

        // Kanan: Judul Dokumen & Nomor PO
        $this->drawTextRight(self::MARGIN_LEFT + self::CONTENT_WIDTH, $this->y, 'NOTA PEMBELIAN', 'F2', 13, [0.016, 0.165, 0.439]);
        $this->drawTextRight(self::MARGIN_LEFT + self::CONTENT_WIDTH, $this->y - 16, $purchase->purchase_no, 'F2', 10.5, [0.20, 0.255, 0.333]);

        $subLines = $this->wrapText($sppgSub, 320.0, 9.0);
        $subY = $this->y - 16;
        foreach ($subLines as $line) {
            $this->drawText(self::MARGIN_LEFT, $subY, $line, 'F1', 9, [0.392, 0.455, 0.545]);
            $subY -= 12;
        }

        $lineY = min($subY, $this->y - 28) - 6;
        $this->drawLine(self::MARGIN_LEFT, $lineY, self::MARGIN_LEFT + self::CONTENT_WIDTH, $lineY, [0.027, 0.118, 0.286], 1.6);

        $this->y = $lineY - 20;
    }

    private function renderMetadata(Purchase $purchase): void
    {
        $leftX = self::MARGIN_LEFT;
        $rightX = self::MARGIN_LEFT + 265.0;
        $labelOffset = 72.0;

        $leftRows = [
            ['No. Nota', $purchase->purchase_no, true],
            ['Tanggal', $purchase->purchase_date ? $purchase->purchase_date->format('d-m-Y') : '-', false],
            ['Status', $purchase->status_label, false],
        ];

        $creatorName = $purchase->creator->nama ?? 'Staff SPPG';
        $rightRows = [
            ['Pemasok', $purchase->supplier->nama ?? '-', true],
            ['Alamat', $purchase->supplier->alamat ?? '-', false],
            ['Dicatat Oleh', $creatorName, false],
        ];

        $yLeft = $this->y;
        foreach ($leftRows as [$label, $val, $boldVal]) {
            $this->drawText($leftX, $yLeft, $label.' :', 'F2', 9.5, [0.027, 0.118, 0.286]);
            $this->drawText($leftX + $labelOffset, $yLeft, (string) $val, $boldVal ? 'F2' : 'F1', 9.5, [0.20, 0.255, 0.333]);
            $yLeft -= 16;
        }

        $yRight = $this->y;
        foreach ($rightRows as [$label, $val, $boldVal]) {
            $this->drawText($rightX, $yRight, $label.' :', 'F2', 9.5, [0.027, 0.118, 0.286]);
            $wrapped = $this->wrapText((string) $val, 170.0, 9.5);
            foreach ($wrapped as $idx => $line) {
                $this->drawText($rightX + $labelOffset, $yRight - ($idx * 13), $line, $boldVal ? 'F2' : 'F1', 9.5, [0.20, 0.255, 0.333]);
            }
            $yRight -= max(16, count($wrapped) * 13 + 3);
        }

        $this->y = min($yLeft, $yRight) - 12;
    }

    private function renderItemsTable(Purchase $purchase): void
    {
        $cols = [
            ['label' => 'No', 'w' => 32.0, 'align' => 'center'],
            ['label' => 'Nama Bahan', 'w' => 205.0, 'align' => 'left'],
            ['label' => 'Jumlah', 'w' => 85.0, 'align' => 'left'],
            ['label' => 'Harga / Satuan', 'w' => 90.0, 'align' => 'left'],
            ['label' => 'Total', 'w' => 99.28, 'align' => 'right'],
        ];

        $this->drawTableHeader($cols);

        foreach ($purchase->items as $index => $item) {
            $materialName = $item->material->nama ?? 'Bahan';
            $qtyStr = rtrim(rtrim(number_format((float) $item->qty_ordered, 3, ',', '.'), '0'), ',')
                .' '.($item->material->satuan ?? '');
            $unitPriceStr = $item->formatted_unit_price;
            $subtotalStr = $item->formatted_subtotal;

            $nameLines = $this->wrapText($materialName, $cols[1]['w'] - 14.0, 9.5);
            $rowHeight = max(24.0, (count($nameLines) * 13.0) + 11.0);

            if ($this->y - $rowHeight < 130.0) {
                $this->startNewPage();
                $this->drawTableHeader($cols);
            }

            $x = self::MARGIN_LEFT;
            $rowTop = $this->y;
            $rowBottom = $this->y - $rowHeight;

            foreach ($cols as $col) {
                $this->drawRect($x, $rowBottom, $col['w'], $rowHeight, null, [0.886, 0.910, 0.941], 0.6);
                $x += $col['w'];
            }

            $textY = $rowTop - 15.0;
            $cx = self::MARGIN_LEFT;

            // Col 0: No
            $this->drawTextCenter($cx + ($cols[0]['w'] / 2), $textY, (string) ($index + 1), 'F1', 9.5, [0.20, 0.255, 0.333]);
            $cx += $cols[0]['w'];

            // Col 1: Nama Bahan (wrapped)
            foreach ($nameLines as $lIdx => $line) {
                $this->drawText($cx + 7.0, $textY - ($lIdx * 13.0), $line, 'F2', 9.5, [0.027, 0.118, 0.286]);
            }
            $cx += $cols[1]['w'];

            // Col 2: Jumlah
            $this->drawText($cx + 7.0, $textY, trim($qtyStr), 'F1', 9.5, [0.20, 0.255, 0.333]);
            $cx += $cols[2]['w'];

            // Col 3: Harga / Satuan
            $this->drawText($cx + 7.0, $textY, $unitPriceStr, 'F1', 9.5, [0.20, 0.255, 0.333]);
            $cx += $cols[3]['w'];

            // Col 4: Total (right)
            $this->drawTextRight($cx + $cols[4]['w'] - 7.0, $textY, $subtotalStr, 'F2', 9.5, [0.027, 0.118, 0.286]);

            $this->y = $rowBottom;
        }

        $this->y -= 16;
    }

    /**
     * @param  array<int, array{label: string, w: float, align: string}>  $cols
     */
    private function drawTableHeader(array $cols): void
    {
        $headerH = 26.0;
        $x = self::MARGIN_LEFT;
        $bottom = $this->y - $headerH;

        foreach ($cols as $col) {
            $this->drawRect($x, $bottom, $col['w'], $headerH, [0.945, 0.961, 0.976], [0.80, 0.835, 0.882], 0.8);
            $textY = $this->y - 16.5;

            if ($col['align'] === 'center') {
                $this->drawTextCenter($x + ($col['w'] / 2), $textY, $col['label'], 'F2', 9.0, [0.027, 0.118, 0.286]);
            } elseif ($col['align'] === 'right') {
                $this->drawTextRight($x + $col['w'] - 7.0, $textY, $col['label'], 'F2', 9.0, [0.027, 0.118, 0.286]);
            } else {
                $this->drawText($x + 7.0, $textY, $col['label'], 'F2', 9.0, [0.027, 0.118, 0.286]);
            }

            $x += $col['w'];
        }

        $this->y = $bottom;
    }

    private function renderTotalBox(Purchase $purchase): void
    {
        if ($this->y < 140.0) {
            $this->startNewPage();
        }

        $boxW = 240.0;
        $boxH = 32.0;
        $boxX = self::MARGIN_LEFT + self::CONTENT_WIDTH - $boxW;
        $boxY = $this->y - $boxH;

        $this->drawRect($boxX, $boxY, $boxW, $boxH, [0.973, 0.980, 0.988], [0.80, 0.835, 0.882], 0.8);
        $this->drawTextRight(
            $boxX + $boxW - 14.0,
            $boxY + 11.5,
            'Total Belanja : '.$purchase->formatted_total_cost,
            'F2',
            11.0,
            [0.027, 0.118, 0.286]
        );

        $this->y = $boxY - 34.0;
    }

    private function renderSignatures(Purchase $purchase): void
    {
        if ($this->y < 120.0) {
            $this->startNewPage();
        }

        $leftCenter = self::MARGIN_LEFT + 125.0;
        $rightCenter = self::MARGIN_LEFT + self::CONTENT_WIDTH - 125.0;

        $sppgName = $purchase->sppg->nama_sppg ?? '';
        $staffLabel = trim('Staff Pengadaan '.$sppgName);
        $creatorName = $purchase->creator->nama ?? 'Staff Pengadaan';
        $supplierName = $purchase->supplier->nama ?? 'Pemasok Bahan';

        $this->drawTextCenter($leftCenter, $this->y, $staffLabel, 'F2', 9.5, [0.027, 0.118, 0.286]);
        $this->drawTextCenter($rightCenter, $this->y, 'Pemasok / Toko', 'F2', 9.5, [0.027, 0.118, 0.286]);

        $sigLineY = $this->y - 54.0;
        $this->drawLine($leftCenter - 85.0, $sigLineY, $leftCenter + 85.0, $sigLineY, [0.580, 0.639, 0.722], 0.8);
        $this->drawLine($rightCenter - 85.0, $sigLineY, $rightCenter + 85.0, $sigLineY, [0.580, 0.639, 0.722], 0.8);

        $this->drawTextCenter($leftCenter, $sigLineY - 14.0, $creatorName, 'F2', 9.5, [0.118, 0.161, 0.231]);
        $this->drawTextCenter($rightCenter, $sigLineY - 14.0, $supplierName, 'F2', 9.5, [0.118, 0.161, 0.231]);
    }

    private function renderFooters(): void
    {
        if ($this->stream !== '') {
            $this->pages[] = $this->stream;
            $this->stream = '';
        }

        $totalPages = count($this->pages);
        $printedAt = Carbon::now()->format('d/m/Y H:i').' WIB';

        foreach ($this->pages as $idx => $content) {
            $pageNum = $idx + 1;
            $footer = '';
            $footer .= $this->buildLineCmd(self::MARGIN_LEFT, 36.0, self::MARGIN_LEFT + self::CONTENT_WIDTH, 36.0, [0.886, 0.910, 0.941], 0.6);
            $footer .= $this->buildTextCmd(self::MARGIN_LEFT, 24.0, "Dicetak dari Lensa MBG pada {$printedAt}", 'F1', 8.0, [0.47, 0.53, 0.61]);
            $footer .= $this->buildTextRightCmd(self::MARGIN_LEFT + self::CONTENT_WIDTH, 24.0, "Halaman {$pageNum} / {$totalPages}", 'F1', 8.0, [0.47, 0.53, 0.61]);
            $this->pages[$idx] = $content.$footer;
        }
    }

    private function compilePdf(): string
    {
        // Object layout:
        // 1: Catalog
        // 2: Pages
        // 3: Font F1 (Helvetica)
        // 4: Font F2 (Helvetica-Bold)
        // 5..n: Page objects + Content stream objects
        $objects = [];
        $objects[1] = '<< /Type /Catalog /Pages 2 0 R >>';
        $objects[3] = '<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica /Encoding /WinAnsiEncoding >>';
        $objects[4] = '<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica-Bold /Encoding /WinAnsiEncoding >>';

        $kids = [];
        $objId = 5;

        foreach ($this->pages as $pageStream) {
            $pageObjId = $objId++;
            $contentObjId = $objId++;
            $kids[] = "{$pageObjId} 0 R";

            $objects[$pageObjId] = sprintf(
                '<< /Type /Page /Parent 2 0 R /MediaBox [0 0 %.2F %.2F] /Resources << /Font << /F1 3 0 R /F2 4 0 R >> >> /Contents %d 0 R >>',
                self::PAGE_WIDTH,
                self::PAGE_HEIGHT,
                $contentObjId
            );

            $len = strlen($pageStream);
            $objects[$contentObjId] = "<< /Length {$len} >>\nstream\n{$pageStream}endstream";
        }

        $objects[2] = '<< /Type /Pages /Kids ['.implode(' ', $kids).'] /Count '.count($kids).' >>';
        ksort($objects);

        $pdf = "%PDF-1.4\n%\xE2\xE3\xCF\xD3\n";
        $offsets = [0];

        foreach ($objects as $id => $body) {
            $offsets[$id] = strlen($pdf);
            $pdf .= "{$id} 0 obj\n{$body}\nendobj\n";
        }

        $xrefOffset = strlen($pdf);
        $totalObjs = count($objects) + 1;

        $pdf .= "xref\n0 {$totalObjs}\n";
        $pdf .= "0000000000 65535 f \n";
        for ($i = 1; $i < $totalObjs; $i++) {
            $pdf .= sprintf("%010d 00000 n \n", $offsets[$i]);
        }

        $pdf .= "trailer\n<< /Size {$totalObjs} /Root 1 0 R >>\nstartxref\n{$xrefOffset}\n%%EOF\n";

        return $pdf;
    }

    /**
     * @param  array{0: float, 1: float, 2: float}  $rgb
     */
    private function drawText(float $x, float $y, string $text, string $font, float $size, array $rgb): void
    {
        $this->stream .= $this->buildTextCmd($x, $y, $text, $font, $size, $rgb);
    }

    /**
     * @param  array{0: float, 1: float, 2: float}  $rgb
     */
    private function drawTextRight(float $rightX, float $y, string $text, string $font, float $size, array $rgb): void
    {
        $this->stream .= $this->buildTextRightCmd($rightX, $y, $text, $font, $size, $rgb);
    }

    /**
     * @param  array{0: float, 1: float, 2: float}  $rgb
     */
    private function drawTextCenter(float $centerX, float $y, string $text, string $font, float $size, array $rgb): void
    {
        $w = $this->estimateWidth($text, $size);
        $this->drawText($centerX - ($w / 2.0), $y, $text, $font, $size, $rgb);
    }

    /**
     * @param  array{0: float, 1: float, 2: float}  $rgb
     */
    private function drawLine(float $x1, float $y1, float $x2, float $y2, array $rgb, float $width = 1.0): void
    {
        $this->stream .= $this->buildLineCmd($x1, $y1, $x2, $y2, $rgb, $width);
    }

    /**
     * @param  ?array{0: float, 1: float, 2: float}  $fillRgb
     * @param  ?array{0: float, 1: float, 2: float}  $strokeRgb
     */
    private function drawRect(float $x, float $y, float $w, float $h, ?array $fillRgb, ?array $strokeRgb, float $lineWidth = 1.0): void
    {
        $cmd = "q\n";
        if ($fillRgb !== null) {
            $cmd .= sprintf("%.3F %.3F %.3F rg\n", $fillRgb[0], $fillRgb[1], $fillRgb[2]);
        }
        if ($strokeRgb !== null) {
            $cmd .= sprintf("%.2F w %.3F %.3F %.3F RG\n", $lineWidth, $strokeRgb[0], $strokeRgb[1], $strokeRgb[2]);
        }
        $op = ($fillRgb !== null && $strokeRgb !== null) ? 'B' : ($fillRgb !== null ? 'f' : 'S');
        $cmd .= sprintf("%.2F %.2F %.2F %.2F re %s\nQ\n", $x, $y, $w, $h, $op);
        $this->stream .= $cmd;
    }

    /**
     * @param  array{0: float, 1: float, 2: float}  $rgb
     */
    private function buildTextCmd(float $x, float $y, string $text, string $font, float $size, array $rgb): string
    {
        $escaped = $this->escapePdfText($text);

        return sprintf(
            "BT /%s %.2F Tf %.3F %.3F %.3F rg 1 0 0 1 %.2F %.2F Tm (%s) Tj ET\n",
            $font,
            $size,
            $rgb[0],
            $rgb[1],
            $rgb[2],
            $x,
            $y,
            $escaped
        );
    }

    /**
     * @param  array{0: float, 1: float, 2: float}  $rgb
     */
    private function buildTextRightCmd(float $rightX, float $y, string $text, string $font, float $size, array $rgb): string
    {
        $w = $this->estimateWidth($text, $size);

        return $this->buildTextCmd($rightX - $w, $y, $text, $font, $size, $rgb);
    }

    /**
     * @param  array{0: float, 1: float, 2: float}  $rgb
     */
    private function buildLineCmd(float $x1, float $y1, float $x2, float $y2, array $rgb, float $width): string
    {
        return sprintf(
            "q %.2F w %.3F %.3F %.3F RG %.2F %.2F m %.2F %.2F l S Q\n",
            $width,
            $rgb[0],
            $rgb[1],
            $rgb[2],
            $x1,
            $y1,
            $x2,
            $y2
        );
    }

    private function estimateWidth(string $text, float $size): float
    {
        $clean = $this->toWinAnsi($text);
        $total = 0.0;
        $len = strlen($clean);
        for ($i = 0; $i < $len; $i++) {
            $ch = $clean[$i];
            if ($ch === ' ' || $ch === 'i' || $ch === 'l' || $ch === 'I' || $ch === '.' || $ch === ',' || $ch === ':') {
                $total += 0.28;
            } elseif ($ch === 'm' || $ch === 'w' || $ch === 'M' || $ch === 'W') {
                $total += 0.78;
            } elseif (ctype_upper($ch)) {
                $total += 0.64;
            } else {
                $total += 0.50;
            }
        }

        return $total * $size;
    }

    /**
     * @return array<int, string>
     */
    private function wrapText(string $text, float $maxWidth, float $fontSize): array
    {
        $text = trim(preg_replace('/\s+/', ' ', $text) ?? '');
        if ($text === '') {
            return ['-'];
        }

        $words = explode(' ', $text);
        $lines = [];
        $current = '';

        foreach ($words as $word) {
            $candidate = $current === '' ? $word : $current.' '.$word;
            if ($this->estimateWidth($candidate, $fontSize) <= $maxWidth) {
                $current = $candidate;
            } else {
                if ($current !== '') {
                    $lines[] = $current;
                }
                $current = $word;
            }
        }

        if ($current !== '') {
            $lines[] = $current;
        }

        return $lines;
    }

    private function toWinAnsi(string $text): string
    {
        $text = str_replace(["\r\n", "\r", "\n"], ' ', $text);
        if (function_exists('iconv')) {
            $converted = @iconv('UTF-8', 'Windows-1252//TRANSLIT//IGNORE', $text);
            if ($converted !== false) {
                return $converted;
            }
        }

        return preg_replace('/[^\x20-\x7E]/', '?', $text) ?? '';
    }

    private function escapePdfText(string $text): string
    {
        $winAnsi = $this->toWinAnsi($text);

        return str_replace(['\\', '(', ')'], ['\\\\', '\\(', '\\)'], $winAnsi);
    }
}
