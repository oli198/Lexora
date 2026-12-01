<?= $this->extend('layouts/main') ?>

<?= $this->section('content') ?>
<?php $activePage = 'aide'; ?>
<?= $this->include('pages/_navigation') ?>
<article class="info-page">
    <p class="eyebrow">Votre parcours en cinq étapes</p>
    <h1>Aide</h1>
    <ol class="journey-list">
        <li>
            <h2>Créer un dossier</h2>
            <p>Donnez un nom au dossier, décrivez le contexte et indiquez les personnes concernées.</p>
        </li>
        <li>
            <h2>Décrire les actifs</h2>
            <p>Ajoutez les créations, marques, inventions ou autres actifs à examiner. Déclarez les personnes qui y ont contribué et rassemblez les éléments utiles.</p>
        </li>
        <li>
            <h2>Répondre aux questions</h2>
            <p>Complétez le questionnaire pour chaque actif. Si vous ne connaissez pas une réponse, indiquez-le ; les informations manquantes peuvent empêcher l’analyse de commencer.</p>
        </li>
        <li>
            <h2>Consulter l’analyse et demander une revue</h2>
            <p>Lorsque le dossier est prêt et que l’analyse est disponible, examinez les constats et recommandations. Vous pouvez demander une revue juridique si cette option est proposée et donner le consentement au partage requis.</p>
        </li>
        <li>
            <h2>Agir et tenir le dossier à jour</h2>
            <p>Suivez les actions et échéances, ajoutez les nouvelles informations et réévaluez le dossier lorsque les faits changent.</p>
        </li>
    </ol>
    <p class="info-callout">Pour comprendre la portée des résultats, consultez aussi <a href="<?= site_url('limites') ?>">Limites</a>.</p>
</article>
<?= $this->endSection() ?>
