<?= $this->extend('layouts/main') ?>
<?= $this->section('content') ?>
<section class="page-section">
    <a class="back-link" href="<?= site_url('/') ?>">← Retour au tableau de bord</a>
    <p class="eyebrow">Administration</p><h1>Gestion des utilisateurs</h1>
    <?php if ($users === []): ?><div class="empty-state"><h2>Aucun utilisateur</h2></div><?php else: ?>
        <div class="table-wrap"><table><thead><tr><th>Compte</th><th>E-mail</th><th>Groupe</th><th>État</th><th>Action</th></tr></thead><tbody><?php foreach ($users as $user): ?><tr><td><?= esc($user['username'] ?: 'Compte ' . $user['id']) ?></td><td><?= esc($user['email'] ?? '—') ?></td><td><?= esc($user['group'] ?? 'Aucun groupe') ?></td><td><?= $user['active'] ? 'Actif' : 'Désactivé' ?></td><td><a class="text-link" href="<?= site_url('admin/utilisateurs/' . $user['id']) ?>">Gérer</a></td></tr><?php endforeach ?></tbody></table></div>
    <?php endif ?>
</section>
<?= $this->endSection() ?>
