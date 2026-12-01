<?= $this->extend('layouts/main') ?>

<?= $this->section('content') ?>
<section class="app-page">
    <a class="back-link" href="<?= site_url("dossiers/{$dossierId}") ?>"><span aria-hidden="true">←</span> Retour au dossier</a>

    <header class="page-heading">
        <div>
            <p class="eyebrow">Dossier · Contributions</p>
            <h1>Parties et titularité</h1>
            <p class="page-intro">Déclarez les personnes et organisations liées au projet, puis précisez leur rôle pour chaque création.</p>
        </div>
    </header>

    <?php if ($message = session()->getFlashdata('success')): ?><div class="form-success"><?= esc($message) ?></div><?php endif ?>
    <?php if ($message = session()->getFlashdata('error')): ?><div class="form-alert" role="alert"><?= esc($message) ?></div><?php endif ?>
    <?php if ($errors = session()->getFlashdata('errors')): ?>
        <div class="form-alert" role="alert">
            <strong>Vérifiez les informations suivantes :</strong>
            <ul><?php foreach ($errors as $error): ?><li><?= esc($error) ?></li><?php endforeach ?></ul>
        </div>
    <?php endif ?>

    <section class="dashboard-panel parties-panel">
        <div class="panel-heading">
            <div>
                <p class="eyebrow">Annuaire du dossier</p>
                <h2>Personnes et organisations</h2>
            </div>
            <span class="count-badge"><?= esc((string) count($parties)) ?></span>
        </div>

        <?php if ($parties === []): ?>
            <div class="inline-empty"><p>Aucune partie n’est encore déclarée. Ajoutez une personne ou une organisation ci-dessous avant de la rattacher à un actif.</p></div>
        <?php else: ?>
            <div class="party-list">
                <?php foreach ($parties as $partie): ?>
                    <article class="party-card">
                        <span class="party-card__avatar" aria-hidden="true"><?= esc(mb_strtoupper(mb_substr($partie['nom'], 0, 1))) ?></span>
                        <span class="party-card__identity">
                            <strong><?= esc(trim(($partie['prenom'] ?? '') . ' ' . $partie['nom'])) ?></strong>
                            <small><?= $partie['type_partie'] === 'morale' ? 'Organisation' : 'Personne physique' ?></small>
                        </span>
                        <?php if (! empty($partie['email'])): ?><span class="party-card__contact"><?= esc($partie['email']) ?></span><?php endif ?>
                    </article>
                <?php endforeach ?>
            </div>
        <?php endif ?>
    </section>

    <section class="party-create-section">
        <div class="section-intro">
            <p class="eyebrow">Nouvelle entrée</p>
            <h2>Ajouter une partie</h2>
            <p>Les coordonnées sont facultatives. Utilisez uniquement des informations nécessaires à votre dossier.</p>
        </div>
        <form class="app-form party-create-form" action="<?= site_url("dossiers/{$dossierId}/parties") ?>" method="post">
            <?= csrf_field() ?>
            <label>Type de partie
                <select name="type_partie">
                    <option value="physique" <?= old('type_partie') === 'physique' ? 'selected' : '' ?>>Personne physique</option>
                    <option value="morale" <?= old('type_partie') === 'morale' ? 'selected' : '' ?>>Personne morale / organisation</option>
                </select>
            </label>
            <label>Nom / raison sociale <span class="required-mark">*</span><input name="nom" maxlength="190" required value="<?= esc(old('nom')) ?>" placeholder="Nom de la personne ou de l’organisation"></label>
            <label>Prénom <input name="prenom" maxlength="100" value="<?= esc(old('prenom')) ?>" placeholder="Pour une personne physique"></label>
            <label>E-mail <input type="email" name="email" maxlength="190" value="<?= esc(old('email')) ?>" placeholder="nom@exemple.mg"></label>
            <label>Téléphone <input name="telephone" maxlength="30" value="<?= esc(old('telephone')) ?>" placeholder="+261 …"></label>
            <label class="party-create-form__address">Adresse <input name="adresse" maxlength="255" value="<?= esc(old('adresse')) ?>" placeholder="Adresse (facultative)"></label>
            <div class="form-actions party-create-form__actions">
                <button class="button button--primary button--blue" type="submit">Ajouter à la liste <span aria-hidden="true">→</span></button>
            </div>
        </form>
    </section>

    <section class="parties-assets-section">
        <div class="section-intro">
            <p class="eyebrow">Liens de titularité</p>
            <h2>Rattacher les parties aux créations</h2>
            <p>Pour chaque actif, choisissez une partie, son rôle et son statut professionnel.</p>
        </div>

        <?php if ($actifs === []): ?>
            <div class="dashboard-panel inline-empty"><p>Ce dossier ne contient pas encore d’actif. Ajoutez d’abord une création au dossier pour pouvoir la rattacher à une partie.</p></div>
        <?php elseif ($parties === []): ?>
            <div class="dashboard-panel inline-empty"><p>Ajoutez d’abord au moins une partie pour pouvoir enregistrer les liens de titularité.</p></div>
        <?php else: ?>
            <div class="asset-party-grid">
                <?php foreach ($actifs as $actif): ?>
                    <article class="asset-party-card">
                        <header class="asset-party-card__header">
                            <span class="dossier-tool__icon" aria-hidden="true">A</span>
                            <div><p class="eyebrow">Actif</p><h3><?= esc($actif['nom']) ?></h3></div>
                        </header>
                        <form class="app-form asset-party-form" action="<?= site_url("dossiers/{$dossierId}/actifs/{$actif['id']}/parties") ?>" method="post">
                            <?= csrf_field() ?>
                            <label>Partie
                                <select name="partie_id" required>
                                    <option value="">Sélectionner une partie</option>
                                    <?php foreach ($parties as $partie): ?>
                                        <option value="<?= esc($partie['id']) ?>"><?= esc(trim(($partie['prenom'] ?? '') . ' ' . $partie['nom'])) ?></option>
                                    <?php endforeach ?>
                                </select>
                            </label>
                            <label>Rôle dans la création
                                <select name="role_id" required>
                                    <option value="">Sélectionner un rôle</option>
                                    <?php foreach ($roles as $role): ?>
                                        <option value="<?= esc($role['id']) ?>"><?= esc($role['libelle']) ?></option>
                                    <?php endforeach ?>
                                </select>
                            </label>
                            <label>Statut professionnel
                                <select name="lien_emploi" required>
                                    <option value="inconnu">Inconnu</option><option value="salarie">Salarié</option>
                                    <option value="prestataire">Prestataire</option><option value="independant">Indépendant</option>
                                    <option value="collaboration">Collaboration</option><option value="aucun">Aucun lien</option>
                                </select>
                            </label>
                            <label>Observations <textarea name="observations" maxlength="5000" rows="2" placeholder="Précisions utiles (facultatif)"></textarea></label>
                            <button class="button button--primary button--blue" type="submit">Enregistrer le rattachement <span aria-hidden="true">→</span></button>
                        </form>
                    </article>
                <?php endforeach ?>
            </div>
        <?php endif ?>
    </section>
</section>
<?= $this->endSection() ?>
