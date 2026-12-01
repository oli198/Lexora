<?= $this->extend('layouts/main') ?>

<?= $this->section('content') ?>
<section class="dashboard">
    <div class="dashboard-hero">
        <div class="dashboard-hero__copy">
            <p class="eyebrow">Votre espace Lexora</p>
            <h1>Bonjour <?= esc($username) ?>,</h1>
            <p class="dashboard-hero__intro">Retrouvez ici vos dossiers de propriété intellectuelle et poursuivez leur préparation, étape par étape.</p>
            <div class="dashboard-hero__actions">
                <a class="button button--primary" href="<?= site_url('dossiers/nouveau') ?>">Créer un dossier <span aria-hidden="true">→</span></a>
                <a class="button button--quiet" href="<?= site_url('dossiers') ?>">Voir mes dossiers</a>
            </div>
        </div>
        <div class="dashboard-hero__art" aria-hidden="true">
            <div class="orbit orbit--one"></div>
            <div class="orbit orbit--two"></div>
            <div class="hero-document">
                <span class="hero-document__mark">L</span>
                <span class="hero-document__line hero-document__line--long"></span>
                <span class="hero-document__line"></span>
                <span class="hero-document__line hero-document__line--short"></span>
                <span class="hero-document__seal">✓</span>
            </div>
        </div>
    </div>

    <section class="dashboard-stats" aria-label="Résumé de votre activité">
        <article class="stat-card">
            <div class="stat-card__icon stat-card__icon--blue" aria-hidden="true">D</div>
            <div>
                <p class="stat-card__label">Mes dossiers</p>
                <p class="stat-card__value"><?= esc((string) $dossierCount) ?></p>
            </div>
            <a class="stat-card__link" href="<?= site_url('dossiers') ?>" aria-label="Consulter mes dossiers">→</a>
        </article>
        <article class="stat-card">
            <div class="stat-card__icon stat-card__icon--violet" aria-hidden="true">A</div>
            <div>
                <p class="stat-card__label">Actifs recensés</p>
                <p class="stat-card__value"><?= esc((string) $assetCount) ?></p>
            </div>
            <span class="stat-card__hint">dans mes dossiers</span>
        </article>
        <article class="stat-card stat-card--tip">
            <div class="stat-card__icon stat-card__icon--gold" aria-hidden="true">i</div>
            <div>
                <p class="stat-card__label">Conseil</p>
                <p class="stat-card__tip">Ajoutez vos créations et identifiez les personnes qui y ont contribué.</p>
            </div>
        </article>
    </section>

    <div class="dashboard-columns">
        <section class="dashboard-panel">
            <div class="panel-heading">
                <div>
                    <p class="eyebrow">Votre espace de travail</p>
                    <h2>Dossiers récents</h2>
                </div>
                <a class="text-link" href="<?= site_url('dossiers') ?>">Tout voir <span aria-hidden="true">→</span></a>
            </div>

            <?php if ($recentDossiers === []): ?>
                <div class="empty-state">
                    <div class="empty-state__icon" aria-hidden="true">+</div>
                    <h3>Votre espace commence ici</h3>
                    <p>Aucun dossier ne vous est encore rattaché. Créez-en un pour inventorier vos créations, leurs contributeurs et les justificatifs associés.</p>
                    <a class="button button--outline" href="<?= site_url('dossiers/nouveau') ?>">Créer mon premier dossier</a>
                    <?php if ($isAdmin): ?>
                        <p class="empty-state__note">Les dossiers de démonstration du compte utilisateur sont privés et ne s’affichent pas dans l’espace admin.</p>
                    <?php endif ?>
                </div>
            <?php else: ?>
                <div class="recent-list">
                    <?php foreach ($recentDossiers as $dossier): ?>
                        <a class="recent-item" href="<?= site_url('dossiers/' . $dossier['id']) ?>">
                            <span class="recent-item__icon" aria-hidden="true">D</span>
                            <span class="recent-item__main">
                                <span class="recent-item__name"><?= esc($dossier['nom']) ?></span>
                                <span class="recent-item__meta"><?= esc($dossier['reference']) ?> · <?= esc(date('d/m/Y', strtotime($dossier['created_at']))) ?></span>
                            </span>
                            <span class="status-pill"><?= esc(ucfirst(str_replace('_', ' ', $dossier['statut']))) ?></span>
                            <span class="recent-item__arrow" aria-hidden="true">→</span>
                        </a>
                    <?php endforeach ?>
                </div>
            <?php endif ?>
        </section>

        <aside class="dashboard-side">
            <section class="dashboard-panel">
                <div class="panel-heading panel-heading--compact">
                    <div>
                        <p class="eyebrow">Pour bien démarrer</p>
                        <h2>Les prochaines étapes</h2>
                    </div>
                </div>
                <ol class="step-list">
                    <li class="step-list__item">
                        <span class="step-list__number">1</span>
                        <span><strong>Créez un dossier</strong><small>Décrivez votre projet et ses objectifs.</small></span>
                    </li>
                    <li class="step-list__item">
                        <span class="step-list__number">2</span>
                        <span><strong>Recensez les créations</strong><small>Marque, logiciel, œuvre, contenu…</small></span>
                    </li>
                    <li class="step-list__item">
                        <span class="step-list__number">3</span>
                        <span><strong>Documentez les contributions</strong><small>Ajoutez les créateurs et les preuves disponibles.</small></span>
                    </li>
                </ol>
                <a class="guide-link" href="<?= site_url('consentements/textes') ?>">
                    <span class="guide-link__icon" aria-hidden="true">↗</span>
                    <span><strong>Avant de commencer</strong><small>Consultez les textes et informations utiles.</small></span>
                    <span aria-hidden="true">→</span>
                </a>
            </section>
        </aside>
    </div>
</section>
<?= $this->endSection() ?>
