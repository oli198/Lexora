<?= $this->extend('layouts/main') ?>

<?= $this->section('content') ?>
<h1>Diagnostic <?= esc($diagnostic['reference']) ?></h1>
<a class="back-link" href="<?= site_url("dossiers/{$dossierId}") ?>"><span aria-hidden="true">←</span> Retour au dossier</a>
<p>Version <?= esc($diagnostic['numero_version']) ?> — <?= esc($diagnostic['niveau_risque_global']) ?> — <?= esc($diagnostic['statut']) ?></p>
<p>Généré le <?= esc($diagnostic['date_generation']) ?> · Moteur <?= esc($diagnostic['version_moteur']) ?></p>
<h2>Motifs de revue</h2>
<?php if ($motifs === []): ?><p>Aucun motif enregistré.</p><?php else: ?><ul><?php foreach ($motifs as $motif): ?><li><?= esc($motif['motif']) ?></li><?php endforeach ?></ul><?php endif ?>
<h2>Règles et sources</h2>
<?php if ($regles === []): ?>
    <p>Aucune règle n’a été déclenchée ou évaluée comme indéterminée.</p>
<?php else: ?>
    <?php foreach ($regles as $regle): ?>
        <article class="card">
            <h3><?= esc($regle['code']) ?> — <?= esc($regle['intitule']) ?> (version <?= esc($regle['numero_version']) ?>)<?= $regle['actif_nom'] ? ' · ' . esc($regle['actif_nom']) : '' ?></h3>
            <p>Résultat : <?= esc($regle['resultat']) ?>. <?= esc($regle['justification']) ?></p>
            <?php if ($regle['sources'] === []): ?>
                <p class="form-error">Aucune source associée à cette version de règle.</p>
            <?php else: ?>
                <ul>
                    <?php foreach ($regle['sources'] as $source): ?>
                        <li>
                            <?= esc($source['texte_intitule']) ?> — article <?= esc($source['numero']) ?>
                            <?php if ($source['article_intitule']): ?>, <?= esc($source['article_intitule']) ?><?php endif ?>
                            · vérification <?= esc($source['article_verification']) ?>/<?= esc($source['texte_verification']) ?>
                            · vigueur <?= esc($source['statut_vigueur']) ?>
                            <?php if ($source['version_label']): ?> · version du texte <?= esc($source['version_label']) ?><?php endif ?>
                            <?php if ($source['url_officielle'] && filter_var($source['url_officielle'], FILTER_VALIDATE_URL) && in_array(strtolower((string) parse_url($source['url_officielle'], PHP_URL_SCHEME)), ['http', 'https'], true)): ?> · <a href="<?= esc($source['url_officielle']) ?>" rel="noopener noreferrer"><?= esc($source['reference_jo'] ?: 'Source officielle') ?></a><?php endif ?>
                        </li>
                    <?php endforeach ?>
                </ul>
            <?php endif ?>
        </article>
    <?php endforeach ?>
<?php endif ?>
<h2>Risques</h2>
<?php if ($risques === []): ?><p>Aucun risque enregistré.</p><?php else: ?><ul><?php foreach ($risques as $risque): ?><li><?= esc($risque['type_risque']) ?><?= $risque['actif_nom'] ? ' · ' . esc($risque['actif_nom']) : '' ?> — <?= esc($risque['niveau']) ?> (<?= esc($risque['score'] ?? 'non coté') ?>) — <?= esc($risque['justification']) ?></li><?php endforeach ?></ul><?php endif ?>
<h2>Recommandations</h2>
<?php if ($recommandations === []): ?><p>Aucune recommandation enregistrée.</p><?php else: ?><ul><?php foreach ($recommandations as $recommandation): ?><li><?= esc($recommandation['priorite']) ?> — <?= esc($recommandation['libelle']) ?></li><?php endforeach ?></ul><?php endif ?>
<h2>Informations manquantes</h2>
<?php if ($manquants === []): ?><p>Aucune information manquante enregistrée.</p><?php else: ?><ul><?php foreach ($manquants as $manquant): ?><li><?= esc($manquant['message'] ?? $manquant['nature']) ?></li><?php endforeach ?></ul><?php endif ?>
<?php if ($message = session()->getFlashdata('success')): ?><p><?= esc($message) ?></p><?php endif ?>
<h2>Rapports PDF</h2>
<p><a href="<?= site_url("dossiers/{$dossierId}/diagnostics/{$diagnostic['id']}/suivi") ?>">Plan d’action et suivi</a></p>
<form action="<?= site_url("dossiers/{$dossierId}/diagnostics/{$diagnostic['id']}/revue") ?>" method="post">
    <?= csrf_field() ?><button type="submit">Demander une revue juridique</button>
</form>
<form action="<?= site_url("dossiers/{$dossierId}/diagnostics/{$diagnostic['id']}/rapports") ?>" method="post">
    <?= csrf_field() ?><button type="submit">Générer le rapport PDF</button>
</form>
<?php if ($rapports !== []): ?><ul><?php foreach ($rapports as $rapport): ?><li><a href="<?= site_url('rapports/' . $rapport['id'] . '/telecharger') ?>"><?= esc($rapport['reference']) ?> — version <?= esc($rapport['numero_version']) ?> — <?= esc($rapport['mention_validation']) ?></a></li><?php endforeach ?></ul><?php endif ?>
<?= $this->endSection() ?>
