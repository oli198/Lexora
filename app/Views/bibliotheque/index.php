<?= $this->extend('layouts/main') ?>
<?= $this->section('content') ?>
<section class="page-section">
    <a class="back-link" href="<?= site_url('/') ?>">← Retour au tableau de bord</a>
    <div class="page-heading"><div><p class="eyebrow">Ressources documentaires</p><h1>Bibliothèque juridique</h1><p>Textes, articles et références consultables. Les informations signalées doivent être vérifiées auprès des sources officielles.</p></div><a class="button button--outline" href="<?= site_url('bibliotheque/glossaire') ?>">Ouvrir le glossaire</a></div>
    <form method="get" action="<?= site_url('bibliotheque') ?>" class="filter-form">
        <label>Recherche <input name="q" value="<?= esc($search) ?>" placeholder="Intitulé, résumé ou mot-clé"></label>
        <label>Domaine <select name="domaine"><option value="">Tous</option><?php foreach (['propriete_industrielle' => 'Propriété industrielle', 'droit_auteur' => 'Droit d’auteur', 'droits_voisins' => 'Droits voisins', 'institutionnel' => 'Institutionnel', 'international' => 'International'] as $value => $label): ?><option value="<?= esc($value) ?>" <?= $domain === $value ? 'selected' : '' ?>><?= esc($label) ?></option><?php endforeach ?></select></label>
        <label>Vigueur <select name="vigueur"><option value="">Tous</option><?php foreach (['en_vigueur' => 'En vigueur', 'a_confirmer' => 'À confirmer', 'abroge' => 'Abrogé', 'projet' => 'Projet'] as $value => $label): ?><option value="<?= esc($value) ?>" <?= $force === $value ? 'selected' : '' ?>><?= esc($label) ?></option><?php endforeach ?></select></label>
        <label>Vérification <select name="verification"><option value="">Tous</option><?php foreach (['verifie' => 'Vérifié', 'partiel' => 'Partiellement vérifié', 'non_verifie' => 'Non vérifié'] as $value => $label): ?><option value="<?= esc($value) ?>" <?= $verification === $value ? 'selected' : '' ?>><?= esc($label) ?></option><?php endforeach ?></select></label>
        <button class="button button--primary" type="submit">Filtrer</button>
    </form>
    <?php if ($texts === []): ?><div class="empty-state"><h2>Aucun texte trouvé</h2><p>Essayez de modifier les filtres ou la recherche.</p></div><?php else: ?>
        <div class="resource-list">
            <?php foreach ($texts as $text):
                $needsWarning = $text['statut_vigueur'] === 'a_confirmer' || in_array($text['statut_verification'], ['partiel', 'non_verifie'], true);
                $labels = ['en_vigueur' => 'En vigueur', 'a_confirmer' => 'À confirmer', 'abroge' => 'Abrogé', 'projet' => 'Projet'];
                $checks = ['verifie' => 'Vérifié', 'partiel' => 'Partiellement vérifié', 'non_verifie' => 'Non vérifié'];
            ?>
                <article class="resource-card">
                    <div class="resource-card__head"><div><p class="eyebrow"><?= esc(str_replace('_', ' ', $text['domaine'])) ?> · <?= esc($text['juridiction']) ?></p><h2><a href="<?= site_url('bibliotheque/texte/' . $text['id']) ?>"><?= esc($text['intitule']) ?></a></h2></div><span class="status-pill"><?= $text['statut_vigueur'] === 'en_vigueur' ? '✓ ' : '⚠ ' ?><?= esc($labels[$text['statut_vigueur']] ?? $text['statut_vigueur']) ?></span></div>
                    <p><?= esc($text['notes'] ?: 'Aucun résumé disponible.') ?></p>
                    <div class="resource-card__meta"><span><?= $text['statut_verification'] === 'verifie' ? '✓ ' : '⚠ ' ?><?= esc($checks[$text['statut_verification']] ?? $text['statut_verification']) ?></span><span>◷ Consulté le : <?= esc($text['date_consultation'] ?: 'Non renseignée') ?></span><?php if ($text['url_officielle']): ?><a href="<?= esc($text['url_officielle'], 'attr') ?>" target="_blank" rel="noopener noreferrer">Source officielle ↗</a><?php endif ?></div>
                    <?php if ($needsWarning): ?><p class="alert alert--warning">⚠ Statut à confirmer ou vérification incomplète. Le résumé ne remplace pas le texte officiel.</p><?php endif ?>
                </article>
            <?php endforeach ?>
        </div>
        <?php $pages = (int) ceil($total / $perPage); if ($pages > 1): ?><nav class="pagination" aria-label="Pagination"><?php for ($p = 1; $p <= $pages; $p++): ?><a href="<?= site_url('bibliotheque?' . http_build_query(['q' => $search, 'domaine' => $domain, 'vigueur' => $force, 'verification' => $verification, 'page' => $p])) ?>"<?= $p === $page ? ' aria-current="page"' : '' ?>><?= $p ?></a><?php endfor ?></nav><?php endif ?>
    <?php endif ?>
</section>
<?= $this->endSection() ?>
