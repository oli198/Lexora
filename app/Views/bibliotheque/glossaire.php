<?= $this->extend('layouts/main') ?>
<?= $this->section('content') ?>
<section class="page-section">
    <a class="back-link" href="<?= site_url('bibliotheque') ?>">← Retour à la bibliothèque</a>
    <p class="eyebrow">Ressources documentaires</p><h1>Glossaire</h1>
    <?php if ($entries === []): ?><div class="empty-state"><h2>Glossaire vide</h2><p>Aucun terme n’est actuellement référencé.</p></div><?php else: ?>
        <div class="glossary-list"><?php foreach ($entries as $entry): ?><article class="resource-card"><h2><?= esc($entry['terme']) ?></h2><p><?= esc($entry['definition']) ?></p><?php if ($entry['exemple']): ?><p><strong>Exemple :</strong> <?= esc($entry['exemple']) ?></p><?php endif ?><?php if ($entry['texte_id']): ?><p class="resource-card__meta">Référence : <a href="<?= site_url('bibliotheque/texte/' . $entry['texte_id']) ?>"><?= esc($entry['texte_intitule']) ?>, article <?= esc($entry['article_numero']) ?></a></p><?php endif ?></article><?php endforeach ?></div>
    <?php endif ?>
</section>
<?= $this->endSection() ?>
