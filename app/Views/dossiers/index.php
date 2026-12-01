<?= $this->extend('layouts/main') ?>

<?= $this->section('content') ?>
<section class="app-page">
    <a class="back-link" href="<?= site_url('/') ?>"><span aria-hidden="true">←</span> Retour au tableau de bord</a>
    <div class="page-heading">
        <div>
            <p class="eyebrow">Votre espace de travail</p>
            <h1>Mes dossiers</h1>
            <p class="page-intro">Retrouvez et organisez vos projets de propriété intellectuelle.</p>
        </div>
        <a class="button button--primary button--blue" href="<?= site_url('dossiers/nouveau') ?>"><span aria-hidden="true">＋</span> Créer un dossier</a>
    </div>

    <?php if ($dossiers === []): ?>
        <section class="dashboard-panel empty-state">
            <div class="empty-state__icon" aria-hidden="true">D</div>
            <h2>Aucun dossier pour le moment</h2>
            <p>Créez un dossier pour commencer à recenser vos créations, leurs contributeurs et les preuves disponibles.</p>
            <a class="button button--primary button--blue" href="<?= site_url('dossiers/nouveau') ?>">Créer mon premier dossier</a>
        </section>
    <?php else: ?>
        <div class="dossier-grid">
            <?php foreach ($dossiers as $dossier): ?>
                <a class="dossier-card" href="<?= site_url('dossiers/' . $dossier['id']) ?>">
                    <span class="dossier-card__icon" aria-hidden="true">D</span>
                    <span class="dossier-card__content">
                        <span class="dossier-card__title"><?= esc($dossier['nom']) ?></span>
                        <span class="dossier-card__reference"><?= esc($dossier['reference']) ?></span>
                    </span>
                    <span class="status-pill"><?= esc(ucfirst(str_replace('_', ' ', $dossier['statut']))) ?></span>
                    <span class="dossier-card__arrow" aria-hidden="true">→</span>
                </a>
            <?php endforeach ?>
        </div>
    <?php endif ?>
</section>
<?= $this->endSection() ?>
