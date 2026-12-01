<?= $this->extend('layouts/main') ?>

<?= $this->section('content') ?>
<section class="app-page app-page--narrow">
    <a class="back-link" href="<?= site_url('dossiers') ?>"><span aria-hidden="true">←</span> Retour à mes dossiers</a>
    <div class="page-heading">
        <div>
            <p class="eyebrow">Nouveau projet</p>
            <h1>Créer un dossier</h1>
            <p class="page-intro">Présentez votre projet. Vous pourrez ensuite ajouter les créations et leurs contributeurs.</p>
        </div>
    </div>
    <?php if ($errors = session()->getFlashdata('errors')): ?>
        <div class="form-alert" role="alert">
            <strong>Vérifiez les informations suivantes :</strong>
            <ul><?php foreach ($errors as $error): ?><li><?= esc($error) ?></li><?php endforeach ?></ul>
        </div>
    <?php endif ?>
    <form class="app-form" action="<?= site_url('dossiers') ?>" method="post">
        <?= csrf_field() ?>
        <label>Nom du dossier <span class="required-mark">*</span><input name="nom" maxlength="190" required value="<?= esc(old('nom')) ?>" placeholder="Ex. Projet Kintana"></label>
        <label>Juridiction <span class="required-mark">*</span>
            <select name="juridiction_id" required>
                <option value="">Choisir une juridiction</option>
                <?php foreach ($juridictions as $juridiction): ?>
                    <option value="<?= esc($juridiction['id']) ?>" <?= old('juridiction_id') == $juridiction['id'] ? 'selected' : '' ?>><?= esc($juridiction['nom']) ?></option>
                <?php endforeach ?>
            </select>
        </label>
        <label>Contexte <textarea name="description" maxlength="10000" rows="4" placeholder="Décrivez brièvement le projet et sa situation."><?= esc(old('description')) ?></textarea></label>
        <label>Créations concernées <input name="nature_creations" maxlength="255" value="<?= esc(old('nature_creations')) ?>" placeholder="Ex. marque, logiciel, contenus"></label>
        <label>Objectifs <textarea name="objectifs" maxlength="10000" rows="3" placeholder="Que souhaitez-vous protéger ou clarifier ?"><?= esc(old('objectifs')) ?></textarea></label>
        <label>Secteur d’activité <input name="secteur_activite" maxlength="150" value="<?= esc(old('secteur_activite')) ?>" placeholder="Ex. artisanat, numérique"></label>
        <div class="form-actions">
            <a class="button button--secondary" href="<?= site_url('dossiers') ?>">Annuler</a>
            <button class="button button--primary button--blue" type="submit">Créer le dossier <span aria-hidden="true">→</span></button>
        </div>
    </form>
</section>
<?= $this->endSection() ?>
