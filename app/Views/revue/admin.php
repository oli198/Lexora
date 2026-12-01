<?= $this->extend('layouts/main') ?>

<?= $this->section('content') ?>
<h1>Assignation des revues</h1>
<?php if ($message = session()->getFlashdata('success')): ?><p><?= esc($message) ?></p><?php endif ?>
<?php if ($message = session()->getFlashdata('error')): ?><p role="alert"><?= esc($message) ?></p><?php endif ?>
<?php if ($diagnostics === []): ?><p>Aucun diagnostic ne peut être assigné (demande de revue et consentement actif requis).</p><?php else: ?>
    <?php foreach ($diagnostics as $diagnostic): ?>
        <form action="<?= site_url('admin/diagnostics/' . $diagnostic['id'] . '/assigner') ?>" method="post">
            <?= csrf_field() ?>
            <label><?= esc($diagnostic['dossier_nom']) ?> — <?= esc($diagnostic['reference']) ?>
                <select name="juriste_id" required>
                    <option value="">Choisir un juriste</option>
                    <?php foreach ($juristes as $juriste): ?><option value="<?= esc($juriste['id']) ?>"><?= esc($juriste['username'] ?? $juriste['email']) ?></option><?php endforeach ?>
                </select>
            </label>
            <button type="submit">Assigner</button>
        </form>
    <?php endforeach ?>
<?php endif ?>
<?= $this->endSection() ?>
