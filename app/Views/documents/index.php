<?= $this->extend('layouts/main') ?>

<?= $this->section('content') ?>
<h1>Documents, contrats et licences</h1>
<a class="back-link" href="<?= site_url("dossiers/{$dossierId}") ?>"><span aria-hidden="true">←</span> Retour au dossier</a>
<p><a href="<?= site_url("dossiers/{$dossierId}/contrats") ?>">Gérer les contrats et échéances</a></p>
<?php if ($message = session()->getFlashdata('error')): ?><p role="alert"><?= esc($message) ?></p><?php endif ?>
<?php if ($message = session()->getFlashdata('success')): ?><p><?= esc($message) ?></p><?php endif ?>
<h2>Documents</h2>
<ul><?php foreach ($documents as $document): ?><li><a href="<?= site_url('documents/' . $document['id'] . '/telecharger') ?>"><?= esc($document['titre']) ?></a> — <?= esc($document['type_mime']) ?> — <?= esc($document['taille_octets']) ?> octets</li><?php endforeach ?></ul>
<h3>Téléverser un document (100 Mo maximum)</h3>
<form action="<?= site_url("dossiers/{$dossierId}/documents") ?>" method="post" enctype="multipart/form-data">
    <?= csrf_field() ?>
    <label>Titre <input name="titre" maxlength="190" required></label>
    <label>Type <select name="type_document_id" required><?php foreach ($types as $type): ?><option value="<?= esc($type['id']) ?>"><?= esc($type['libelle']) ?></option><?php endforeach ?></select></label>
    <label>Actif lié <select name="actif_id"><option value="">Aucun</option><?php foreach ($actifs as $actif): ?><option value="<?= esc($actif['id']) ?>"><?= esc($actif['nom']) ?></option><?php endforeach ?></select></label>
    <label>Fichier <input type="file" name="document" required></label>
    <button type="submit">Téléverser</button>
</form>
<h2>Dépendances logicielles</h2>
<ul><?php foreach ($dependances as $dependance): ?><li><?= esc($dependance['nom_composant']) ?> <?= esc($dependance['version'] ?? '') ?> — licence <?= esc($dependance['licence'] ?? 'inconnue') ?> — <?= esc($dependance['origine']) ?></li><?php endforeach ?></ul>
<form action="<?= site_url("dossiers/{$dossierId}/dependances") ?>" method="post">
    <?= csrf_field() ?>
    <label>Actif <select name="actif_id" required><?php foreach ($actifs as $actif): ?><option value="<?= esc($actif['id']) ?>"><?= esc($actif['nom']) ?></option><?php endforeach ?></select></label>
    <label>Composant <input name="nom_composant" maxlength="190" required></label>
    <label>Version <input name="version" maxlength="80"></label>
    <label>Licence <input name="licence" maxlength="120"></label>
    <label>Origine <select name="origine"><option value="inconnue">Inconnue</option><option value="directe">Directe</option><option value="transitive">Transitive</option></select></label>
    <label>URL source <input type="url" name="url_source" maxlength="500"></label>
    <label>Document justificatif <select name="document_id"><option value="">Aucun</option><?php foreach ($documents as $document): ?><option value="<?= esc($document['id']) ?>"><?= esc($document['titre']) ?></option><?php endforeach ?></select></label>
    <button type="submit">Ajouter la dépendance</button>
</form>
<?= $this->endSection() ?>
