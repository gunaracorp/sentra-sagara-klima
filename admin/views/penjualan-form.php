<?php
/** Form dokumen penjualan: penawaran / invoice / faktur jalan.
 *  Harga OPSIONAL (kebijakan tanpa harga publik) — baris tanpa harga
 *  tampil "sesuai kesepakatan" di PDF penawaran; faktur jalan tanpa harga. */
$jenis = $jenis ?? 'penawaran';
$row   = $row ?? null;
$id    = $id ?? 0;
$items = $row ? doc_items($row) : [];
$csrf  = csrf_field();
$needsBank = $jenis === 'invoice';
?>
<h1 style="margin:0 0 4px"><?= $id ? '✏️ Edit' : '➕ Dokumen Baru' ?> — <?= ['penawaran' => 'Surat Penawaran', 'invoice' => 'Invoice', 'faktur' => 'Faktur Jalan'][$jenis] ?></h1>
<?php if ($needsBank && trim((string)setting('bank_name')) === ''): ?>
<p class="muted small">💡 Isi <b>Bank / Rekening</b> di menu Pengaturan agar invoice memuat instruksi pembayaran.</p>
<?php endif; ?>
<form method="post" action="<?= u('/admin/penjualan/simpan') ?>" class="a-form">
    <?= $csrf ?>
    <input type="hidden" name="id" value="<?= (int)$id ?>">

    <div class="form-grid">
        <div class="panel">
            <h2>📄 Data Dokumen</h2>
            <label>Jenis Dokumen
                <select name="jenis" id="docJenis">
                    <option value="penawaran" <?= $jenis === 'penawaran' ? 'selected' : '' ?>>Surat Penawaran (KN-PEN-…)</option>
                    <option value="invoice" <?= $jenis === 'invoice' ? 'selected' : '' ?>>Invoice (KN-INV-…)</option>
                    <option value="faktur" <?= $jenis === 'faktur' ? 'selected' : '' ?>>Faktur Jalan / Surat Jalan (KN-SJ-…)</option>
                </select>
            </label>
            <label>Nomor (kosongkan = otomatis KN-XXX-YYYYMMDD-NNN)<input type="text" name="nomor" value="<?= e((string)($row['nomor'] ?? '')) ?>"></label>
            <label>Tanggal<input type="date" name="tanggal" value="<?= e((string)($row['tanggal'] ?? date('Y-m-d'))) ?>" required></label>
            <label>Status
                <select name="status">
                    <?php foreach (['draft', 'terkirim', 'disepakati', 'batal', 'terbit', 'lunas', 'dikirim'] as $s): ?>
                    <option value="<?= $s ?>" <?= ($row['status'] ?? 'draft') === $s ? 'selected' : '' ?>><?= ucfirst($s) ?></option>
                    <?php endforeach; ?>
                </select>
            </label>
            <label id="rowValid">Masa Berlaku Penawaran (opsional)<input type="date" name="valid_until" value="<?= e((string)($row['valid_until'] ?? '')) ?>"></label>
            <label id="rowPo" style="display:none">Referensi PO Pelanggan (opsional)<input type="text" name="po_ref" value="<?= e((string)($row['po_ref'] ?? '')) ?>"></label>
        </div>

        <div class="panel">
            <h2>👤 Pelanggan</h2>
            <label>Nama / Perusahaan *<input type="text" name="customer" value="<?= e((string)($row['customer'] ?? '')) ?>" required></label>
            <label>Telp / WhatsApp<input type="text" name="customer_phone" value="<?= e((string)($row['customer_phone'] ?? '')) ?>" placeholder="0813… atau 62…"></label>
            <label>Email<input type="email" name="customer_email" value="<?= e((string)($row['customer_email'] ?? '')) ?>"></label>
            <label>Alamat<textarea name="customer_addr" rows="3"><?= e((string)($row['customer_addr'] ?? '')) ?></textarea></label>
        </div>
    </div>

    <div class="panel">
        <h2>📦 Item — harga opsional (kosong = "sesuai kesepakatan" di penawaran; faktur jalan selalu tanpa harga)</h2>
        <table class="a-table" id="itemsT">
            <tr><th style="width:44%">Deskripsi / Spesifikasi</th><th>Qty</th><th>Satuan</th><th>Harga (Rp)</th><th>Catatan baris</th></tr>
            <?php $rows = $items ?: [['desc' => '', 'qty' => 1, 'unit' => 'pcs', 'price' => null, 'note' => '']];
            foreach ($rows as $it): ?>
            <tr class="item-row">
                <td><input type="text" name="items_desc[]" value="<?= e((string)$it['desc']) ?>" placeholder="Kompresor Daikin 1PK JT系列…"></td>
                <td><input type="text" name="items_qty[]" value="<?= e((string)$it['qty']) ?>" size="5"></td>
                <td><input type="text" name="items_unit[]" value="<?= e((string)$it['unit']) ?>" size="7"></td>
                <td><input type="text" name="items_price[]" value="<?= e(($it['price'] ?? null) !== null ? (string)$it['price'] : '') ?>" size="10" placeholder="opsional"></td>
                <td><input type="text" name="items_note[]" value="<?= e((string)$it['note']) ?>" placeholder="opsional"></td>
            </tr>
            <?php endforeach; ?>
        </table>
        <button class="btn" type="button" id="addRow">➕ Tambah Baris</button>
    </div>

    <div class="panel">
        <h2>📝 Catatan</h2>
        <label>Catatan dokumen (tampil di PDF)<textarea name="catatan" rows="3" placeholder="Contoh: garansi 1 tahun, kirim se-Indonesia, inst…"><?= e((string)($row['catatan'] ?? '')) ?></textarea></label>
        <button class="btn btn-glow" type="submit">💾 Simpan Dokumen</button>
        <?php if ($id): ?>
        <a class="btn" href="<?= u('/admin/penjualan/pdf/' . (int)$id) ?>" target="_blank">📄 Pratinjau PDF</a>
        <?php endif; ?>
        <a class="btn" href="<?= u('/admin/penjualan') ?>">Kembali</a>
    </div>
</form>

<script>
/* Tampilkan/menyembunyikan kolom sesuai jenis dokumen */
(function () {
    var j = document.getElementById('docJenis');
    function upd() {
        document.getElementById('rowValid').style.display = j.value === 'penawaran' ? '' : 'none';
        document.getElementById('rowPo').style.display = (j.value === 'invoice' || j.value === 'faktur') ? '' : 'none';
    }
    j.addEventListener('change', upd);
    upd();
    document.getElementById('addRow').addEventListener('click', function () {
        var tr = document.querySelector('#itemsT tr.item-row').cloneNode(true);
        tr.querySelectorAll('input').forEach(function (i) {
            if (i.name.indexOf('desc') >= 0) { i.value = ''; }
            if (i.name.indexOf('qty') >= 0) { i.value = '1'; }
            if (i.name.indexOf('unit') >= 0) { i.value = 'pcs'; }
            if (i.name.indexOf('price') >= 0 || i.name.indexOf('note') >= 0) { i.value = ''; }
        });
        document.getElementById('itemsT').appendChild(tr);
    });
})();
</script>
