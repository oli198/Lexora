<?= $this->extend('layouts/main') ?>
<?= $this->section('content') ?>
<section class="page-section">
    <div class="page-heading"><div><p class="eyebrow">Votre activité</p><h1>Tableau de bord</h1><p>Les indicateurs ci-dessous ne concernent que vos dossiers.</p></div><a class="button button--primary" href="<?= site_url('dossiers/nouveau') ?>">Créer un dossier</a></div>
    <div class="dashboard-metrics">
        <article class="metric-card"><span>Dossiers</span><strong><?= esc((string) $dossierCount) ?></strong><a href="<?= site_url('dossiers') ?>">Voir mes dossiers →</a></article>
        <article class="metric-card"><span>Actifs déclarés</span><strong><?= esc((string) $assetCount) ?></strong><small>Dans vos dossiers actifs</small></article>
        <article class="metric-card"><span>Diagnostics en attente</span><strong><?= esc((string) $pendingDiagnostics) ?></strong><small>Générés ou en revue</small></article>
        <article class="metric-card"><span>Diagnostics validés</span><strong><?= esc((string) $validatedDiagnostics) ?></strong><small>Validés par un juriste</small></article>
        <article class="metric-card"><span>Actions à réaliser</span><strong><?= esc((string) $activeTasks) ?></strong><small>Dans les plans activés</small></article>
        <article class="metric-card<?= $overdueTasks > 0 ? ' metric-card--warning' : '' ?>"><span>Actions en retard</span><strong><?= esc((string) $overdueTasks) ?></strong><small>Échéance passée et non réalisée</small></article>
        <article class="metric-card"><span>Notifications importantes</span><strong><?= esc((string) $importantNotifications) ?></strong><a href="<?= site_url('notifications?etat=non_lues') ?>">Consulter →</a></article>
    </div>
    <section class="content-card">
        <div class="panel-heading"><div><p class="eyebrow">Vue consolidée</p><h2>Répartition des risques</h2></div></div>
        <?php if (! $hasRisks): ?><p>Aucun risque évalué dans vos diagnostics actuels.</p><?php else: ?>
            <div class="risk-metrics"><?php foreach (['faible' => 'Faible', 'modere' => 'Modéré', 'eleve' => 'Élevé', 'critique' => 'Critique', 'non_evalue' => 'Non évalué', 'a_verifier' => 'À vérifier'] as $key => $label): ?><div><span><?= esc($label) ?></span><strong><?= esc((string) $risks[$key]) ?></strong></div><?php endforeach ?></div>
        <?php endif ?>
    </section>
    <?php if ($dossierCount === 0): ?><div class="empty-state"><h2>Votre espace est prêt</h2><p>Aucun dossier n’est encore rattaché à votre compte. Créez-en un pour commencer.</p><a class="button button--primary" href="<?= site_url('dossiers/nouveau') ?>">Créer mon premier dossier</a></div><?php endif ?>
</section>
<?= $this->endSection() ?>
