<?= $this->extend('layouts/main') ?>
<?= $this->section('content') ?>
<section class="page-section">
    <a class="back-link" href="<?= site_url('/') ?>">← Retour au tableau de bord</a>
    <div class="page-heading">
        <div><p class="eyebrow">Votre espace</p><h1>Mes notifications</h1></div>
        <span class="status-pill"><?= esc((string) $unreadCount) ?> non lue(s)</span>
    </div>
    <?php if (session()->getFlashdata('message')): ?><p class="alert alert--success"><?= esc(session()->getFlashdata('message')) ?></p><?php endif ?>
    <div class="toolbar">
        <nav class="filter-links" aria-label="Filtrer les notifications">
            <a href="<?= site_url('notifications') ?>"<?= $filter === 'toutes' ? ' aria-current="page"' : '' ?>>Toutes</a>
            <a href="<?= site_url('notifications?etat=non_lues') ?>"<?= $filter === 'non_lues' ? ' aria-current="page"' : '' ?>>Non lues</a>
            <a href="<?= site_url('notifications?etat=lues') ?>"<?= $filter === 'lues' ? ' aria-current="page"' : '' ?>>Lues</a>
        </nav>
        <div class="toolbar__actions">
            <a class="button button--outline" href="<?= site_url('notifications/preferences') ?>">Préférences</a>
            <?php if ($unreadCount > 0): ?>
                <form method="post" action="<?= site_url('notifications/tout-lire') ?>"><?= csrf_field() ?><button class="button button--quiet" type="submit">Tout marquer comme lu</button></form>
            <?php endif ?>
        </div>
    </div>
    <?php if ($notifications === []): ?>
        <div class="empty-state"><h2>Aucune notification</h2><p>Il n’y a rien à afficher pour ce filtre.</p></div>
    <?php else: ?>
        <div class="notification-list">
            <?php foreach ($notifications as $notification): $isRead = $notification['statut'] === 'lue'; ?>
                <article class="notification-card<?= $isRead ? ' notification-card--read' : '' ?>">
                    <div class="notification-card__icon" aria-hidden="true"><?= $isRead ? '✓' : '●' ?></div>
                    <div class="notification-card__body">
                        <div class="notification-card__heading"><h2><?= esc($notification['titre']) ?></h2><span><?= $isRead ? '✓ Lue' : '● Non lue' ?></span></div>
                        <p><?= esc($notification['message']) ?></p>
                        <small><?= esc(date('d/m/Y H:i', strtotime($notification['created_at']))) ?></small>
                    </div>
                    <?php if (! $isRead): ?>
                        <form method="post" action="<?= site_url('notifications/' . $notification['id'] . '/lue') ?>"><?= csrf_field() ?><button class="button button--outline" type="submit">Marquer comme lue</button></form>
                    <?php endif ?>
                </article>
            <?php endforeach ?>
        </div>
        <?= $pager->links('notifications', 'default_full') ?>
    <?php endif ?>
</section>
<?= $this->endSection() ?>
