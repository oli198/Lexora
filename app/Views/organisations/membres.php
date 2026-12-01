<?= $this->extend('layouts/main') ?>
<?= $this->section('content') ?>
<section class="page-section">
    <a class="back-link" href="<?= site_url('organisations') ?>">← Retour aux organisations</a>
    <p class="eyebrow">Organisation</p><h1>Membres · <?= esc($organization['nom']) ?></h1>
    <?php if (session()->getFlashdata('message')): ?><p class="alert alert--success"><?= esc(session()->getFlashdata('message')) ?></p><?php endif ?>
    <?php if (session()->getFlashdata('error')): ?><p class="alert alert--error"><?= esc(session()->getFlashdata('error')) ?></p><?php endif ?>
    <?php if ($members === []): ?><p>Aucun membre.</p><?php else: ?><div class="table-wrap"><table><thead><tr><th>Compte</th><th>E-mail</th><th>Droit</th><?php if ($canManage): ?><th>Action</th><?php endif ?></tr></thead><tbody><?php foreach ($members as $member): ?><tr><td><?= esc($member['username'] ?: 'Compte ' . $member['user_id']) ?></td><td><?= esc($member['email'] ?? '—') ?></td><td><?= esc($member['droit']) ?></td><?php if ($canManage): ?><td><form method="post" action="<?= site_url('organisations/' . $organization['id'] . '/membres/' . $member['user_id'] . '/retirer') ?>"><?= csrf_field() ?><button class="text-button" type="submit">Retirer</button></form></td><?php endif ?></tr><?php endforeach ?></tbody></table></div><?php endif ?>
    <?php if ($canManage): ?><form method="post" class="form-card form-grid"><?= csrf_field() ?><h2>Ajouter un compte existant</h2><label>E-mail <input type="email" name="email" required></label><label>Droit <select name="droit"><option value="lecture">Lecture</option><option value="edition">Édition</option><option value="gestion">Gestion</option></select></label><button class="button button--primary" type="submit">Ajouter le membre</button><p class="muted">L’utilisateur doit déjà avoir un compte Lexora.</p></form><?php endif ?>
</section>
<?= $this->endSection() ?>
