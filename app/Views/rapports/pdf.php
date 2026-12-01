<!doctype html>
<html lang="fr">
<head>
    <meta charset="utf-8">
    <style>
        body { font-family: DejaVu Sans, sans-serif; font-size: 10pt; color: #172033; }
        h1, h2 { color: #14213d; }
        .warning { border-left: 3px solid #d97706; padding: 6px 10px; background: #fff7ed; }
        table { width: 100%; border-collapse: collapse; }
        th, td { border: 1px solid #cbd5e1; padding: 5px; text-align: left; }
        .muted { color: #475569; }
    </style>
</head>
<body>
    <h1>Rapport de diagnostic Lexora</h1>
    <p>Dossier <?= esc($dossier['reference']) ?> — <?= esc($dossier['nom']) ?></p>
    <p>Diagnostic <?= esc($diagnostic['reference']) ?>, version <?= esc($diagnostic['numero_version']) ?> · <?= esc($dateGeneration) ?></p>
    <h2>Statut</h2>
    <p>État du diagnostic : <?= esc($diagnostic['statut']) ?>. Mention de validation : <?= $validation !== null && $validation['decision'] === 'valide' ? 'validé par un juriste' : 'non validé par un juriste' ?>.</p>
    <p>Niveau global : <?= esc($diagnostic['niveau_risque_global']) ?>.</p>
    <p class="muted">Les niveaux de risque évalués sont faible, modéré, élevé et critique. « Non évalué » ou « À vérifier » ne constituent pas une conclusion.</p>

    <?php if ($avertissements !== []): ?>
        <h2>Avertissements</h2>
        <?php foreach ($avertissements as $avertissement): ?><p class="warning"><?= esc($avertissement) ?></p><?php endforeach ?>
    <?php endif ?>

    <h2>Règles et sources</h2>
    <?php if ($regles === []): ?><p>Aucune règle déclenchée ou indéterminée.</p><?php else: ?>
        <?php foreach ($regles as $regle): ?>
            <h3><?= esc($regle['code']) ?> — <?= esc($regle['intitule']) ?> (version <?= esc($regle['numero_version']) ?>)<?= $regle['actif_nom'] ? ' · ' . esc($regle['actif_nom']) : '' ?></h3>
            <p><?= esc($regle['resultat']) ?> — <?= esc($regle['justification']) ?></p>
            <?php if ($regle['sources'] === []): ?><p class="warning">Aucune source associée à cette version de règle.</p><?php else: ?>
                <ul><?php foreach ($regle['sources'] as $source): ?>
                    <li><?= esc($source['texte_intitule']) ?><?= $source['version_label'] ? ' (' . esc($source['version_label']) . ')' : '' ?> — article <?= esc($source['numero']) ?><?= $source['article_intitule'] ? ', ' . esc($source['article_intitule']) : '' ?> · vérification <?= esc($source['article_verification']) ?>/<?= esc($source['texte_verification']) ?> · vigueur <?= esc($source['statut_vigueur']) ?><?= $source['reference_jo'] ? ' · JO ' . esc($source['reference_jo']) : '' ?></li>
                <?php endforeach ?></ul>
            <?php endif ?>
        <?php endforeach ?>
    <?php endif ?>

    <h2>Risques</h2>
    <?php if ($risques === []): ?><p>Aucun risque enregistré.</p><?php else: ?>
        <table><thead><tr><th>Catégorie</th><th>Niveau</th><th>Probabilité</th><th>Impact</th><th>Motif</th></tr></thead><tbody>
        <?php foreach ($risques as $risque): ?><tr><td><?= esc($risque['type_risque']) ?></td><td><?= esc($risque['niveau']) ?></td><td><?= esc($risque['probabilite'] ?? '—') ?></td><td><?= esc($risque['impact'] ?? '—') ?></td><td><?= esc($risque['justification']) ?></td></tr><?php endforeach ?>
        </tbody></table>
    <?php endif ?>

    <h2>Recommandations</h2>
    <?php if ($recommandations === []): ?><p>Aucune recommandation enregistrée.</p><?php else: ?>
        <ul><?php foreach ($recommandations as $recommandation): ?><li><strong><?= esc($recommandation['priorite']) ?></strong> — <?= esc($recommandation['libelle']) ?><?= $recommandation['description'] ? ': ' . esc($recommandation['description']) : '' ?></li><?php endforeach ?></ul>
    <?php endif ?>

    <?php if ($manquants !== []): ?><h2>Informations manquantes</h2><ul><?php foreach ($manquants as $manquant): ?><li><?= esc($manquant['message'] ?? $manquant['nature']) ?></li><?php endforeach ?></ul><?php endif ?>
    <?php if ($validation !== null): ?><h2>Décision juridique</h2><p><?= esc($validation['decision']) ?> le <?= esc($validation['date_decision']) ?></p><?php if ($validation['observations']): ?><p><?= nl2br(esc($validation['observations'])) ?></p><?php endif ?><?php endif ?>
    <p class="muted">Généré automatiquement. Ce rapport ne remplace pas un avis juridique.</p>
</body>
</html>
