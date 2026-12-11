<?php

namespace App\Support;

use App\Models\Transaction;
use Illuminate\Support\Str;

class ReceiptPdf
{
    public function render(Transaction $transaction): string
    {
        $lines = [
            'POS ERAMEDIA',
            'STRUK PENJUALAN #'.$transaction->id,
            $transaction->created_at->format('d/m/Y H:i'),
            'Kasir: '.($transaction->user?->name ?? '-'),
            'Metode: '.strtoupper($transaction->payment_method ?? '-'),
            '----------------------------------------',
        ];

        foreach ($transaction->details as $detail) {
            $name = $detail->product?->name ?? 'Produk tidak tersedia';
            foreach (explode("\n", wordwrap($this->printable($name), 38, "\n", true)) as $nameLine) {
                $lines[] = $nameLine;
            }
            $unitPrice = $detail->quantity > 0 ? (float) $detail->subtotal / $detail->quantity : 0;
            $lines[] = $detail->quantity.' x Rp '.number_format($unitPrice, 0, ',', '.').' = Rp '.number_format($detail->subtotal, 0, ',', '.');
        }

        $subtotal = (float) $transaction->total_price;
        $discount = (float) $transaction->discount;
        array_push($lines,
            '----------------------------------------',
            'Subtotal: Rp '.number_format($subtotal, 0, ',', '.'),
            'Diskon: Rp '.number_format($discount, 0, ',', '.'),
            'Total: Rp '.number_format(max(0, $subtotal - $discount), 0, ',', '.'),
            'Bayar: Rp '.number_format($transaction->paid_amount, 0, ',', '.'),
            'Kembali: Rp '.number_format($transaction->change_amount, 0, ',', '.'),
            '----------------------------------------',
            'Terima kasih atas kunjungan Anda!'
        );

        $height = max(226, count($lines) * 13 + 32);
        $content = '';
        foreach ($lines as $index => $line) {
            $escaped = str_replace(['\\', '(', ')'], ['\\\\', '\\(', '\\)'], $this->printable($line));
            $y = $height - 22 - ($index * 13);
            $content .= "BT /F1 9 Tf 12 {$y} Td ({$escaped}) Tj ET\n";
        }

        $objects = [
            '<< /Type /Catalog /Pages 2 0 R >>',
            '<< /Type /Pages /Kids [3 0 R] /Count 1 >>',
            "<< /Type /Page /Parent 2 0 R /MediaBox [0 0 226 {$height}] /Resources << /Font << /F1 4 0 R >> >> /Contents 5 0 R >>",
            '<< /Type /Font /Subtype /Type1 /BaseFont /Courier /Encoding /WinAnsiEncoding >>',
            '<< /Length '.strlen($content)." >>\nstream\n".$content.'endstream',
        ];

        $pdf = "%PDF-1.4\n";
        $offsets = [0];
        foreach ($objects as $number => $object) {
            $offsets[] = strlen($pdf);
            $pdf .= ($number + 1)." 0 obj\n".$object."\nendobj\n";
        }
        $xref = strlen($pdf);
        $pdf .= 'xref'."\n0 ".(count($objects) + 1)."\n0000000000 65535 f \n";
        foreach (array_slice($offsets, 1) as $offset) {
            $pdf .= sprintf('%010d 00000 n ', $offset)."\n";
        }

        return $pdf.'trailer'."\n<< /Size ".(count($objects) + 1).' /Root 1 0 R >>'."\nstartxref\n{$xref}\n%%EOF\n";
    }

    private function printable(string $value): string
    {
        return preg_replace('/[^\x20-\x7E]/', '?', Str::ascii($value)) ?? '';
    }
}
