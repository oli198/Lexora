<?= $this->extend('layouts/main') ?>
<?= $this->section('content') ?>
<section class="page-section">
    <a class="back-link" href="<?= site_url('admin/referentiels') ?>">← Retour aux référentiels</a>
    <div class="page-heading"><div><p class="eyebrow">Administration</p><h1><?= esc($definition['label']) ?></h1></div><a class="button button--primary" href="<?= site_url('admin/referentiels/' . $key . '/nouveau') ?>">Ajouter une valeur</a></div>
    <?php if (session()->getFlashdata('message')): ?><p class="alert alert--success"><?= esc(session()->getFlashdata('message')) ?></p><?php endif ?>
    <?php if (session()->getFlashdata('error')): ?><p class="alert alert--error"><?= esc(session()->getFlashdata('error')) ?></p><?php endif ?>
    <?php if ($rows === []): ?><div class="empty-state"><h2>Référentiel vide</h2><p>Aucune valeur n’est enregistrée.</p></div><?php else: ?>
        <div class="table-wrap"><table><thead><tr><th>ID</th><?php foreach ($definition['fields'] as $name => $field): ?><th><?= esc($field['label']) ?></th><?php endforeach ?><th>Action</th></tr></thead><tbody>
        <?php foreach ($rows as $row): ?><tr><td><?= esc((string) $row['id']) ?></td><?php foreach ($definition['fields'] as $name => $field): ?><td><?php if ($field['type'] === 'checkbox'): ?><?= $row[$name] ? 'Oui' : 'Non' ?><?php else: ?><?= esc((string) ($row[$name] ?? '—')) ?><?php endif ?></td><?php endforeach ?><td><a class="text-link" href="<?= site_url('admin/referentiels/' . $key . '/' . $row['id'] . '/modifier') ?>">Modifier</a><?php if ($key === 'categories-actifs' && $row['actif']): ?><form method="post" action="<?= site_url('admin/referentiels/' . $key . '/' . $row['id'] . '/supprimer') ?>" class="inline-form"><?= csrf_field() ?><button type="submit" class="text-button">Désactiver</button></form><?php endif ?></td></tr><?php endforeach ?>
        </tbody></table></div>
    <?php endif ?>
</section>
<?= $this->endSection() ?>
