<?= $this->extend('layouts/main') ?>

<?= $this->section('content') ?>
<h1>Mes revues juridiques</h1>
<?php if ($message = session()->getFlashdata('success')): ?><p><?= esc($message) ?></p><?php endif ?>
<?php if ($assignations === []): ?><p>Aucune revue en attente.</p><?php else: ?>
    <?php foreach ($assignations as $assignation): ?>
        <section>
            <h2><?= esc($assignation['dossier_nom']) ?> — <?= esc($assignation['diagnostic_reference']) ?></h2>
            <?php if ($assignation['statut'] === 'en_attente'): ?>
                <form action="<?= site_url('juriste/assignations/' . $assignation['id']) ?>" method="post">
                    <?= csrf_field() ?>
                    <label>Décision <select name="decision"><option value="acceptee">Accepter</option><option value="refusee">Refuser</option></select></label>
                    <label>Conflit d’intérêts <select name="declaration_conflit"><option value="aucun">Aucun</option><option value="declare">Déclaré</option></select></label>
                    <label>Motif de conflit <textarea name="motif_conflit" maxlength="10000"></textarea></label>
                    <button type="submit">Enregistrer</button>
                </form>
            <?php else: ?>
                <form action="<?= site_url('juriste/diagnostics/' . $assignation['diagnostic_id'] . '/decision') ?>" method="post">
                    <?= csrf_field() ?>
                    <label>Décision <select name="decision"><option value="valide">Valider</option><option value="complements_demandes">Demander des compléments</option><option value="rejete">Rejeter</option></select></label>
                    <label>Observations <textarea name="observations" maxlength="10000"></textarea></label>
                    <button type="submit">Enregistrer la décision</button>
                </form>
            <?php endif ?>
        </section>
    <?php endforeach ?>
<?php endif ?>
<?= $this->endSection() ?>
