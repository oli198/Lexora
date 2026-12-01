<!doctype html>
<html lang="fr">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= esc($title ?? 'Lexora') ?></title>
    <link rel="stylesheet" href="<?= base_url('assets/css/lexora.css?v=20261201-4') ?>">
</head>
<body>
    <header class="site-header">
        <a class="brand" href="<?= site_url('/') ?>">Lexora</a>
        <nav aria-label="Navigation principale">
            <?php if (auth()->loggedIn()): ?>
                <span><?= esc(auth()->user()->username ?? auth()->user()->email) ?></span>
                <a href="<?= site_url('tableau-de-bord') ?>">Tableau de bord</a>
                <a href="<?= site_url('dossiers') ?>">Mes dossiers</a>
                <a href="<?= site_url('bibliotheque') ?>">Bibliothèque</a>
                <a href="<?= site_url('notifications') ?>">Notifications</a>
                <a href="<?= site_url('profil') ?>">Mon profil</a>
                <a href="<?= site_url('organisations') ?>">Organisations</a>
                <a href="<?= site_url('assistant') ?>">Assistant</a>
                <?php if (auth()->user()->inGroup('juriste')): ?><a href="<?= site_url('juriste/revues') ?>">Mes revues</a><?php endif ?>
                <?php if (auth()->user()->inGroup('admin')): ?>
                    <a href="<?= site_url('admin/revues') ?>">Assigner les revues</a>
                    <a href="<?= site_url('admin/referentiels') ?>">Référentiels</a>
                    <a href="<?= site_url('admin/journal') ?>">Journal</a>
                    <a href="<?= site_url('admin/utilisateurs') ?>">Utilisateurs</a>
                <?php endif ?>
                <a href="<?= site_url('logout') ?>">Déconnexion</a>
            <?php else: ?>
                <a href="<?= site_url('login') ?>">Connexion</a>
            <?php endif ?>
        </nav>
    </header>
    <main class="container">
        <?= $this->renderSection('content') ?>
    </main>
</body>
</html>
