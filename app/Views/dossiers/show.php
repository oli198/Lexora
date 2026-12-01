<?= $this->extend('layouts/main') ?>

<?= $this->section('content') ?>
<section class="app-page">
    <a class="back-link" href="<?= site_url('dossiers') ?>"><span aria-hidden="true">←</span> Retour à mes dossiers</a>
    <header class="dossier-hero">
        <div>
            <p class="eyebrow">Fiche dossier <span class="dossier-reference"><?= esc($dossier['reference']) ?></span></p>
            <h1><?= esc($dossier['nom']) ?></h1>
            <p class="dossier-hero__description"><?= nl2br(esc($dossier['description'] ?: 'Aucune description renseignée.')) ?></p>
        </div>
        <span class="status-pill status-pill--large"><?= esc(ucfirst(str_replace('_', ' ', $dossier['statut']))) ?></span>
    </header>

    <nav class="dossier-tools" aria-label="Outils du dossier">
        <a href="<?= site_url("dossiers/{$dossier['id']}/parties") ?>"><span class="dossier-tool__icon">P</span><span><strong>Parties et titularité</strong><small>Contributeurs et rôles</small></span><span class="dossier-tool__arrow">→</span></a>
        <a href="<?= site_url("dossiers/{$dossier['id']}/consentements") ?>"><span class="dossier-tool__icon">C</span><span><strong>Consentements</strong><small>Préférences de partage</small></span><span class="dossier-tool__arrow">→</span></a>
        <a href="<?= site_url("dossiers/{$dossier['id']}/completude") ?>"><span class="dossier-tool__icon">✓</span><span><strong>Complétude</strong><small>Informations à vérifier</small></span><span class="dossier-tool__arrow">→</span></a>
        <a href="<?= site_url("dossiers/{$dossier['id']}/diagnostics") ?>"><span class="dossier-tool__icon">R</span><span><strong>Diagnostics</strong><small>Analyses disponibles</small></span><span class="dossier-tool__arrow">→</span></a>
        <a href="<?= site_url("dossiers/{$dossier['id']}/echeances") ?>"><span class="dossier-tool__icon">É</span><span><strong>Échéances</strong><small>Dates à ne pas manquer</small></span><span class="dossier-tool__arrow">→</span></a>
        <a href="<?= site_url("dossiers/{$dossier['id']}/documents") ?>"><span class="dossier-tool__icon">D</span><span><strong>Documents et licences</strong><small>Pièces et logiciels</small></span><span class="dossier-tool__arrow">→</span></a>
    </nav>

    <div class="dossier-content-grid">
        <section class="dashboard-panel">
            <div class="panel-heading">
                <div><p class="eyebrow">Inventaire</p><h2>Actifs du dossier</h2></div>
                <span class="count-badge"><?= esc((string) count($actifs)) ?></span>
            </div>
            <?php if ($actifs === []): ?>
                <div class="inline-empty"><p>Aucun actif déclaré. Ajoutez une création pour commencer son suivi.</p></div>
            <?php else: ?>
                <div class="recent-list">
                    <?php foreach ($actifs as $actif): ?>
                        <div class="recent-item">
                            <span class="recent-item__icon" aria-hidden="true">A</span>
                            <span class="recent-item__main">
                                <span class="recent-item__name"><?= esc($actif['nom']) ?></span>
                                <span class="recent-item__meta"><?= esc(ucfirst(str_replace('_', ' ', $actif['statut_publication']))) ?></span>
                            </span>
                            <a class="button button--secondary button--small" href="<?= site_url("dossiers/{$dossier['id']}/actifs/{$actif['id']}/questionnaire") ?>">Questionnaire</a>
                        </div>
                    <?php endforeach ?>
                </div>
            <?php endif ?>
        </section>

        <section class="dashboard-panel">
            <div class="panel-heading">
                <div><p class="eyebrow">Nouvel élément</p><h2>Déclarer un actif</h2></div>
            </div>
            <?php if ($errors = session()->getFlashdata('errors')): ?>
                <div class="form-alert" role="alert"><ul><?php foreach ($errors as $error): ?><li><?= esc($error) ?></li><?php endforeach ?></ul></div>
            <?php endif ?>
            <form class="app-form" action="<?= site_url("dossiers/{$dossier['id']}/actifs") ?>" method="post">
                <?= csrf_field() ?>
                <label>Nom <span class="required-mark">*</span><input name="nom" maxlength="190" required value="<?= esc(old('nom')) ?>" placeholder="Nom de la création"></label>
                <label>Catégorie <span class="required-mark">*</span>
                    <select name="categorie_id" required>
                        <option value="">Choisir une catégorie</option>
                        <?php foreach ($categories as $categorie): ?>
                            <option value="<?= esc($categorie['id']) ?>"><?= esc($categorie['libelle']) ?></option>
                        <?php endforeach ?>
                    </select>
                </label>
                <label>Description <textarea name="description" maxlength="10000" rows="4" placeholder="Décrivez brièvement cet actif."><?= esc(old('description')) ?></textarea></label>
                <button class="button button--primary button--blue" type="submit">Ajouter l’actif <span aria-hidden="true">→</span></button>
            </form>
        </section>
    </div>
</section>
<?= $this->endSection() ?>
