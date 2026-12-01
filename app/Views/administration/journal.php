<?= $this->extend('layouts/main') ?>
<?= $this->section('content') ?>
<section class="page-section">
    <a class="back-link" href="<?= site_url('/') ?>">← Retour au tableau de bord</a>
    <p class="eyebrow">Administration · lecture seule</p><h1>Journal d’audit</h1>
    <form method="get" class="filter-form">
        <label>Utilisateur <select name="user_id"><option value="">Tous</option><?php foreach ($users as $user): ?><option value="<?= esc((string) $user['id']) ?>" <?= $filters['userId'] === (string) $user['id'] ? 'selected' : '' ?>><?= esc($user['username'] ?: 'Compte ' . $user['id']) ?></option><?php endforeach ?></select></label>
        <label>Action <select name="action"><option value="">Toutes</option><?php foreach ($actions as $item): ?><option value="<?= esc($item['action']) ?>" <?= $filters['action'] === $item['action'] ? 'selected' : '' ?>><?= esc($item['action']) ?></option><?php endforeach ?></select></label>
        <label>Entité <select name="entite"><option value="">Toutes</option><?php foreach ($entities as $item): ?><option value="<?= esc($item['entite']) ?>" <?= $filters['entity'] === $item['entite'] ? 'selected' : '' ?>><?= esc($item['entite']) ?></option><?php endforeach ?></select></label>
        <label>Du <input type="date" name="du" value="<?= esc($filters['from']) ?>"></label>
        <label>Au <input type="date" name="au" value="<?= esc($filters['to']) ?>"></label>
        <button class="button button--primary" type="submit">Filtrer</button>
    </form>
    <?php if ($entries === []): ?><div class="empty-state"><h2>Aucune entrée</h2><p>Aucune activité ne correspond à ces filtres.</p></div><?php else: ?>
        <div class="table-wrap"><table><thead><tr><th>Date</th><th>Utilisateur</th><th>Action</th><th>Entité</th><th>ID entité</th><th>Adresse IP</th><th>Données</th></tr></thead><tbody>
        <?php foreach ($entries as $entry): ?><tr><td><?= esc($entry['created_at']) ?></td><td><?= esc($entry['username'] ?: 'Compte supprimé') ?></td><td><?= esc($entry['action']) ?></td><td><?= esc($entry['entite']) ?></td><td><?= esc((string) ($entry['entite_id'] ?? '—')) ?></td><td><?= esc($entry['adresse_ip'] ?? '—') ?></td><td><?php if ($entry['dossier_id'] !== null): ?><span class="muted">contenu masqué (RG-18)</span><?php else: ?><details><summary>Afficher</summary><pre><?= esc(json_encode(['ancien' => $entry['ancien'] ? json_decode($entry['ancien'], true) : null, 'nouveau' => $entry['nouveau'] ? json_decode($entry['nouveau'], true) : null], JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE)) ?></pre></details><?php endif ?></td></tr><?php endforeach ?>
        </tbody></table></div>
        <?php $pages = (int) ceil($filters['total'] / $filters['perPage']); if ($pages > 1): ?><nav class="pagination" aria-label="Pagination"><?php for ($p = 1; $p <= $pages; $p++): ?><a href="<?= site_url('admin/journal?' . http_build_query(['user_id' => $filters['userId'], 'action' => $filters['action'], 'entite' => $filters['entity'], 'du' => $filters['from'], 'au' => $filters['to'], 'page' => $p])) ?>"<?= $p === $filters['page'] ? ' aria-current="page"' : '' ?>><?= $p ?></a><?php endfor ?></nav><?php endif ?>
    <?php endif ?>
</section>
<?= $this->endSection() ?>
