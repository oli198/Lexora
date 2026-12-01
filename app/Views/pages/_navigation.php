<nav class="info-nav" aria-label="Pages d’information">
    <a href="<?= site_url('a-propos') ?>" <?= ($activePage ?? '') === 'a-propos' ? 'aria-current="page"' : '' ?>>À propos</a>
    <a href="<?= site_url('limites') ?>" <?= ($activePage ?? '') === 'limites' ? 'aria-current="page"' : '' ?>>Limites</a>
    <a href="<?= site_url('aide') ?>" <?= ($activePage ?? '') === 'aide' ? 'aria-current="page"' : '' ?>>Aide</a>
</nav>
<link rel="stylesheet" href="<?= base_url('assets/css/pages.css') ?>">
