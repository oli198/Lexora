<?= $this->extend('layouts/main') ?>
<?= $this->section('content') ?>
<section class="page-section">
    <a class="back-link" href="<?= site_url('notifications') ?>">← Retour aux notifications</a>
    <p class="eyebrow">Paramètres personnels</p><h1>Préférences de notification</h1>
    <?php if (session()->getFlashdata('error')): ?><p class="alert alert--error"><?= esc(session()->getFlashdata('error')) ?></p><?php endif ?>
    <?php if (session()->getFlashdata('errors')): ?><div class="alert alert--error"><?php foreach (session()->getFlashdata('errors') as $error): ?><p><?= esc($error) ?></p><?php endforeach ?></div><?php endif ?>
    <?php
        $labels = ['renouvellement' => 'Renouvellement', 'expiration_licence' => 'Expiration de licence', 'tache' => 'Tâche', 'document_manquant' => 'Document manquant', 'risque' => 'Risque'];
        $channels = ['interne' => 'Dans Lexora', 'email' => 'E-mail (disponible ultérieurement)', 'les_deux' => 'Les deux (e-mail ultérieurement)'];
        $old = old('preferences', [], false);
    ?>
    <form method="post" action="<?= site_url('notifications/preferences') ?>" class="form-card">
        <?= csrf_field() ?>
        <?php foreach ($types as $type):
            $saved = $preferences[$type] ?? ['actif' => 1, 'jours_avant' => 30, 'canal' => 'interne'];
            $values = $old[$type] ?? $saved;
        ?>
            <fieldset class="preference-row">
                <legend><?= esc($labels[$type]) ?></legend>
                <label><input type="checkbox" name="preferences[<?= esc($type) ?>][actif]" value="1" <?= ! empty($values['actif']) ? 'checked' : '' ?>> Activée</label>
                <label>Jours avant <input type="number" min="0" max="3650" name="preferences[<?= esc($type) ?>][jours_avant]" value="<?= esc((string) $values['jours_avant']) ?>" required></label>
                <label>Canal
                    <select name="preferences[<?= esc($type) ?>][canal]">
                        <?php foreach ($channels as $value => $label): ?>
                            <option value="<?= esc($value) ?>" <?= $values['canal'] === $value ? 'selected' : '' ?>><?= esc($label) ?></option>
                        <?php endforeach ?>
                    </select>
                </label>
            </fieldset>
        <?php endforeach ?>
        <button class="button button--primary" type="submit">Enregistrer mes préférences</button>
    </form>
</section>
<?= $this->endSection() ?>
