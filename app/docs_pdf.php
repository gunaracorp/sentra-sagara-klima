<?php
/**
 * SENTRA SAGARA KLIMA CMS — Template dokumen penjualan (PDF murni PHP)
 * ---------------------------------------------------------
 * Tiga dokumen untuk tim sales PT Sentra Indoklima (permintaan pemilik
 * 2026-12-17; Roadmap #42):
 *   • Surat Penawaran  (KN-PEN-…) — harga OPSIONAL per kebijakan tanpa
 *     harga publik: baris tanpa harga tampil "sesuai kesepakatan".
 *   • Invoice          (KN-INV-…) — referensi PO + rekening dari Pengaturan.
 *   • Faktur Jalan     (KN-SJ-…)  — surat jalan tanpa harga, ttd pengirim
 *     & penerima.
 * Semua di-stream hanya untuk admin yang login (tidak pernah publik).
 */

declare(strict_types=1);

require_once __DIR__ . '/pdf.php';

/* ---------- Helper dokumen ---------- */

function doc_items(array $doc): array
{
    return json_decode((string)$doc['items'], true) ?: [];
}

/** Total hanya bila minimal satu baris berharga; null = tanpa harga */
function doc_total(array $items): ?float
{
    $any = false;
    $t = 0.0;
    foreach ($items as $it) {
        if (($it['price'] ?? null) !== null && (float)$it['price'] > 0) {
            $any = true;
            $t += (float)$it['qty'] * (float)$it['price'];
        }
    }
    return $any ? $t : null;
}

function rupiah(float $v): string
{
    return 'Rp ' . number_format($v, 0, ',', '.');
}

function doc_label(string $jenis): string
{
    return match ($jenis) {
        'invoice' => 'INVOICE',
        'faktur'  => 'SURAT JALAN (FAKTUR JALAN)',
        default   => 'SURAT PENAWARAN',
    };
}

/** Wordwrap sesuai lebar kolom (±0.55em per char Helvetica) */
function pdf_wrap(string $s, int $maxChars): array
{
    $lines = [];
    foreach (explode("\n", str_replace("\r", '', $s)) as $par) {
        foreach (wordwrap(trim($par), $maxChars, "\n", true) !== '' ? explode("\n", wordwrap(trim($par), $maxChars, "\n", true)) : [''] as $ln) {
            $lines[] = $ln;
        }
    }
    return $lines ?: [''];
}

function doc_kop(MiniPDF $pdf): void
{
    $pdf->rect(40, 36, 515.28, 86, [0.96, 0.97, 1.0], [0.85, 0.12, 0.28], 1.0);
    $pdf->rect(40, 36, 9, 86, [0.85, 0.12, 0.28]);
    $pdf->text(62, 62, 'PT SENTRA INDOKLIMA', 16, true, [0.05, 0.14, 0.30]);
    $pdf->text(62, 79, 'Pusat Sparepart AC & Kompresor AC — Distributor & Instalasi Resmi', 10, false, [0.30, 0.38, 0.52]);
    $pdf->text(62, 95, 'Gedung LTC Glodok Lt.UG Blok A27 No.1, Jl. Hayam Wuruk 127, Mangga Besar, Taman Sari, Jakarta Barat 11180', 8, false, [0.38, 0.44, 0.55]);
    $wa = preg_replace('/\D+/', '', (string)setting('wa_number'));
    $pdf->text(62, 109, 'WA +' . ($wa ?: '62xxx') . '  ·  ' . setting('email') . '  ·  sagaraklima.web.id', 8, false, [0.38, 0.44, 0.55]);
}

function doc_title(MiniPDF $pdf, string $jenis, string $nomor, string $tanggal, string $extra = ''): void
{
    $pdf->text(40, 152, doc_label($jenis), 14, true, [0.05, 0.14, 0.30]);
    $pdf->line(40, 158, 555.28, 158, 1.2, [0.85, 0.12, 0.28]);
    $pdf->text(40, 172, 'Nomor: ' . $nomor . '    Tanggal: ' . $tanggal . ($extra !== '' ? '    ' . $extra : ''), 10, false, [0.2, 0.25, 0.35]);
}

function doc_footer(MiniPDF $pdf): void
{
    $pdf->text(40, 822, 'Dokumen dihasilkan otomatis oleh SENTRA SAGARA KLIMA CMS v' . SSK_VERSION . ' — ' . setting('site_name'), 7.5, false, [0.55, 0.58, 0.64]);
}

function doc_customer(MiniPDF $pdf, array $doc, string $label = 'Kepada Yth.'): void
{
    $y = 196;
    $pdf->text(40, $y, $label, 10, true, [0.2, 0.25, 0.35]);
    $pdf->text(40, $y + 14, (string)$doc['customer'], 10.5, true);
    $y2 = $y + 14;
    foreach (pdf_wrap((string)$doc['customer_addr'], 92) as $ln) {
        $y2 += 12;
        $pdf->text(40, $y2, $ln, 9, false, [0.35, 0.4, 0.5]);
    }
    if ((string)$doc['customer_phone'] !== '') {
        $y2 += 12;
        $pdf->text(40, $y2, 'Telp/WA: ' . $doc['customer_phone'], 9, false, [0.35, 0.4, 0.5]);
    }
    return;
}

/* ---------- 1. Surat Penawaran ---------- */

function pdf_penawaran(array $doc): string
{
    $pdf = new MiniPDF();
    doc_kop($pdf);
    doc_title($pdf, 'penawaran', (string)$doc['nomor'], (string)$doc['tanggal']);
    doc_customer($pdf, $doc);
    $pdf->text(40, 252, 'Dengan hormat, berikut kami sampaikan penawaran sparepart/kompresor AC sebagai berikut:', 9.5, false, [0.3, 0.35, 0.45]);

    /* Tabel item */
    $x = [40, 66, 296, 338, 394, 474];   // No, Deskripsi, Qty, Satuan, Harga, Jumlah
    $y = 272;
    $head = function () use ($pdf, $x, &$y): void {
        $pdf->rect($x[0], $y, 515.28, 18, [0.10, 0.16, 0.32]);
        $pdf->text($x[0] + 8, $y + 12.5, 'No', 9, true, [1, 1, 1]);
        $pdf->text($x[1] + 6, $y + 12.5, 'Deskripsi / Spesifikasi', 9, true, [1, 1, 1]);
        $pdf->text($x[2] + 6, $y + 12.5, 'Qty', 9, true, [1, 1, 1]);
        $pdf->text($x[3] + 6, $y + 12.5, 'Satuan', 9, true, [1, 1, 1]);
        $pdf->text($x[4] + 6, $y + 12.5, 'Harga (Rp)', 9, true, [1, 1, 1]);
        $pdf->text($x[5] + 6, $y + 12.5, 'Jumlah (Rp)', 9, true, [1, 1, 1]);
        $y += 18;
    };
    $head();
    $no = 0;
    foreach (doc_items($doc) as $it) {
        $no++;
        $descLines = pdf_wrap((string)$it['desc'], 44);
        $h = max(17, count($descLines) * 12 + 8);
        if ($y + $h > 760) {
            $pdf->addPage();
            $y = 60;
            $head();
        }
        if ($no % 2 === 0) {
            $pdf->rect($x[0], $y, 515.28, $h, [0.965, 0.97, 0.985]);
        }
        $pdf->text($x[0] + 8, $y + 12.5, (string)$no, 9);
        foreach ($descLines as $i => $ln) {
            $pdf->text($x[1] + 6, $y + 12 + $i * 12, $ln, 9);
        }
        $pdf->text($x[2] + 6, $y + 12.5, rtrim(rtrim((string)$it['qty'], '0'), '.'), 9);
        $pdf->text($x[3] + 6, $y + 12.5, (string)$it['unit'], 9);
        if (($it['price'] ?? null) !== null && (float)$it['price'] > 0) {
            $pdf->text($x[4] + 6, $y + 12.5, rupiah((float)$it['price']), 9);
            $pdf->text($x[5] + 6, $y + 12.5, rupiah((float)$it['qty'] * (float)$it['price']), 9);
        } else {
            $pdf->text($x[4] + 6, $y + 12.5, 'sesuai kesepakatan', 7.5, false, [0.55, 0.58, 0.64]);
            $pdf->text($x[5] + 6, $y + 12.5, '—', 9, false, [0.55, 0.58, 0.64]);
        }
        $y += $h;
        $pdf->line($x[0], $y, 555.28, $y, 0.4, [0.75, 0.78, 0.85]);
    }
    $total = doc_total(doc_items($doc));
    $y += 6;
    if ($total !== null) {
        $pdf->rect($x[4] - 2, $y, 555.28 - $x[4] + 2, 20, [0.96, 0.965, 0.99], [0.85, 0.12, 0.28], 0.8);
        $pdf->text($x[4] + 6, $y + 13.5, 'TOTAL', 10, true);
        $pdf->text($x[5] + 6, $y + 13.5, rupiah($total), 10, true, [0.85, 0.12, 0.28]);
        $y += 26;
    } else {
        $pdf->text($x[0], $y + 6, 'Harga: menyesuaikan stok & kesepakatan — hubungi sales untuk penawaran final.', 9, true, [0.85, 0.12, 0.28]);
        $y += 22;
    }

    /* Catatan + masa berlaku */
    $y += 8;
    $cat = trim((string)$doc['catatan']);
    if ($cat !== '') {
        foreach (pdf_wrap('Catatan: ' . $cat, 105) as $ln) {
            $pdf->text(40, $y, $ln, 9, false, [0.3, 0.35, 0.45]);
            $y += 12;
        }
    }
    $valid = (string)$doc['valid_until'];
    $y += 6;
    $pdf->text(40, $y, 'Penawaran ini berlaku hingga ' . ($valid !== '' ? $valid : '30 hari sejak tanggal di atas') . ' — harga & stok dapat berubah setelah masa berlaku.', 9, false, [0.3, 0.35, 0.45]);

    /* Tanda tangan */
    $ty = max($y + 40, 700);
    $pdf->text(400, $ty, 'Hormat kami,', 9.5);
    $pdf->text(400, $ty + 12, 'PT SENTRA INDOKLIMA', 9.5, true);
    $pdf->line(400, $ty + 66, 545, $ty + 66, 0.5, [0.6, 0.63, 0.7]);
    $pdf->text(400, $ty + 76, '(' . (string)$doc['created_by'] . ')', 9, false, [0.35, 0.4, 0.5]);
    doc_footer($pdf);
    return $pdf->output();
}

/* ---------- 2. Invoice ---------- */

function pdf_invoice(array $doc): string
{
    $pdf = new MiniPDF();
    doc_kop($pdf);
    doc_title($pdf, 'invoice', (string)$doc['nomor'], (string)$doc['tanggal'], (string)$doc['po_ref'] !== '' ? 'Referensi PO: ' . $doc['po_ref'] : '');
    doc_customer($pdf, $doc, 'Tagihan kepada');

    $x = [40, 66, 296, 338, 394, 474];
    $y = 262;
    $head = function () use ($pdf, $x, &$y): void {
        $pdf->rect($x[0], $y, 515.28, 18, [0.10, 0.16, 0.32]);
        $pdf->text($x[0] + 8, $y + 12.5, 'No', 9, true, [1, 1, 1]);
        $pdf->text($x[1] + 6, $y + 12.5, 'Deskripsi / Spesifikasi', 9, true, [1, 1, 1]);
        $pdf->text($x[2] + 6, $y + 12.5, 'Qty', 9, true, [1, 1, 1]);
        $pdf->text($x[3] + 6, $y + 12.5, 'Satuan', 9, true, [1, 1, 1]);
        $pdf->text($x[4] + 6, $y + 12.5, 'Harga (Rp)', 9, true, [1, 1, 1]);
        $pdf->text($x[5] + 6, $y + 12.5, 'Jumlah (Rp)', 9, true, [1, 1, 1]);
        $y += 18;
    };
    $head();
    $no = 0;
    foreach (doc_items($doc) as $it) {
        $no++;
        $descLines = pdf_wrap((string)$it['desc'], 44);
        $h = max(17, count($descLines) * 12 + 8);
        if ($y + $h > 760) {
            $pdf->addPage();
            $y = 60;
            $head();
        }
        if ($no % 2 === 0) {
            $pdf->rect($x[0], $y, 515.28, $h, [0.965, 0.97, 0.985]);
        }
        $pdf->text($x[0] + 8, $y + 12.5, (string)$no, 9);
        foreach ($descLines as $i => $ln) {
            $pdf->text($x[1] + 6, $y + 12 + $i * 12, $ln, 9);
        }
        $pdf->text($x[2] + 6, $y + 12.5, rtrim(rtrim((string)$it['qty'], '0'), '.'), 9);
        $pdf->text($x[3] + 6, $y + 12.5, (string)$it['unit'], 9);
        $pdf->text($x[4] + 6, $y + 12.5, (($it['price'] ?? null) !== null && (float)$it['price'] > 0) ? rupiah((float)$it['price']) : '—', 9);
        $pdf->text($x[5] + 6, $y + 12.5, (($it['price'] ?? null) !== null && (float)$it['price'] > 0) ? rupiah((float)$it['qty'] * (float)$it['price']) : '—', 9);
        $y += $h;
        $pdf->line($x[0], $y, 555.28, $y, 0.4, [0.75, 0.78, 0.85]);
    }
    $total = doc_total(doc_items($doc));
    $y += 8;
    $pdf->rect($x[4] - 2, $y, 555.28 - $x[4] + 2, 22, [0.96, 0.965, 0.99], [0.85, 0.12, 0.28], 0.8);
    $pdf->text($x[4] + 6, $y + 14.5, 'GRAND TOTAL', 10, true);
    $pdf->text($x[5] + 6, $y + 14.5, $total !== null ? rupiah($total) : 'sesuai penawaran', 10, true, [0.85, 0.12, 0.28]);
    $y += 40;

    /* Instruksi pembayaran */
    $pdf->text(40, $y, 'Pembayaran', 10, true, [0.05, 0.14, 0.30]);
    $y += 14;
    $bank = trim((string)setting('bank_name'));
    if ($bank !== '') {
        $pdf->text(40, $y, 'Bank: ' . $bank . '   Rekening: ' . setting('bank_account') . '   a.n. ' . setting('bank_holder'), 9.5);
        $y += 13;
    }
    foreach (pdf_wrap('Transfer sesuai nilai invoice lalu konfirmasi bukti transfer ke WhatsApp kami. PPN (bila dikenakan) sesuai faktur pajak. Barang dikirim setelah pembayaran diterima.', 105) as $ln) {
        $pdf->text(40, $y, $ln, 9, false, [0.3, 0.35, 0.45]);
        $y += 12;
    }
    $cat = trim((string)$doc['catatan']);
    if ($cat !== '') {
        $y += 4;
        foreach (pdf_wrap('Catatan: ' . $cat, 105) as $ln) {
            $pdf->text(40, $y, $ln, 9, false, [0.3, 0.35, 0.45]);
            $y += 12;
        }
    }
    if ((string)$doc['status'] === 'draft') {
        $pdf->rect(440, 36, 115, 26, null, [0.75, 0.2, 0.3], 1.4);
        $pdf->text(470, 53, 'DRAFT', 13, true, [0.75, 0.2, 0.3]);
    }
    $ty = max($y + 24, 700);
    $pdf->text(400, $ty, 'Hormat kami,', 9.5);
    $pdf->text(400, $ty + 12, 'PT SENTRA INDOKLIMA', 9.5, true);
    $pdf->line(400, $ty + 66, 545, $ty + 66, 0.5, [0.6, 0.63, 0.7]);
    $pdf->text(400, $ty + 76, '(' . (string)$doc['created_by'] . ')', 9, false, [0.35, 0.4, 0.5]);
    doc_footer($pdf);
    return $pdf->output();
}

/* ---------- 3. Faktur Jalan (Surat Jalan) — tanpa harga ---------- */

function pdf_faktur(array $doc): string
{
    $pdf = new MiniPDF();
    doc_kop($pdf);
    doc_title($pdf, 'faktur', (string)$doc['nomor'], (string)$doc['tanggal'], (string)$doc['po_ref'] !== '' ? 'PO: ' . $doc['po_ref'] : '');

    /* Pengirim vs Penerima */
    $pdf->text(40, 200, 'Pengirim', 10, true, [0.05, 0.14, 0.30]);
    $pdf->text(300, 200, 'Penerima', 10, true, [0.05, 0.14, 0.30]);
    $pdf->text(40, 214, 'PT SENTRA INDOKLIMA — LTC Glodok Lt.UG A27 No.1, Jakarta Barat', 8.5, false, [0.3, 0.35, 0.45]);
    $py = 214;
    foreach (pdf_wrap((string)$doc['customer'], 46) as $i => $ln) {
        $pdf->text(300, $py + $i * 12, $ln, 10, true);
    }
    $py += max(12, count(pdf_wrap((string)$doc['customer'], 46)) * 12);
    foreach (pdf_wrap((string)$doc['customer_addr'], 46) as $ln) {
        $pdf->text(300, $py, $ln, 8.5, false, [0.3, 0.35, 0.45]);
        $py += 12;
    }
    if ((string)$doc['customer_phone'] !== '') {
        $pdf->text(300, $py, 'Telp/WA: ' . $doc['customer_phone'], 8.5, false, [0.3, 0.35, 0.45]);
    }
    $pdf->line(40, 246, 555.28, 246, 0.8, [0.75, 0.78, 0.85]);

    /* Tabel item tanpa harga */
    $x = [40, 66, 366, 418, 484];
    $y = 262;
    $head = function () use ($pdf, $x, &$y): void {
        $pdf->rect($x[0], $y, 515.28, 18, [0.10, 0.16, 0.32]);
        $pdf->text($x[0] + 8, $y + 12.5, 'No', 9, true, [1, 1, 1]);
        $pdf->text($x[1] + 6, $y + 12.5, 'Barang Dikirim', 9, true, [1, 1, 1]);
        $pdf->text($x[2] + 6, $y + 12.5, 'Qty', 9, true, [1, 1, 1]);
        $pdf->text($x[3] + 6, $y + 12.5, 'Satuan', 9, true, [1, 1, 1]);
        $pdf->text($x[4] + 6, $y + 12.5, 'Kondisi', 9, true, [1, 1, 1]);
        $y += 18;
    };
    $head();
    $no = 0;
    foreach (doc_items($doc) as $it) {
        $no++;
        $descLines = pdf_wrap((string)$it['desc'], 60);
        $h = max(17, count($descLines) * 12 + 8);
        if ($y + $h > 700) {
            $pdf->addPage();
            $y = 60;
            $head();
        }
        if ($no % 2 === 0) {
            $pdf->rect($x[0], $y, 515.28, $h, [0.965, 0.97, 0.985]);
        }
        $pdf->text($x[0] + 8, $y + 12.5, (string)$no, 9);
        foreach ($descLines as $i => $ln) {
            $pdf->text($x[1] + 6, $y + 12 + $i * 12, $ln, 9);
        }
        $pdf->text($x[2] + 6, $y + 12.5, rtrim(rtrim((string)$it['qty'], '0'), '.'), 9);
        $pdf->text($x[3] + 6, $y + 12.5, (string)$it['unit'], 9);
        $pdf->text($x[4] + 6, $y + 12.5, 'Baik', 9, false, [0.1, 0.55, 0.3]);
        $y += $h;
        $pdf->line($x[0], $y, 555.28, $y, 0.4, [0.75, 0.78, 0.85]);
    }
    $cat = trim((string)$doc['catatan']);
    if ($cat !== '') {
        $y += 8;
        foreach (pdf_wrap('Catatan: ' . $cat, 105) as $ln) {
            $pdf->text(40, $y, $ln, 9, false, [0.3, 0.35, 0.45]);
            $y += 12;
        }
    }

    /* Tanda tangan ganda */
    $ty = max($y + 36, 690);
    $pdf->text(60, $ty, 'Diterima oleh,', 9.5);
    $pdf->text(60, $ty + 12, '(Penerima/Driver)', 8.5, false, [0.45, 0.5, 0.58]);
    $pdf->line(60, $ty + 66, 210, $ty + 66, 0.5, [0.6, 0.63, 0.7]);
    $pdf->text(400, $ty, 'Hormat kami,', 9.5);
    $pdf->text(400, $ty + 12, 'PT SENTRA INDOKLIMA', 9.5, true);
    $pdf->line(400, $ty + 66, 545, $ty + 66, 0.5, [0.6, 0.63, 0.7]);
    $pdf->text(400, $ty + 76, '(' . (string)$doc['created_by'] . ')', 9, false, [0.35, 0.4, 0.5]);
    doc_footer($pdf);
    return $pdf->output();
}
