<?= $this->extend('layouts/main') ?>
<?= $this->section('content') ?>
<section class="page-section">
    <a class="back-link" href="<?= site_url('admin/utilisateurs') ?>">← Retour aux utilisateurs</a>
    <p class="eyebrow">Administration</p><h1><?= esc($account->username ?: 'Compte ' . $account->id) ?></h1>
    <p><?= esc($account->email ?? '') ?> · <?= $account->active ? 'Actif' : 'Désactivé' ?></p>
    <?php if (session()->getFlashdata('message')): ?><p class="alert alert--success"><?= esc(session()->getFlashdata('message')) ?></p><?php endif ?>
    <?php if (session()->getFlashdata('error')): ?><p class="alert alert--error"><?= esc(session()->getFlashdata('error')) ?></p><?php endif ?>
    <form method="post" class="form-card form-grid">
        <?= csrf_field() ?>
        <label>Groupe principal<select name="group" required><?php foreach ($groups as $group): ?><option value="<?= esc($group) ?>" <?= $currentGroup === $group ? 'selected' : '' ?>><?= esc(ucfirst($group)) ?></option><?php endforeach ?></select></label>
        <label>État du compte<select name="active"><option value="1" <?= $account->active ? 'selected' : '' ?>>Actif</option><option value="0" <?= ! $account->active ? 'selected' : '' ?>>Désactivé</option></select></label>
        <button class="button button--primary" type="submit">Enregistrer les changements</button>
    </form>
</section>
<?= $this->endSection() ?>
