<?= $this->extend('layouts/main') ?>

<?= $this->section('content') ?>
<link rel="stylesheet" href="<?= base_url('assets/css/echeances.css') ?>">
<section class="app-page">
    <a class="back-link" href="<?= site_url('dossiers/' . (int) $dossier['id']) ?>"><span aria-hidden="true">←</span> Retour au dossier</a>

    <div class="page-heading">
        <div>
            <p class="eyebrow"><?= esc($dossier['reference']) ?></p>
            <h1>Échéances</h1>
            <p class="page-intro">Dossier « <?= esc($dossier['nom']) ?> ». Ajoutez les dates à ne pas manquer : renouvellements, expirations de licences, tâches à réaliser.</p>
        </div>
        <a class="button button--outline" href="<?= site_url('notifications') ?>"><span aria-hidden="true">🔔</span> Mes notifications</a>
    </div>

    <?php if ($message = session()->getFlashdata('success')): ?>
        <div class="form-success" role="status"><?= esc($message) ?></div>
    <?php endif ?>
    <?php if ($errors = session()->getFlashdata('errors')): ?>
        <div class="form-alert" role="alert">
            <strong>Vérifiez les informations suivantes :</strong>
            <ul><?php foreach ($errors as $erreur): ?><li><?= esc($erreur) ?></li><?php endforeach ?></ul>
        </div>
    <?php endif ?>

    <section class="echeance-formulaire">
        <h2>Ajouter une échéance</h2>
        <form class="app-form echeance-form" action="<?= site_url('dossiers/' . (int) $dossier['id'] . '/echeances') ?>" method="post">
            <?= csrf_field() ?>
            <label class="echeance-form__large"><span>Libellé <span class="required-mark">*</span></span>
                <input name="libelle" maxlength="190" required value="<?= esc(old('libelle')) ?>" placeholder="Ex. Renouvellement de la marque">
            </label>
            <label><span>Type <span class="required-mark">*</span></span>
                <select name="type_echeance" required>
                    <option value="">Choisir un type</option>
                    <?php foreach ($types as $valeur => $libelle): ?>
                        <option value="<?= esc($valeur) ?>" <?= old('type_echeance') === $valeur ? 'selected' : '' ?>><?= esc($libelle) ?></option>
                    <?php endforeach ?>
                </select>
            </label>
            <label><span>Date <span class="required-mark">*</span></span>
                <input type="date" name="date_echeance" required min="2000-01-01" max="2100-12-31" value="<?= esc(old('date_echeance')) ?>">
            </label>
            <?php if ($actifs !== []): ?>
                <label><span>Actif concerné (facultatif)</span>
                    <select name="actif_id">
                        <option value="">Aucun actif en particulier</option>
                        <?php foreach ($actifs as $actif): ?>
                            <option value="<?= (int) $actif['id'] ?>" <?= (string) old('actif_id') === (string) $actif['id'] ? 'selected' : '' ?>><?= esc($actif['nom']) ?></option>
                        <?php endforeach ?>
                    </select>
                </label>
            <?php endif ?>
            <p class="echeance-aide echeance-form__large">Une échéance dans les <?= (int) $horizon ?> prochains jours, ou déjà dépassée, déclenche tout de suite une notification. Les autres seront notifiées à l’approche de la date.</p>
            <div class="form-actions echeance-form__large">
                <button class="button button--primary button--blue" type="submit">Enregistrer l’échéance <span aria-hidden="true">→</span></button>
            </div>
        </form>
    </section>

    <?php if ($echeances === []): ?>
        <section class="dashboard-panel empty-state">
            <div class="empty-state__icon" aria-hidden="true">⏳</div>
            <h2>Aucune échéance pour ce dossier</h2>
            <p>Ajoutez une première échéance avec le formulaire ci-dessus.</p>
        </section>
    <?php else: ?>
        <div class="echeance-tableau" role="region" aria-label="Liste des échéances" tabindex="0">
            <table>
                <thead>
                    <tr>
                        <th scope="col">Date</th>
                        <th scope="col">Échéance</th>
                        <th scope="col">Type</th>
                        <th scope="col">Statut</th>
                        <th scope="col"><span class="visually-hidden-echeance">Action</span></th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($echeances as $echeance): ?>
                        <?php [$libelleStatut, $iconeStatut] = $statuts[$echeance['statut']] ?? [$echeance['statut'], '?']; ?>
                        <tr>
                            <td data-label="Date"><time datetime="<?= esc($echeance['date_echeance']) ?>"><?= esc(date('d/m/Y', strtotime($echeance['date_echeance']))) ?></time></td>
                            <td data-label="Échéance">
                                <strong><?= esc($echeance['libelle']) ?></strong>
                                <?php if (! empty($echeance['actif_nom'])): ?><br><small>Actif : <?= esc($echeance['actif_nom']) ?></small><?php endif ?>
                                <br><small><?= $echeance['nature'] === 'legale' ? 'Délai légal' : 'Échéance interne recommandée' ?></small>
                            </td>
                            <td data-label="Type"><?= esc($types[$echeance['type_echeance']] ?? $echeance['type_echeance']) ?></td>
                            <td data-label="Statut"><span class="echeance-statut echeance-statut--<?= esc($echeance['statut']) ?>"><span aria-hidden="true"><?= esc($iconeStatut) ?></span> <?= esc($libelleStatut) ?></span></td>
                            <td class="echeance-action">
                                <?php if (in_array($echeance['statut'], ['a_venir', 'notifiee', 'depassee'], true)): ?>
                                    <form method="post" action="<?= site_url('dossiers/' . (int) $dossier['id'] . '/echeances/' . (int) $echeance['id'] . '/realisee') ?>">
                                        <?= csrf_field() ?>
                                        <button type="submit" class="button button--outline button--small">Marquer comme réalisée</button>
                                    </form>
                                <?php endif ?>
                            </td>
                        </tr>
                    <?php endforeach ?>
                </tbody>
            </table>
        </div>
    <?php endif ?>
</section>
<?= $this->endSection() ?>