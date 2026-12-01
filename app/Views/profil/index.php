<?= $this->extend('layouts/main') ?>
<?= $this->section('content') ?>
<section class="page-section">
    <a class="back-link" href="<?= site_url('/') ?>">← Retour au tableau de bord</a>
    <p class="eyebrow">Compte personnel</p><h1>Mon profil</h1>
    <?php if (session()->getFlashdata('message')): ?><p class="alert alert--success"><?= esc(session()->getFlashdata('message')) ?></p><?php endif ?>
    <?php if (session()->getFlashdata('error')): ?><p class="alert alert--error"><?= esc(session()->getFlashdata('error')) ?></p><?php endif ?>
    <?php if (session()->getFlashdata('errors')): ?><div class="alert alert--error"><?php foreach (session()->getFlashdata('errors') as $error): ?><p><?= esc($error) ?></p><?php endforeach ?></div><?php endif ?>
    <?php $data = $profile ?? []; ?>
    <form method="post" action="<?= site_url('profil') ?>" class="form-card form-grid">
        <?= csrf_field() ?>
        <label>Type de profil
            <select name="type_profil" required>
                <option value="">Choisir…</option>
                <?php foreach ($types as $type): ?><option value="<?= esc($type) ?>" <?= old('type_profil', $data['type_profil'] ?? '', false) === $type ? 'selected' : '' ?>><?= esc(ucfirst(str_replace('_', ' ', $type))) ?></option><?php endforeach ?>
            </select>
        </label>
        <label>Nom <input name="nom" maxlength="100" required value="<?= esc(old('nom', $data['nom'] ?? '', false)) ?>"></label>
        <label>Prénom <input name="prenom" maxlength="100" required value="<?= esc(old('prenom', $data['prenom'] ?? '', false)) ?>"></label>
        <label>Téléphone <input name="telephone" maxlength="30" value="<?= esc(old('telephone', $data['telephone'] ?? '', false)) ?>"></label>
        <label>Secteur d’activité <input name="secteur_activite" maxlength="150" value="<?= esc(old('secteur_activite', $data['secteur_activite'] ?? '', false)) ?>"></label>
        <label>Juridiction
            <select name="juridiction_id" required>
                <option value="">Choisir…</option>
                <?php foreach ($juridictions as $juridiction): ?><option value="<?= esc((string) $juridiction['id']) ?>" <?= (string) old('juridiction_id', $data['juridiction_id'] ?? '', false) === (string) $juridiction['id'] ? 'selected' : '' ?>><?= esc($juridiction['nom']) ?></option><?php endforeach ?>
            </select>
        </label>
        <label>Langue
            <select name="langue"><?php foreach (['fr' => 'Français', 'mg' => 'Malgache', 'en' => 'Anglais'] as $value => $label): ?><option value="<?= esc($value) ?>" <?= old('langue', $data['langue'] ?? 'fr', false) === $value ? 'selected' : '' ?>><?= esc($label) ?></option><?php endforeach ?></select>
        </label>
        <button class="button button--primary" type="submit">Enregistrer le profil</button>
    </form>
</section>
<?= $this->endSection() ?>
