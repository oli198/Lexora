<?= $this->extend('layouts/main') ?>
<?= $this->section('content') ?>
<section class="page-section">
    <a class="back-link" href="<?= site_url('organisations') ?>">← Retour aux organisations</a>
    <p class="eyebrow">Espace collaboratif</p><h1><?= esc($title) ?></h1>
    <?php if (session()->getFlashdata('errors')): ?><div class="alert alert--error"><?php foreach (session()->getFlashdata('errors') as $error): ?><p><?= esc($error) ?></p><?php endforeach ?></div><?php endif ?>
    <?php if (session()->getFlashdata('error')): ?><p class="alert alert--error"><?= esc(session()->getFlashdata('error')) ?></p><?php endif ?>
    <?php $data = $organization ?? []; $edit = $organization !== null; ?>
    <form method="post" class="form-card form-grid">
        <?= csrf_field() ?>
        <label>Nom <input name="nom" maxlength="190" required value="<?= esc(old('nom', $data['nom'] ?? '', false)) ?>"></label>
        <label>Forme juridique <input name="forme_juridique" maxlength="100" value="<?= esc(old('forme_juridique', $data['forme_juridique'] ?? '', false)) ?>"></label>
        <label>Secteur d’activité <input name="secteur_activite" maxlength="150" value="<?= esc(old('secteur_activite', $data['secteur_activite'] ?? '', false)) ?>"></label>
        <label>Adresse <input name="adresse" maxlength="255" value="<?= esc(old('adresse', $data['adresse'] ?? '', false)) ?>"></label>
        <label>Juridiction <select name="juridiction_id" required><option value="">Choisir…</option><?php foreach ($juridictions as $juridiction): ?><option value="<?= esc((string) $juridiction['id']) ?>" <?= (string) old('juridiction_id', $data['juridiction_id'] ?? '', false) === (string) $juridiction['id'] ? 'selected' : '' ?>><?= esc($juridiction['nom']) ?></option><?php endforeach ?></select></label>
        <button class="button button--primary" type="submit">Enregistrer</button>
    </form>
    <?php if ($edit): ?><form method="post" action="<?= site_url('organisations/' . $organization['id'] . '/supprimer') ?>" class="danger-zone"><?= csrf_field() ?><p>Archiver cette organisation la rend inaccessible dans les listes sans supprimer ses données.</p><button class="button button--danger" type="submit">Archiver l’organisation</button></form><?php endif ?>
</section>
<?= $this->endSection() ?>
