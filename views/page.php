<?php
/** Halaman CMS statis. Variabel: $pg */
?>
<section class="section page-head">
    <div class="wrap narrow">
        <nav class="crumbs"><a href="<?= u('/') ?>"><?= e(t('home')) ?></a> › <span><?= e(tf($pg, 'title')) ?></span></nav>
    </div>
</section>
<section class="section">
    <div class="wrap narrow">
        <article class="art-full reveal">
            <h1 class="page-title"><?= e(tf($pg, 'title')) ?></h1>
            <div class="art-content markdown"><?= markdown(tf($pg, 'content')) ?></div>
        </article>
    </div>
</section>
