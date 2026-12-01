<?= $this->extend('layouts/main') ?>

<?= $this->section('content') ?>
<?php $activePage = 'limites'; ?>
<?= $this->include('pages/_navigation') ?>
<article class="info-page">
    <p class="eyebrow">À lire avant d’utiliser une analyse</p>
    <h1>Limites</h1>
    <p>LEXORA est un outil d’aide à l’analyse. Il ne remplace pas une consultation juridique personnalisée et ne constitue pas un avis juridique.</p>
    <ul class="limits-list">
        <li><strong>Aucun dépôt officiel :</strong> LEXORA ne dépose pas de demande et n’accomplit aucune formalité auprès d’un organisme.</li>
        <li><strong>La revue n’est pas un enregistrement :</strong> la validation par un juriste dans LEXORA ne vaut pas enregistrement auprès de l’OMAPI ou de l’OMDA.</li>
        <li><strong>Aucune garantie de résultat :</strong> une analyse ne garantit ni la disponibilité d’une marque ni la brevetabilité d’une invention.</li>
        <li><strong>Les éléments fournis doivent être vérifiés :</strong> une preuve versée dans le dossier n’est pas automatiquement probante ou authentifiée.</li>
        <li><strong>La recherche d’antériorité reste à faire :</strong> elle doit être effectuée manuellement auprès des sources et registres pertinents.</li>
        <li><strong>La qualité du résultat dépend des informations saisies :</strong> une information absente, inexacte ou non vérifiée peut limiter l’analyse.</li>
    </ul>
    <p>En cas de doute ou d’enjeu juridique, demandez conseil à un professionnel qualifié et vérifiez les démarches auprès de l’organisme compétent.</p>
</article>
<?= $this->endSection() ?>
