<?= $this->extend('layouts/main') ?>
<?= $this->section('content') ?>
<section class="page-section">
    <a class="back-link" href="<?= site_url('admin/referentiels/' . $key) ?>">← Retour à <?= esc($definition['label']) ?></a>
    <p class="eyebrow">Administration</p><h1><?= esc($title) ?></h1>
    <?php if (session()->getFlashdata('error')): ?><p class="alert alert--error"><?= esc(session()->getFlashdata('error')) ?></p><?php endif ?>
    <?php if (session()->getFlashdata('errors')): ?><div class="alert alert--error"><?php foreach (session()->getFlashdata('errors') as $error): ?><p><?= esc($error) ?></p><?php endforeach ?></div><?php endif ?>
    <form method="post" class="form-card form-grid">
        <?= csrf_field() ?>
        <?php foreach ($definition['fields'] as $name => $field):
            $value = old($name, $record[$name] ?? '', false);
            if ($field['type'] === 'checkbox'): ?>
                <input type="hidden" name="<?= esc($name) ?>" value="0">
                <label class="checkbox-label"><input type="checkbox" name="<?= esc($name) ?>" value="1" <?= (string) $value === '1' || (int) $value === 1 ? 'checked' : '' ?>> <?= esc($field['label']) ?></label>
            <?php elseif ($field['type'] === 'enum'): ?>
                <label><?= esc($field['label']) ?><select name="<?= esc($name) ?>" <?= ! empty($field['required']) ? 'required' : '' ?>><option value="">Choisir…</option><?php foreach ($field['values'] as $option): ?><option value="<?= esc($option) ?>" <?= $value === $option ? 'selected' : '' ?>><?= esc(ucfirst(str_replace('_', ' ', $option))) ?></option><?php endforeach ?></select></label>
            <?php elseif ($field['type'] === 'select'): ?>
                <label><?= esc($field['label']) ?><select name="<?= esc($name) ?>"><option value="">Aucun</option><?php foreach ($options[$name] as $option): ?><option value="<?= esc((string) $option['id']) ?>" <?= (string) $value === (string) $option['id'] ? 'selected' : '' ?>><?= esc($option[$field['label_field']]) ?></option><?php endforeach ?></select></label>
            <?php elseif ($field['type'] === 'textarea'): ?>
                <label><?= esc($field['label']) ?><textarea name="<?= esc($name) ?>" rows="4"><?= esc((string) $value) ?></textarea></label>
            <?php else: ?>
                <label><?= esc($field['label']) ?><input type="<?= esc($field['type'] === 'number' ? 'number' : ($field['type'] === 'url' ? 'url' : 'text')) ?>" name="<?= esc($name) ?>" value="<?= esc((string) $value) ?>" <?= isset($field['max']) ? 'maxlength="' . esc((string) $field['max']) . '"' : '' ?> <?= ! empty($field['required']) ? 'required' : '' ?> <?= $name === 'code' && $record !== null ? 'readonly aria-readonly="true"' : '' ?>></label>
            <?php endif ?>
        <?php endforeach ?>
        <button class="button button--primary" type="submit">Enregistrer</button>
    </form>
</section>
<?= $this->endSection() ?>
