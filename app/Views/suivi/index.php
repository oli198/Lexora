<?= $this->extend('layouts/main') ?>

<?= $this->section('content') ?>
<h1>Suivi du diagnostic <?= esc($diagnostic['reference']) ?></h1>
<a class="back-link" href="<?= site_url("dossiers/{$dossierId}/diagnostics/{$diagnostic['id']}") ?>"><span aria-hidden="true">←</span> Retour au diagnostic</a>
<?php if ($message = session()->getFlashdata('success')): ?><p><?= esc($message) ?></p><?php endif ?>
<?php if ($message = session()->getFlashdata('error')): ?><p role="alert"><?= esc($message) ?></p><?php endif ?>
<?php if ($plan === null): ?>
    <p>Les recommandations du diagnostic peuvent être transformées en plan d’action proposé.</p>
    <form action="<?= site_url("dossiers/{$dossierId}/diagnostics/{$diagnostic['id']}/plan") ?>" method="post">
        <?= csrf_field() ?><button type="submit">Créer un plan proposé</button>
    </form>
<?php else: ?>
    <p>Plan : <?= esc($plan['statut']) ?></p>
    <?php if ($plan['statut'] === 'propose'): ?>
        <form action="<?= site_url("dossiers/{$dossierId}/plans/{$plan['id']}/activer") ?>" method="post">
            <?= csrf_field() ?><button type="submit">Activer le plan</button>
        </form>
    <?php endif ?>
    <?php foreach ($taches as $tache): ?>
        <section>
            <h2><?= esc($tache['titre']) ?> — <?= esc($tache['priorite']) ?></h2>
            <p><?= esc($tache['description'] ?? '') ?></p>
            <p>Échéance : <?= esc($tache['date_echeance'] ?? 'non définie') ?></p>
            <?php if ($plan['statut'] === 'active'): ?>
                <form action="<?= site_url("dossiers/{$dossierId}/taches/{$tache['id']}") ?>" method="post">
                    <?= csrf_field() ?>
                    <label>État <select name="statut"><option value="a_faire">À faire</option><option value="en_cours">En cours</option><option value="realisee">Réalisée</option><option value="abandonnee">Abandonnée</option></select></label>
                    <label>Observation <textarea name="observation" maxlength="5000"><?= esc($tache['observation'] ?? '') ?></textarea></label>
                    <button type="submit">Mettre à jour</button>
                </form>
                <?php if ($tache['date_echeance'] === null): ?>
                    <form action="<?= site_url("dossiers/{$dossierId}/taches/{$tache['id']}/echeance") ?>" method="post">
                        <?= csrf_field() ?><label>Échéance <input type="date" name="date_echeance" required></label><button type="submit">Définir</button>
                    </form>
                <?php endif ?>
            <?php endif ?>
        </section>
    <?php endforeach ?>
<?php endif ?>
<?= $this->endSection() ?>
