<?= $this->extend('layouts/main') ?>

<?= $this->section('content') ?>
<?php
$libellesFiltres = [
    'toutes'   => 'Toutes',
    'non_lues' => 'Non lues',
    'lues'     => 'Lues',
];
$messagesVides = [
    'toutes'   => 'Vous n’avez aucune notification pour le moment. Les rappels d’échéances et les alertes de vos dossiers apparaîtront ici.',
    'non_lues' => 'Vous n’avez aucune notification non lue.',
    'lues'     => 'Vous n’avez encore lu aucune notification.',
];
?>
<link rel="stylesheet" href="<?= base_url('assets/css/notifications.css') ?>">
<section class="app-page">
    <a class="back-link" href="<?= site_url('/') ?>"><span aria-hidden="true">←</span> Retour au tableau de bord</a>

    <div class="page-heading">
        <div>
            <p class="eyebrow">Alertes et rappels</p>
            <h1>Notifications</h1>
            <p class="page-intro">Échéances, documents manquants et autres alertes concernant vos dossiers.</p>
            <p><a href="<?= site_url('notifications/preferences') ?>">⚙ Mes préférences de notification</a></p>
        </div>
        <?php if ($totaux['non_lues'] > 0): ?>
            <form method="post" action="<?= site_url('notifications/tout-lire') ?>">
                <?= csrf_field() ?>
                <input type="hidden" name="filtre" value="<?= esc($filtre) ?>">
                <button type="submit" class="button button--outline">✓ Tout marquer comme lu</button>
            </form>
        <?php endif ?>
    </div>

    <?php if ($message = session()->getFlashdata('success')): ?>
        <div class="form-success" role="status"><?= esc($message) ?></div>
    <?php endif ?>
    <?php if ($message = session()->getFlashdata('error')): ?>
        <div class="form-alert" role="alert"><?= esc($message) ?></div>
    <?php endif ?>

    <nav class="notif-filtres" aria-label="Filtrer les notifications">
        <?php foreach ($libellesFiltres as $cle => $libelle): ?>
            <a href="<?= site_url('notifications') . ($cle === 'toutes' ? '' : '?filtre=' . $cle) ?>"
               <?= $filtre === $cle ? 'aria-current="page"' : '' ?>>
                <?= esc($libelle) ?> <span class="count-badge"><?= (int) $totaux[$cle] ?></span>
            </a>
        <?php endforeach ?>
    </nav>

    <?php if ($notifications === []): ?>
        <section class="dashboard-panel empty-state">
            <div class="empty-state__icon" aria-hidden="true">🔔</div>
            <h2>Aucune notification</h2>
            <p><?= esc($messagesVides[$filtre]) ?></p>
        </section>
    <?php else: ?>
        <?php /* Le <div> évite la règle générale « .app-page > ul > li » de lexora.css. */ ?>
        <div class="notif-conteneur">
        <ul class="notif-liste">
            <?php foreach ($notifications as $notification): ?>
                <?php
                $lue    = notification_est_lue($notification['statut']);
                $type   = notification_type_infos($notification['type']);
                $statut = notification_statut_infos($notification['statut']);
                $date   = $notification['created_at'] ?? $notification['date_planifiee'] ?? null;
                ?>
                <li class="notif <?= $lue ? 'notif--lue' : 'notif--non-lue' ?>">
                    <span class="notif__icone" aria-hidden="true"><?= esc($type['icone']) ?></span>
                    <div class="notif__corps">
                        <p class="notif__type"><?= esc($type['libelle']) ?></p>
                        <h2 class="notif__titre"><a class="text-link" href="<?= site_url('notifications/' . (int) $notification['id']) ?>"><?= esc($notification['titre']) ?></a></h2>
                        <p class="notif__message"><?= esc($notification['message']) ?></p>
                        <p class="notif__meta">
                            <?php if ($date !== null): ?>
                                <time datetime="<?= esc(date('c', strtotime($date))) ?>"><?= esc(date('d/m/Y à H:i', strtotime($date))) ?></time>
                            <?php endif ?>
                            <?php if (! empty($notification['dossier_id'])): ?>
                                · <a class="text-link" href="<?= site_url('dossiers/' . (int) $notification['dossier_id']) ?>">Voir le dossier</a>
                            <?php endif ?>
                            <?php if ($lue && ! empty($notification['date_lecture'])): ?>
                                · lue le <?= esc(date('d/m/Y à H:i', strtotime($notification['date_lecture']))) ?>
                            <?php endif ?>
                        </p>
                    </div>
                    <div class="notif__actions">
                        <span class="notif__statut notif__statut--<?= esc($notification['statut']) ?>">
                            <span aria-hidden="true"><?= esc($statut['icone']) ?></span> <?= esc($statut['libelle']) ?>
                        </span>
                        <?php if (! $lue): ?>
                            <form method="post" action="<?= site_url('notifications/' . (int) $notification['id'] . '/lue') ?>">
                                <?= csrf_field() ?>
                                <input type="hidden" name="filtre" value="<?= esc($filtre) ?>">
                                <button type="submit" class="button button--outline button--small">Marquer comme lue</button>
                            </form>
                        <?php endif ?>
                    </div>
                </li>
            <?php endforeach ?>
        </ul>
        </div>

        <?php if ($pager->getPageCount() > 1): ?>
            <?php
            $pagePrecedente = $pager->getPreviousPageURI();
            $pageSuivante   = $pager->getNextPageURI();
            ?>
            <nav class="notif-pagination" aria-label="Pagination des notifications">
                <?php if ($pagePrecedente !== null): ?>
                    <a class="button button--quiet button--small" href="<?= esc($pagePrecedente) ?>"><span aria-hidden="true">←</span> Précédent</a>
                <?php endif ?>
                <span>Page <?= (int) $pager->getCurrentPage() ?> sur <?= (int) $pager->getPageCount() ?></span>
                <?php if ($pageSuivante !== null): ?>
                    <a class="button button--quiet button--small" href="<?= esc($pageSuivante) ?>">Suivant <span aria-hidden="true">→</span></a>
                <?php endif ?>
            </nav>
        <?php endif ?>
    <?php endif ?>
</section>
<?= $this->endSection() ?>
