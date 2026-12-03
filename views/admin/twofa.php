<?php // Admin: verifikasi dua langkah (step 66)
/** @var ?string $error */ ?>
<div class="panel" style="max-width:420px;margin:48px auto;text-align:center">
  <h1 style="font-size:1.3rem">🔐 Verifikasi Dua Langkah</h1>
  <p class="dim" style="margin:8px 0 16px">Masukkan kode 6 digit yang dikirim ke email kamu. Berlaku 5 menit.</p>
  <?php if ($error): ?><p class="pill pill-batal" style="display:inline-block"><?= e($error) ?></p><?php endif; ?>
  <form method="post">
    <?= csrf_field() ?>
    <input type="hidden" name="twofa" value="1">
    <input name="code" inputmode="numeric" pattern="\d{6}" maxlength="6" required placeholder="••••••"
           autocomplete="one-time-code" style="letter-spacing:.5em;font-size:1.5rem;text-align:center;margin:10px 0">
    <button class="btn btn-primary" style="width:100%">Verifikasi</button>
  </form>
</div>
