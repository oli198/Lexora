<?= $this->extend('layouts/main') ?>

<?= $this->section('content') ?>
<h1>Complétude de « <?= esc($dossier['nom']) ?> »</h1>
<a class="back-link" href="<?= site_url("dossiers/{$dossier['id']}") ?>"><span aria-hidden="true">←</span> Retour au dossier</a>
<p>Statut : <strong><?= esc($resultat['statut']) ?></strong></p>
<?php if ($resultat['manquants'] === []): ?>
    <p>Les réponses obligatoires sont présentes. Le dossier est prêt pour analyse.</p>
    <p>Aucune règle juridique active et validée n’est fournie par défaut ; le diagnostic reste donc bloqué jusqu’à validation de règles sourcées par un juriste.</p>
<?php else: ?>
    <h2>Informations à compléter</h2>
    <ul><?php foreach ($resultat['manquants'] as $manquant): ?><li><?= esc($manquant['actif']) ?> : <?= esc($manquant['question']) ?></li><?php endforeach ?></ul>
<?php endif ?>
<?php if ($message = session()->getFlashdata('success')): ?><p><?= esc($message) ?></p><?php endif ?>
<form action="<?= site_url("dossiers/{$dossier['id']}/completude") ?>" method="post">
    <?= csrf_field() ?><button type="submit">Enregistrer le statut de complétude</button>
</form>
<?= $this->endSection() ?>
