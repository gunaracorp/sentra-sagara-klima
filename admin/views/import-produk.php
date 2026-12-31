<?php
/** Import CSV produk (Roadmap #34) — validasi per baris + transaksi + rollback. */
?>
<div class="panel">
    <div class="panel-head"><h2>⬆ Import CSV Produk</h2>
        <div class="panel-actions">
            <a class="btn btn-ghost btn-sm" href="<?= u('/admin/produk') ?>">← Daftar Produk</a>
            <a class="btn btn-ghost btn-sm" href="<?= u('/admin/produk/export') ?>">⬇ Unduh contoh (export)</a>
        </div>
    </div>

    <form method="post" action="<?= u('/admin/produk/import') ?>" enctype="multipart/form-data" class="a-form">
        <?= csrf_field() ?>
        <div class="panel">
            <h2>1. Sumber data</h2>
            <label>Unggah berkas CSV<input type="file" name="csv_file" accept=".csv,text/csv"></label>
            <label>…atau tempel isi CSV<textarea name="csv_text" rows="8" placeholder="sku,slug,name_id,name_en,name_zh,short_id,brand,category,availability,published,featured,is_new,published_at,stock,unit,min_order,badge,warranty,specs,features_id,images,meta_title,meta_description&#10;FTKC25TVM4,daikin-ftkc25tvm4,AC Split Daikin 1 PK,Daikin 1 HP Split AC,,AC Split 1 PK Daikin,daikin,ac-split,ready,1,0,1,,,unit,1,,1 Tahun,{&quot;tipe&quot;:&quot;Split&quot;},[],,"></textarea></label>
            <p class="muted small">Kolom wajib: <code>slug</code> dan <code>name_id</code>. Kolom opsional berguna: <code>price</code> &amp; <code>compare_at</code> (angka polos, harga internal — tidak pernah tampil publik). Spesifikasi (JSON), fitur (JSON array), dan gambar (JSON array) boleh diisi seperti pada export. <strong>Maksimal 30.000 baris per import</strong> (v1.11.0 — master list 20K SKU cukup satu kali; commit per 500 baris, aman di hosting 30 detik).</p>
        </div>
        <div class="panel">
            <h2>2. Mode tulis</h2>
            <label>
                <select name="import_mode">
                    <option value="upsert">Upsert — perbarui produk yang slug-nya sudah ada, sisip yang baru (aman)</option>
                    <option value="replace">Replace — hanya sisip produk baru; slug yang sudah ada dilewati</option>
                </select>
            </label>
            <p class="muted small">Baris diproses dalam transaksi dengan <strong>commit tiap 500 baris</strong> (v1.11.0): progress tetap tersimpan bila koneksi hosting terputus di tengah jalan, dan tidak ada error "transaction too large". Baris tidak valid (slug/nama kosong) ditolak individual dan dilaporkan.</p>
        </div>
        <div class="form-actions">
            <button class="btn btn-glow btn-lg" type="submit">🚀 Jalankan import</button>
            <a class="btn btn-ghost" href="<?= u('/admin/produk') ?>"><?= e(t('a_cancel')) ?></a>
        </div>
    </form>
</div>
