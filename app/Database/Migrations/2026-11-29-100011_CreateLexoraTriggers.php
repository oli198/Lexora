<?php

namespace App\Database\Migrations;

use App\Database\MigrationLexora;

/**
 * Triggers d'intégrité (RG-06, RG-08, RG-17, RG-19).
 * Contenu : 34 triggers.
 */
class CreateLexoraTriggers extends MigrationLexora
{
    public function up(): void
    {
        $this->executer([
            <<<'SQL'
CREATE TRIGGER trg_diagnostics_bu BEFORE UPDATE ON diagnostics FOR EACH ROW
BEGIN
  IF OLD.statut = 'remplace' THEN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'LEXORA RG-19 : un diagnostic remplace est immuable';
  END IF;
  IF NOT (NEW.reference <=> OLD.reference AND NEW.dossier_id <=> OLD.dossier_id
          AND NEW.numero_version <=> OLD.numero_version AND NEW.genere_par <=> OLD.genere_par
          AND NEW.date_generation <=> OLD.date_generation AND NEW.version_moteur <=> OLD.version_moteur) THEN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'LEXORA RG-08 : colonnes d identification du diagnostic figees';
  END IF;
  IF OLD.statut = 'valide' THEN
    IF NOT (NEW.statut = 'remplace' AND NEW.remplace_par_id IS NOT NULL
            AND NEW.niveau_risque_global <=> OLD.niveau_risque_global
            AND NEW.revue_requise <=> OLD.revue_requise AND NEW.empreinte <=> OLD.empreinte) THEN
      SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'LEXORA RG-19 : un diagnostic valide ne peut etre que remplace';
    END IF;
  END IF;
  IF NEW.statut <> OLD.statut THEN
    IF NOT ((OLD.statut = 'genere' AND NEW.statut IN ('en_revue','remplace'))
         OR (OLD.statut = 'en_revue' AND NEW.statut IN ('valide','remplace'))
         OR (OLD.statut = 'valide' AND NEW.statut = 'remplace')) THEN
      SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'LEXORA : transition de statut de diagnostic interdite';
    END IF;
  END IF;
END
SQL,
            <<<'SQL'
CREATE TRIGGER trg_diagnostics_bd BEFORE DELETE ON diagnostics FOR EACH ROW
BEGIN
  SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'LEXORA RG-08 : un diagnostic ne se supprime jamais';
END
SQL,
            <<<'SQL'
CREATE TRIGGER trg_dfaits_bu BEFORE UPDATE ON diagnostic_faits FOR EACH ROW
BEGIN
  SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'LEXORA RG-08 : diagnostic_faits est en insertion seule';
END
SQL,
            <<<'SQL'
CREATE TRIGGER trg_dfaits_bd BEFORE DELETE ON diagnostic_faits FOR EACH ROW
BEGIN
  SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'LEXORA RG-08 : diagnostic_faits est en insertion seule';
END
SQL,
            <<<'SQL'
CREATE TRIGGER trg_rdecl_bu BEFORE UPDATE ON regles_declenchees FOR EACH ROW
BEGIN
  SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'LEXORA RG-08 : regles_declenchees est en insertion seule';
END
SQL,
            <<<'SQL'
CREATE TRIGGER trg_rdecl_bd BEFORE DELETE ON regles_declenchees FOR EACH ROW
BEGIN
  SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'LEXORA RG-08 : regles_declenchees est en insertion seule';
END
SQL,
            <<<'SQL'
CREATE TRIGGER trg_qualif_bu BEFORE UPDATE ON qualifications FOR EACH ROW
BEGIN
  SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'LEXORA RG-08 : qualifications est en insertion seule';
END
SQL,
            <<<'SQL'
CREATE TRIGGER trg_qualif_bd BEFORE DELETE ON qualifications FOR EACH ROW
BEGIN
  SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'LEXORA RG-08 : qualifications est en insertion seule';
END
SQL,
            <<<'SQL'
CREATE TRIGGER trg_infman_bu BEFORE UPDATE ON informations_manquantes FOR EACH ROW
BEGIN
  SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'LEXORA RG-08 : informations_manquantes est en insertion seule';
END
SQL,
            <<<'SQL'
CREATE TRIGGER trg_infman_bd BEFORE DELETE ON informations_manquantes FOR EACH ROW
BEGIN
  SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'LEXORA RG-08 : informations_manquantes est en insertion seule';
END
SQL,
            <<<'SQL'
CREATE TRIGGER trg_risq_bi BEFORE INSERT ON risques FOR EACH ROW
BEGIN
  DECLARE v_statut VARCHAR(20);
  SELECT statut INTO v_statut FROM diagnostics WHERE id = NEW.diagnostic_id;
  IF v_statut IS NULL OR v_statut NOT IN ('genere','en_revue') THEN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'LEXORA RG-19 : diagnostic gele, insertion refusee dans risques';
  END IF;
END
SQL,
            <<<'SQL'
CREATE TRIGGER trg_risq_bu BEFORE UPDATE ON risques FOR EACH ROW
BEGIN
  DECLARE v_statut VARCHAR(20);
  SELECT statut INTO v_statut FROM diagnostics WHERE id = OLD.diagnostic_id;
  IF NEW.diagnostic_id <> OLD.diagnostic_id OR v_statut <> 'en_revue' THEN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'LEXORA RG-19 : modification de risques possible seulement en revue';
  END IF;
END
SQL,
            <<<'SQL'
CREATE TRIGGER trg_risq_bd BEFORE DELETE ON risques FOR EACH ROW
BEGIN
  DECLARE v_statut VARCHAR(20);
  SELECT statut INTO v_statut FROM diagnostics WHERE id = OLD.diagnostic_id;
  IF v_statut <> 'en_revue' THEN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'LEXORA RG-19 : suppression dans risques possible seulement en revue';
  END IF;
END
SQL,
            <<<'SQL'
CREATE TRIGGER trg_reco_bi BEFORE INSERT ON recommandations FOR EACH ROW
BEGIN
  DECLARE v_statut VARCHAR(20);
  SELECT statut INTO v_statut FROM diagnostics WHERE id = NEW.diagnostic_id;
  IF v_statut IS NULL OR v_statut NOT IN ('genere','en_revue') THEN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'LEXORA RG-19 : diagnostic gele, insertion refusee dans recommandations';
  END IF;
END
SQL,
            <<<'SQL'
CREATE TRIGGER trg_reco_bu BEFORE UPDATE ON recommandations FOR EACH ROW
BEGIN
  DECLARE v_statut VARCHAR(20);
  SELECT statut INTO v_statut FROM diagnostics WHERE id = OLD.diagnostic_id;
  IF NEW.diagnostic_id <> OLD.diagnostic_id OR v_statut <> 'en_revue' THEN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'LEXORA RG-19 : modification de recommandations possible seulement en revue';
  END IF;
END
SQL,
            <<<'SQL'
CREATE TRIGGER trg_reco_bd BEFORE DELETE ON recommandations FOR EACH ROW
BEGIN
  DECLARE v_statut VARCHAR(20);
  SELECT statut INTO v_statut FROM diagnostics WHERE id = OLD.diagnostic_id;
  IF v_statut <> 'en_revue' THEN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'LEXORA RG-19 : suppression dans recommandations possible seulement en revue';
  END IF;
END
SQL,
            <<<'SQL'
CREATE TRIGGER trg_versions_regles_bi BEFORE INSERT ON versions_regles FOR EACH ROW
BEGIN
  IF NEW.statut <> 'brouillon' THEN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'LEXORA RG-17 : une version de regle est creee en brouillon';
  END IF;
END
SQL,
            <<<'SQL'
CREATE TRIGGER trg_versions_regles_bu BEFORE UPDATE ON versions_regles FOR EACH ROW
BEGIN
  IF OLD.statut <> 'brouillon' THEN
    IF NOT (NEW.regle_id <=> OLD.regle_id AND NEW.numero_version <=> OLD.numero_version
            AND NEW.intitule <=> OLD.intitule AND NEW.description <=> OLD.description
            AND NEW.date_validite_debut <=> OLD.date_validite_debut) THEN
      SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'LEXORA RG-17 : contenu fige apres validation juridique';
    END IF;
  END IF;
  IF NEW.statut <> OLD.statut THEN
    IF NOT ((OLD.statut = 'brouillon' AND NEW.statut = 'validee_juridiquement')
         OR (OLD.statut = 'validee_juridiquement' AND NEW.statut IN ('active','retiree'))
         OR (OLD.statut = 'active' AND NEW.statut = 'retiree')) THEN
      SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'LEXORA RG-17 : transition de statut de regle interdite';
    END IF;
    IF NEW.statut = 'validee_juridiquement' THEN
      IF NOT EXISTS (SELECT 1 FROM regles_references WHERE version_regle_id = OLD.id)
         OR NOT EXISTS (SELECT 1 FROM actions_regles WHERE version_regle_id = OLD.id) THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'LEXORA RG-06 : une regle validee exige une source et une action';
      END IF;
    END IF;
  END IF;
END
SQL,
            <<<'SQL'
CREATE TRIGGER trg_versions_regles_bd BEFORE DELETE ON versions_regles FOR EACH ROW
BEGIN
  IF OLD.statut <> 'brouillon' THEN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'LEXORA RG-17 : seule une version brouillon peut etre supprimee';
  END IF;
END
SQL,
            <<<'SQL'
CREATE TRIGGER trg_cond_bi BEFORE INSERT ON conditions_regles FOR EACH ROW
BEGIN
  DECLARE v_statut VARCHAR(30);
  SELECT statut INTO v_statut FROM versions_regles WHERE id = NEW.version_regle_id;
  IF v_statut IS NULL OR v_statut <> 'brouillon' THEN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'LEXORA RG-17 : conditions_regles figee hors brouillon';
  END IF;
END
SQL,
            <<<'SQL'
CREATE TRIGGER trg_cond_bu BEFORE UPDATE ON conditions_regles FOR EACH ROW
BEGIN
  DECLARE v_statut VARCHAR(30);
  SELECT statut INTO v_statut FROM versions_regles WHERE id = OLD.version_regle_id;
  IF v_statut IS NULL OR v_statut <> 'brouillon' THEN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'LEXORA RG-17 : conditions_regles figee hors brouillon';
  END IF;
END
SQL,
            <<<'SQL'
CREATE TRIGGER trg_cond_bd BEFORE DELETE ON conditions_regles FOR EACH ROW
BEGIN
  DECLARE v_statut VARCHAR(30);
  SELECT statut INTO v_statut FROM versions_regles WHERE id = OLD.version_regle_id;
  IF v_statut IS NULL OR v_statut <> 'brouillon' THEN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'LEXORA RG-17 : conditions_regles figee hors brouillon';
  END IF;
END
SQL,
            <<<'SQL'
CREATE TRIGGER trg_act_bi BEFORE INSERT ON actions_regles FOR EACH ROW
BEGIN
  DECLARE v_statut VARCHAR(30);
  SELECT statut INTO v_statut FROM versions_regles WHERE id = NEW.version_regle_id;
  IF v_statut IS NULL OR v_statut <> 'brouillon' THEN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'LEXORA RG-17 : actions_regles figee hors brouillon';
  END IF;
END
SQL,
            <<<'SQL'
CREATE TRIGGER trg_act_bu BEFORE UPDATE ON actions_regles FOR EACH ROW
BEGIN
  DECLARE v_statut VARCHAR(30);
  SELECT statut INTO v_statut FROM versions_regles WHERE id = OLD.version_regle_id;
  IF v_statut IS NULL OR v_statut <> 'brouillon' THEN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'LEXORA RG-17 : actions_regles figee hors brouillon';
  END IF;
END
SQL,
            <<<'SQL'
CREATE TRIGGER trg_act_bd BEFORE DELETE ON actions_regles FOR EACH ROW
BEGIN
  DECLARE v_statut VARCHAR(30);
  SELECT statut INTO v_statut FROM versions_regles WHERE id = OLD.version_regle_id;
  IF v_statut IS NULL OR v_statut <> 'brouillon' THEN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'LEXORA RG-17 : actions_regles figee hors brouillon';
  END IF;
END
SQL,
            <<<'SQL'
CREATE TRIGGER trg_refs_bi BEFORE INSERT ON regles_references FOR EACH ROW
BEGIN
  DECLARE v_statut VARCHAR(30);
  SELECT statut INTO v_statut FROM versions_regles WHERE id = NEW.version_regle_id;
  IF v_statut IS NULL OR v_statut <> 'brouillon' THEN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'LEXORA RG-17 : regles_references figee hors brouillon';
  END IF;
END
SQL,
            <<<'SQL'
CREATE TRIGGER trg_refs_bu BEFORE UPDATE ON regles_references FOR EACH ROW
BEGIN
  DECLARE v_statut VARCHAR(30);
  SELECT statut INTO v_statut FROM versions_regles WHERE id = OLD.version_regle_id;
  IF v_statut IS NULL OR v_statut <> 'brouillon' THEN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'LEXORA RG-17 : regles_references figee hors brouillon';
  END IF;
END
SQL,
            <<<'SQL'
CREATE TRIGGER trg_refs_bd BEFORE DELETE ON regles_references FOR EACH ROW
BEGIN
  DECLARE v_statut VARCHAR(30);
  SELECT statut INTO v_statut FROM versions_regles WHERE id = OLD.version_regle_id;
  IF v_statut IS NULL OR v_statut <> 'brouillon' THEN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'LEXORA RG-17 : regles_references figee hors brouillon';
  END IF;
END
SQL,
            <<<'SQL'
CREATE TRIGGER trg_audit_bu BEFORE UPDATE ON journal_audit FOR EACH ROW
BEGIN
  SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'LEXORA : journal_audit est en insertion seule';
END
SQL,
            <<<'SQL'
CREATE TRIGGER trg_audit_bd BEFORE DELETE ON journal_audit FOR EACH ROW
BEGIN
  SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'LEXORA : journal_audit est en insertion seule';
END
SQL,
            <<<'SQL'
CREATE TRIGGER trg_dhs_bu BEFORE UPDATE ON dossier_historique_statuts FOR EACH ROW
BEGIN
  SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'LEXORA : dossier_historique_statuts est en insertion seule';
END
SQL,
            <<<'SQL'
CREATE TRIGGER trg_dhs_bd BEFORE DELETE ON dossier_historique_statuts FOR EACH ROW
BEGIN
  SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'LEXORA : dossier_historique_statuts est en insertion seule';
END
SQL,
            <<<'SQL'
CREATE TRIGGER trg_ths_bu BEFORE UPDATE ON titre_historique_statuts FOR EACH ROW
BEGIN
  SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'LEXORA : titre_historique_statuts est en insertion seule';
END
SQL,
            <<<'SQL'
CREATE TRIGGER trg_ths_bd BEFORE DELETE ON titre_historique_statuts FOR EACH ROW
BEGIN
  SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'LEXORA : titre_historique_statuts est en insertion seule';
END
SQL,
        ]);
    }

    public function down(): void
    {
        foreach (['trg_diagnostics_bu', 'trg_diagnostics_bd', 'trg_dfaits_bu', 'trg_dfaits_bd', 'trg_rdecl_bu', 'trg_rdecl_bd', 'trg_qualif_bu', 'trg_qualif_bd', 'trg_infman_bu', 'trg_infman_bd', 'trg_risq_bi', 'trg_risq_bu', 'trg_risq_bd', 'trg_reco_bi', 'trg_reco_bu', 'trg_reco_bd', 'trg_versions_regles_bi', 'trg_versions_regles_bu', 'trg_versions_regles_bd', 'trg_cond_bi', 'trg_cond_bu', 'trg_cond_bd', 'trg_act_bi', 'trg_act_bu', 'trg_act_bd', 'trg_refs_bi', 'trg_refs_bu', 'trg_refs_bd', 'trg_audit_bu', 'trg_audit_bd', 'trg_dhs_bu', 'trg_dhs_bd', 'trg_ths_bu', 'trg_ths_bd'] as $nom) {
            $this->db->query("DROP TRIGGER IF EXISTS `{$nom}`");
        }
    }
}
