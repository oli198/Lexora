<?= $this->extend('layouts/main') ?>

<?= $this->section('content') ?>
<section class="app-page app-page--narrow">
    <a class="back-link" href="<?= site_url("dossiers/{$dossierId}") ?>"><span aria-hidden="true">←</span> Retour au dossier</a>
    <div class="page-heading">
        <div><p class="eyebrow">Questionnaire de l’actif</p><h1><?= esc($questionnaire['libelle']) ?></h1><p class="page-intro">Répondez aux questions disponibles. Vous pourrez compléter ou corriger ces informations ultérieurement.</p></div>
    </div>
    <?php if ($message = session()->getFlashdata('error')): ?><div class="form-alert" role="alert"><?= esc($message) ?></div><?php endif ?>
    <?php if ($message = session()->getFlashdata('success')): ?><div class="form-success"><?= esc($message) ?></div><?php endif ?>
    <form class="app-form questionnaire-form" action="<?= site_url("dossiers/{$dossierId}/actifs/{$actifId}/questionnaire") ?>" method="post">
        <?= csrf_field() ?>
        <?php foreach ($questions as $question): ?>
            <?php $reponse = $reponses[$question['definition_fait_id']] ?? null; $value = $reponse === null ? null : json_decode($reponse['valeur'] ?? 'null', true); ?>
            <fieldset <?= $question['visible'] ? '' : 'hidden' ?>>
                <legend><?= esc($question['libelle']) ?><?= $question['obligatoire'] ? ' *' : '' ?></legend>
                <label>État
                    <select name="reponses[<?= esc($question['id']) ?>][etat]">
                        <?php foreach (['repondu' => 'Répondu', 'ne_sait_pas' => 'Je ne sais pas', 'non_applicable' => 'Non applicable'] as $etat => $label): ?>
                            <option value="<?= esc($etat) ?>" <?= ($reponse['etat'] ?? '') === $etat ? 'selected' : '' ?>><?= esc($label) ?></option>
                        <?php endforeach ?>
                    </select>
                </label>
                <?php if ($question['type_question'] === 'booleen'): ?>
                    <label>Valeur <select name="reponses[<?= esc($question['id']) ?>][valeur]"><option value="">Choisir</option><option value="1" <?= $value === 1 ? 'selected' : '' ?>>Oui</option><option value="0" <?= $value === 0 ? 'selected' : '' ?>>Non</option></select></label>
                <?php elseif ($question['type_question'] === 'choix_unique'): ?>
                    <label>Valeur <select name="reponses[<?= esc($question['id']) ?>][valeur]"><option value="">Choisir</option><?php foreach ($question['options'] as $option): ?><option value="<?= esc($option['valeur']) ?>" <?= $value === $option['valeur'] ? 'selected' : '' ?>><?= esc($option['libelle']) ?></option><?php endforeach ?></select></label>
                <?php elseif ($question['type_question'] === 'choix_multiple'): ?>
                    <label>Valeur <select name="reponses[<?= esc($question['id']) ?>][valeur][]" multiple><?php foreach ($question['options'] as $option): ?><option value="<?= esc($option['valeur']) ?>" <?= is_array($value) && in_array($option['valeur'], $value, true) ? 'selected' : '' ?>><?= esc($option['libelle']) ?></option><?php endforeach ?></select></label>
                <?php elseif ($question['type_question'] === 'date'): ?>
                    <label>Valeur <input type="date" name="reponses[<?= esc($question['id']) ?>][valeur]" value="<?= esc(is_string($value) ? $value : '') ?>"></label>
                <?php elseif ($question['type_question'] === 'nombre'): ?>
                    <label>Valeur <input type="number" step="any" name="reponses[<?= esc($question['id']) ?>][valeur]" value="<?= esc((string) ($value ?? '')) ?>"></label>
                <?php else: ?>
                    <label>Valeur <textarea name="reponses[<?= esc($question['id']) ?>][valeur]"><?= esc(is_string($value) ? $value : '') ?></textarea></label>
                <?php endif ?>
            </fieldset>
        <?php endforeach ?>
        <div class="form-actions">
            <a class="button button--secondary" href="<?= site_url("dossiers/{$dossierId}") ?>">Retour au dossier</a>
            <button class="button button--primary button--blue" type="submit">Enregistrer les réponses <span aria-hidden="true">→</span></button>
        </div>
    </form>
</section>
<?= $this->endSection() ?>
