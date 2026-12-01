<?= $this->extend('layouts/main') ?>

<?= $this->section('content') ?>
<h1>Textes et acceptations</h1>
<?php if ($message = session()->getFlashdata('error')): ?><p role="alert"><?= esc($message) ?></p><?php endif ?>
<?php if ($message = session()->getFlashdata('success')): ?><p><?= esc($message) ?></p><?php endif ?>
<p>Les versions sont conservées séparément. Une acceptation n’est disponible qu’après configuration du lien vers le texte publié.</p>
<ul>
    <li>
        Conditions d’utilisation — version <?= esc($config->conditionsVersion) ?>
        <?php if ($config->conditionsUrl !== ''): ?>
            <a href="<?= esc($config->conditionsUrl) ?>">Lire le texte</a>
            <form action="<?= site_url('consentements/textes/conditions/accepter') ?>" method="post">
                <?= csrf_field() ?><button type="submit">J’accepte cette version</button>
            </form>
        <?php else: ?><span>Texte non configuré.</span><?php endif ?>
    </li>
    <li>
        Politique de confidentialité — version <?= esc($config->confidentialiteVersion) ?>
        <?php if ($config->confidentialiteUrl !== ''): ?>
            <a href="<?= esc($config->confidentialiteUrl) ?>">Lire le texte</a>
            <form action="<?= site_url('consentements/textes/confidentialite/accepter') ?>" method="post">
                <?= csrf_field() ?><button type="submit">J’accepte cette version</button>
            </form>
        <?php else: ?><span>Texte non configuré.</span><?php endif ?>
    </li>
</ul>
<h2>Historique</h2>
<?php if ($acceptations === []): ?><p>Aucune acceptation enregistrée.</p><?php else: ?>
    <ul><?php foreach ($acceptations as $acceptation): ?><li><?= esc($acceptation['type_texte']) ?> — <?= esc($acceptation['version']) ?> — <?= esc($acceptation['acceptee_le']) ?></li><?php endforeach ?></ul>
<?php endif ?>
<?= $this->endSection() ?>
