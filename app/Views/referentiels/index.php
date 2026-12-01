<?= $this->extend('layouts/main') ?>
<?= $this->section('content') ?>
<section class="page-section">
    <a class="back-link" href="<?= site_url('/') ?>">← Retour au tableau de bord</a>
    <p class="eyebrow">Administration</p><h1>Référentiels</h1>
    <p>Les codes existants restent immuables. Les référentiels ne sont jamais supprimés physiquement.</p>
    <div class="resource-list"><?php foreach ($items as $key => $item): ?><a class="resource-card resource-card--link" href="<?= site_url('admin/referentiels/' . $key) ?>"><h2><?= esc($item['label']) ?></h2><span>Consulter et gérer →</span></a><?php endforeach ?></div>
</section>
<?= $this->endSection() ?>
