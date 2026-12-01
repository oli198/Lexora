<?= $this->extend('layouts/main') ?>
<?= $this->section('content') ?>
<section class="page-section">
    <a class="back-link" href="<?= site_url('/') ?>">← Retour au tableau de bord</a>
    <div class="page-heading"><div><p class="eyebrow">Espace collaboratif</p><h1>Mes organisations</h1></div><a class="button button--primary" href="<?= site_url('organisations/nouveau') ?>">Créer une organisation</a></div>
    <?php if (session()->getFlashdata('message')): ?><p class="alert alert--success"><?= esc(session()->getFlashdata('message')) ?></p><?php endif ?>
    <?php if ($organizations === []): ?><div class="empty-state"><h2>Aucune organisation</h2><p>Créez une organisation pour partager certains dossiers avec vos collaborateurs.</p></div><?php else: ?>
        <div class="resource-list"><?php foreach ($organizations as $organization): ?><article class="resource-card"><div class="resource-card__head"><div><h2><?= esc($organization['nom']) ?></h2><p><?= esc($organization['forme_juridique'] ?: 'Forme juridique non renseignée') ?> · Droit : <?= esc($organization['droit']) ?></p></div><span class="status-pill"><?= esc($organization['droit']) ?></span></div><div class="toolbar__actions"><a class="button button--outline" href="<?= site_url('organisations/' . $organization['id'] . '/membres') ?>">Membres</a><?php if (in_array($organization['droit'], ['edition', 'gestion'], true)): ?><a class="button button--quiet" href="<?= site_url('organisations/' . $organization['id'] . '/modifier') ?>">Modifier</a><?php endif ?></div></article><?php endforeach ?></div>
    <?php endif ?>
</section>
<?= $this->endSection() ?>
