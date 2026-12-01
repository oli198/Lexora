<?= $this->extend('layouts/main') ?>

<?= $this->section('content') ?>
<h1>Diagnostics</h1>
<a class="back-link" href="<?= site_url("dossiers/{$dossierId}") ?>"><span aria-hidden="true">←</span> Retour au dossier</a>
<?php if ($diagnostics === []): ?>
    <p>Aucun diagnostic. Une analyse n’est disponible qu’après validation de règles juridiques versionnées.</p>
<?php else: ?>
    <ul><?php foreach ($diagnostics as $diagnostic): ?><li><a href="<?= site_url("dossiers/{$dossierId}/diagnostics/{$diagnostic['id']}") ?>">Version <?= esc($diagnostic['numero_version']) ?> — <?= esc($diagnostic['niveau_risque_global']) ?> — <?= esc($diagnostic['statut']) ?></a></li><?php endforeach ?></ul>
<?php endif ?>
<?= $this->endSection() ?>
