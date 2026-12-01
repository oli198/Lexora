<?= $this->extend('layouts/main') ?>

<?= $this->section('content') ?>
<link rel="stylesheet" href="<?= base_url('assets/css/echeances.css') ?>">
<section class="app-page">
    <a class="back-link" href="<?= site_url('notifications') ?>"><span aria-hidden="true">←</span> Retour aux notifications</a>
    <div class="page-heading">
        <div>
            <p class="eyebrow">Mon compte</p>
            <h1>Préférences de notification</h1>
            <p class="page-intro">Choisissez les alertes que vous souhaitez recevoir, combien de jours à l’avance et par quel canal.</p>
        </div>
    </div>

    <?php if ($message = session()->getFlashdata('success')): ?>
        <div class="form-success" role="status"><?= esc($message) ?></div>
    <?php endif ?>
    <?php if ($errors = session()->getFlashdata('errors')): ?>
        <div class="form-alert" role="alert">
            <strong>Vérifiez les informations suivantes :</strong>
            <ul><?php foreach ($errors as $e): ?><li><?= esc($e) ?></li><?php endforeach ?></ul>
        </div>
    <?php endif ?>

    <form action="<?= site_url('notifications/preferences') ?>" method="post">
        <?= csrf_field() ?>
        <div class="echeance-tableau">
            <table>
                <thead>
                    <tr>
                        <th scope="col">Alerte</th>
                        <th scope="col">Activée</th>
                        <th scope="col">Prévenir (jours avant)</th>
                        <th scope="col">Canal</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($alertes as $type => $libelle):
                        $p     = $prefs[$type] ?? ['actif' => 1, 'jours_avant' => 30, 'canal' => 'interne'];
                        $ancien = old('pref');
                        $actif = $ancien !== null ? isset($ancien[$type]['actif']) : (int) $p['actif'] === 1;
                        $jours = $ancien[$type]['jours_avant'] ?? $p['jours_avant'];
                        $canal = $ancien[$type]['canal'] ?? $p['canal'];
                    ?>
                        <tr>
                            <th scope="row"><?= esc($libelle) ?></th>
                            <td><label><input type="checkbox" name="pref[<?= esc($type) ?>][actif]" value="1" <?= $actif ? 'checked' : '' ?>> <span><?= $actif ? 'Oui' : 'Non' ?></span></label></td>
                            <td><input type="number" name="pref[<?= esc($type) ?>][jours_avant]" min="1" max="365" required value="<?= esc($jours) ?>" aria-label="Jours avant : <?= esc($libelle) ?>"></td>
                            <td>
                                <select name="pref[<?= esc($type) ?>][canal]" aria-label="Canal : <?= esc($libelle) ?>">
                                    <?php foreach ($canaux as $v => $l): ?>
                                        <option value="<?= esc($v) ?>" <?= $canal === $v ? 'selected' : '' ?>><?= esc($l) ?></option>
                                    <?php endforeach ?>
                                </select>
                            </td>
                        </tr>
                    <?php endforeach ?>
                </tbody>
            </table>
        </div>
        <p class="echeance-aide">L’envoi par e-mail n’est pas encore actif : tant qu’il ne l’est pas, vos alertes restent visibles dans l’application.</p>
        <div class="form-actions">
            <button class="button button--primary button--blue" type="submit">Enregistrer mes préférences <span aria-hidden="true">→</span></button>
        </div>
    </form>
</section>
<?= $this->endSection() ?>
