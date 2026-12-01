<?= $this->extend('layouts/main') ?>

<?= $this->section('content') ?>
<?php $activePage = 'a-propos'; ?>
<?= $this->include('pages/_navigation') ?>
<article class="info-page">
    <p class="eyebrow">Comprendre LEXORA</p>
    <h1>À propos</h1>
    <p>LEXORA aide à organiser les informations relatives à la propriété intellectuelle d’un projet. L’espace couvre notamment la propriété industrielle, le droit d’auteur et les droits voisins.</p>
    <p>Il permet de décrire des actifs, de rassembler les informations et documents disponibles, puis de préparer une analyse et son suivi. Selon les informations fournies, le parcours peut aussi permettre de solliciter une revue par un juriste.</p>
    <h2>Organismes de référence</h2>
    <p>L’OMAPI, l’OMDA et l’OMPI sont présentés comme des organismes de référence pour s’orienter dans les démarches de propriété intellectuelle. Ils ne sont pas connectés à LEXORA : l’application n’échange pas de données avec eux et n’effectue aucune démarche auprès de ces organismes.</p>
    <p class="info-callout">LEXORA est un outil d’aide à l’analyse. Consultez la page <a href="<?= site_url('limites') ?>">Limites</a> pour comprendre ce qu’il ne fait pas.</p>
</article>
<?= $this->endSection() ?>
