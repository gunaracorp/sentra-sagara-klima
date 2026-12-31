<?php /** 403 — akses terbatas untuk peran editor */ ?>
<section style="max-width:560px;margin:48px auto">
    <div class="panel" style="text-align:center;padding:44px 24px">
        <div style="font-size:46px">🔒</div>
        <h2 style="margin:10px 0 6px">Akses Terbatas</h2>
        <p class="muted">Akun <b><?= e($_SESSION['admin_name'] ?? '') ?></b> berperan sebagai <b>Editor</b> — hanya dapat mengelola <b>Produk</b> dan <b>Media</b>. Modul ini khusus Super Admin (admin@sagaraklima.web.id).</p>
        <p style="margin-top:18px"><a class="btn btn-glow" href="<?= u('/admin') ?>">← Kembali ke Dashboard</a></p>
    </div>
</section>
