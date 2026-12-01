<?= $this->extend('layouts/main') ?>
<?= $this->section('content') ?>
<section class="page-section">
    <a class="back-link" href="<?= site_url('bibliotheque') ?>">← Retour à la bibliothèque</a>
    <p class="eyebrow"><?= esc($text['code']) ?> · <?= esc($text['juridiction']) ?></p>
    <h1><?= esc($text['intitule']) ?></h1>
    <div class="resource-card__meta"><span><?= $text['statut_vigueur'] === 'en_vigueur' ? '✓ ' : '⚠ ' ?>Vigueur : <?= esc(str_replace('_', ' ', $text['statut_vigueur'])) ?></span><span><?= $text['statut_verification'] === 'verifie' ? '✓ ' : '⚠ ' ?>Vérification : <?= esc(str_replace('_', ' ', $text['statut_verification'])) ?></span><span>◷ Date de consultation : <?= esc($text['date_consultation'] ?: 'Non renseignée') ?></span></div>
    <?php if ($text['statut_vigueur'] === 'a_confirmer' || $text['statut_verification'] !== 'verifie'): ?><p class="alert alert--warning">⚠ Statut ou contenu à confirmer. Le résumé ne remplace pas le texte officiel.</p><?php endif ?>
    <?php if ($text['url_officielle']): ?><p><a class="text-link" href="<?= esc($text['url_officielle'], 'attr') ?>" target="_blank" rel="noopener noreferrer">Consulter la source officielle ↗</a></p><?php endif ?>
    <?php if ($text['notes']): ?><div class="content-card"><h2>Notes</h2><p><?= esc($text['notes']) ?></p></div><?php endif ?>
    <h2>Articles</h2>
    <?php if ($articles === []): ?><p>Aucun article référencé.</p><?php else: ?>
        <?php foreach ($articles as $article): ?>
            <article class="resource-card"><div class="resource-card__head"><h3>Article <?= esc($article['numero']) ?><?= $article['intitule'] ? ' — ' . esc($article['intitule']) : '' ?></h3><span><?= $article['statut_verification'] === 'verifie' ? '✓ ' : '⚠ ' ?><?= esc(str_replace('_', ' ', $article['statut_verification'])) ?></span></div><?php if ($article['resume']): ?><p><?= esc($article['resume']) ?></p><?php endif ?><p class="resource-card__meta">Consulté le : <?= esc($article['date_consultation'] ?: 'Non renseignée') ?><?php if ($article['mots_cles']): ?> · Mots-clés : <?= esc($article['mots_cles']) ?><?php endif ?></p><?php if ($article['statut_verification'] !== 'verifie'): ?><p class="alert alert--warning">⚠ Article non vérifié intégralement : consultez le texte officiel.</p><?php endif ?></article>
        <?php endforeach ?>
    <?php endif ?>
    <h2>Durées de protection sourcées</h2>
    <?php if ($durations === []): ?><p>Aucune durée de protection référencée pour ce texte.</p><?php else: ?>
        <div class="table-wrap"><table><thead><tr><th>Protection</th><th>Catégorie</th><th>Durée</th><th>Point de départ</th><th>Renouvelable</th><th>Article source</th></tr></thead><tbody><?php foreach ($durations as $duration): ?><tr><td><?= esc($duration['type_protection']) ?></td><td><?= esc($duration['categorie'] ?: 'Toutes') ?></td><td><?= esc($duration['duree_annees'] === null ? 'Non renseignée' : $duration['duree_annees'] . ' ans') ?></td><td><?= esc(str_replace('_', ' ', $duration['point_depart'])) ?></td><td><?= $duration['renouvelable'] ? 'Oui' : 'Non' ?></td><td><?= esc($duration['article_numero']) ?></td></tr><?php endforeach ?></tbody></table></div>
    <?php endif ?>
</section>
<?= $this->endSection() ?>
