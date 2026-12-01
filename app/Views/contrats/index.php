<?= $this->extend('layouts/main') ?>

<?= $this->section('content') ?>
<h1>Contrats</h1>
<a class="back-link" href="<?= site_url("dossiers/{$dossierId}/documents") ?>"><span aria-hidden="true">←</span> Retour aux documents</a>
<?php if ($message = session()->getFlashdata('error')): ?><p role="alert"><?= esc($message) ?></p><?php endif ?>
<?php if ($message = session()->getFlashdata('success')): ?><p><?= esc($message) ?></p><?php endif ?>
<h2>Manquants possibles</h2>
<?php if ($manquants === []): ?><p>Aucun lien salarié/prestataire sans contrat n’a été détecté.</p><?php else: ?>
    <ul><?php foreach ($manquants as $manquant): ?><li><?= esc($manquant['partie_nom']) ?> — <?= esc($manquant['actif_nom']) ?> : contrat à vérifier</li><?php endforeach ?></ul>
<?php endif ?>
<h2>Échéances dans les 30 jours ou dépassées</h2>
<?php if ($aEcheance === []): ?><p>Aucun contrat proche de son échéance.</p><?php else: ?><ul><?php foreach ($aEcheance as $contrat): ?><li><?= esc($contrat['intitule']) ?> — <?= esc($contrat['date_fin']) ?> (<?= esc($contrat['statut']) ?>)</li><?php endforeach ?></ul><?php endif ?>
<h2>Contrats enregistrés</h2>
<ul><?php foreach ($contrats as $contrat): ?><li><?= esc($contrat['intitule']) ?> — <?= esc($contrat['type_contrat']) ?> — <?= esc($contrat['statut']) ?></li><?php endforeach ?></ul>
<h2>Ajouter un contrat</h2>
<form action="<?= site_url("dossiers/{$dossierId}/contrats") ?>" method="post">
    <?= csrf_field() ?>
    <label>Intitulé <input name="intitule" maxlength="190" required></label>
    <label>Type
        <select name="type_contrat">
            <option value="cession">Cession</option><option value="licence">Licence</option>
            <option value="autorisation_exploitation">Autorisation d’exploitation</option>
            <option value="prestation">Prestation</option><option value="travail">Travail</option>
            <option value="licence_informatique">Licence informatique</option>
            <option value="commande_publicite">Commande publicitaire</option><option value="autre">Autre</option>
        </select>
    </label>
    <label>Date de signature <input type="date" name="date_signature"></label>
    <label>Début <input type="date" name="date_debut"></label>
    <label>Fin <input type="date" name="date_fin"></label>
    <label>Territoire <input name="territoire" maxlength="190"></label>
    <label>Document <select name="document_id"><option value="">Aucun</option><?php foreach ($documents as $document): ?><option value="<?= esc($document['id']) ?>"><?= esc($document['titre']) ?></option><?php endforeach ?></select></label>
    <label>Partie liée <select name="partie_id"><option value="">Aucune</option><?php foreach ($parties as $partie): ?><option value="<?= esc($partie['id']) ?>"><?= esc(trim(($partie['prenom'] ?? '') . ' ' . $partie['nom'])) ?></option><?php endforeach ?></select></label>
    <label>Actif lié <select name="actif_id"><option value="">Aucun</option><?php foreach ($actifs as $actif): ?><option value="<?= esc($actif['id']) ?>"><?= esc($actif['nom']) ?></option><?php endforeach ?></select></label>
    <label><input type="checkbox" name="reconduction_tacite" value="1"> Reconduction tacite</label>
    <label><input type="checkbox" name="forme_ecrite" value="1"> Forme écrite</label>
    <label><input type="checkbox" name="signe" value="1"> Signé</label>
    <label><input type="checkbox" name="transcrit_organisme" value="1"> Transcrit auprès de l’organisme</label>
    <button type="submit">Enregistrer</button>
</form>
<?= $this->endSection() ?>
