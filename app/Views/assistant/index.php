<?= $this->extend('layouts/main') ?>

<?= $this->section('content') ?>
<h1>Assistant Lexora</h1>
<p>Fournisseur IA externe non configuré. Le mode de repli recherche uniquement des sources locales et ne produit pas d’avis juridique.</p>
<?php if ($message = session()->getFlashdata('error')): ?><p role="alert"><?= esc($message) ?></p><?php endif ?>
<?php if (! empty($localAnswer)): ?><article><h2>Réponse sans IA, non conservée</h2><p><?= nl2br(esc($localAnswer)) ?></p></article><?php endif ?>
<?php if ($conversation !== null): ?>
    <h2><?= esc($conversation['titre'] ?? 'Conversation') ?></h2>
    <?php foreach ($messages as $message): ?>
        <article>
            <h3><?= esc($message['role']) ?></h3>
            <p><?= nl2br(esc($message['contenu'])) ?></p>
            <?php if ($message['statut_appel'] === 'indisponible'): ?><small>Réponse locale, sans IA externe.</small><?php endif ?>
        </article>
    <?php endforeach ?>
<?php endif ?>
<form action="<?= site_url('assistant/messages') ?>" method="post">
    <?= csrf_field() ?>
    <label>Dossier
        <select name="dossier_id" required>
            <option value="">Choisir un dossier</option>
            <?php foreach ($dossiers as $dossier): ?>
                <option value="<?= esc($dossier['id']) ?>" <?= $conversation !== null && (int) $conversation['dossier_id'] === (int) $dossier['id'] ? 'selected' : '' ?>><?= esc($dossier['nom']) ?></option>
            <?php endforeach ?>
        </select>
    </label>
    <?php if ($conversation !== null): ?><input type="hidden" name="conversation_id" value="<?= esc($conversation['id']) ?>"><?php endif ?>
    <label>Question <textarea name="message" maxlength="4000" required></textarea></label>
    <button type="submit">Rechercher dans les sources locales</button>
</form>
<?= $this->endSection() ?>
