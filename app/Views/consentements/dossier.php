<?= $this->extend('layouts/main') ?>

<?= $this->section('content') ?>
<h1>Consentements du dossier</h1>
<a class="back-link" href="<?= site_url("dossiers/{$dossierId}") ?>"><span aria-hidden="true">←</span> Retour au dossier</a>
<?php if ($message = session()->getFlashdata('error')): ?><p role="alert"><?= esc($message) ?></p><?php endif ?>
<?php if ($message = session()->getFlashdata('success')): ?><p><?= esc($message) ?></p><?php endif ?>
<?php foreach (['ia' => 'Utilisation de l’assistant IA', 'partage_juriste' => 'Partage avec un juriste'] as $type => $label): ?>
    <section>
        <h2><?= esc($label) ?></h2>
        <?php $actif = null; foreach ($consentements as $consentement) { if ($consentement['type'] === $type && $consentement['retire_le'] === null) { $actif = $consentement; break; } } ?>
        <?php if ($actif): ?>
            <p>Accordé le <?= esc($actif['accorde_le']) ?></p>
            <form action="<?= site_url("dossiers/{$dossierId}/consentements/{$actif['id']}/retirer") ?>" method="post">
                <?= csrf_field() ?><button type="submit">Retirer le consentement</button>
            </form>
        <?php else: ?>
            <form action="<?= site_url("dossiers/{$dossierId}/consentements") ?>" method="post">
                <?= csrf_field() ?><input type="hidden" name="type" value="<?= esc($type) ?>">
                <button type="submit">Donner mon consentement</button>
            </form>
        <?php endif ?>
    </section>
<?php endforeach ?>
<?= $this->endSection() ?>
