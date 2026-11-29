<?php

namespace App\Database\Migrations;

use App\Database\MigrationLexora;

/**
 * Revue juridique et consentements.
 * Contenu : 4 tables.
 */
class CreateLexoraRevue extends MigrationLexora
{
    public function up(): void
    {
        $this->executer([
            <<<'SQL'
CREATE TABLE consentements (
  id         INT UNSIGNED NOT NULL AUTO_INCREMENT,
  dossier_id INT UNSIGNED NOT NULL,
  user_id    INT UNSIGNED NOT NULL,
  `type`     ENUM('ia','partage_juriste') NOT NULL,
  perimetre  JSON NULL,
  accorde_le DATETIME NOT NULL,
  retire_le  DATETIME NULL,
  actif_cle  TINYINT UNSIGNED GENERATED ALWAYS AS (IF(retire_le IS NULL, 1, NULL)) STORED,
  created_at DATETIME NULL, updated_at DATETIME NULL,
  PRIMARY KEY (id),
  UNIQUE KEY uq_consentement_actif (dossier_id, `type`, actif_cle),
  CONSTRAINT fk_consentements_dossier FOREIGN KEY (dossier_id) REFERENCES dossiers (id),
  CONSTRAINT fk_consentements_user FOREIGN KEY (user_id) REFERENCES users (id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
SQL,
            <<<'SQL'
CREATE TABLE assignations_revue (
  id                  INT UNSIGNED NOT NULL AUTO_INCREMENT,
  diagnostic_id       INT UNSIGNED NOT NULL,
  juriste_id          INT UNSIGNED NOT NULL,
  assigne_par         INT UNSIGNED NOT NULL,
  statut              ENUM('en_attente','acceptee','refusee','terminee') NOT NULL DEFAULT 'en_attente',
  declaration_conflit ENUM('aucun','declare') NOT NULL DEFAULT 'aucun',
  motif_conflit       TEXT NULL,
  date_assignation    DATETIME NOT NULL,
  date_fin            DATETIME NULL,
  actif_cle           TINYINT UNSIGNED GENERATED ALWAYS AS (IF(statut IN ('en_attente','acceptee'), 1, NULL)) STORED,
  created_at DATETIME NULL, updated_at DATETIME NULL,
  PRIMARY KEY (id),
  UNIQUE KEY uq_assignation_en_cours (diagnostic_id, actif_cle),
  CONSTRAINT fk_assign_diagnostic FOREIGN KEY (diagnostic_id) REFERENCES diagnostics (id),
  CONSTRAINT fk_assign_juriste FOREIGN KEY (juriste_id) REFERENCES users (id),
  CONSTRAINT fk_assign_par FOREIGN KEY (assigne_par) REFERENCES users (id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
SQL,
            <<<'SQL'
CREATE TABLE validations (
  id            INT UNSIGNED NOT NULL AUTO_INCREMENT,
  diagnostic_id INT UNSIGNED NOT NULL,
  juriste_id    INT UNSIGNED NOT NULL,
  decision      ENUM('valide','complements_demandes','rejete') NOT NULL,
  observations  TEXT NULL,
  date_decision DATETIME NOT NULL,
  created_at DATETIME NULL,
  PRIMARY KEY (id),
  KEY idx_validations_diag (diagnostic_id),
  CONSTRAINT fk_validations_diagnostic FOREIGN KEY (diagnostic_id) REFERENCES diagnostics (id),
  CONSTRAINT fk_validations_juriste FOREIGN KEY (juriste_id) REFERENCES users (id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
SQL,
            <<<'SQL'
CREATE TABLE observations_juridiques (
  id                  INT UNSIGNED NOT NULL AUTO_INCREMENT,
  diagnostic_id       INT UNSIGNED NOT NULL,
  auteur_id           INT UNSIGNED NOT NULL,
  regle_declenchee_id INT UNSIGNED NULL,
  risque_id           INT UNSIGNED NULL,
  recommandation_id   INT UNSIGNED NULL,
  texte               TEXT NOT NULL,
  created_at DATETIME NULL, updated_at DATETIME NULL,
  PRIMARY KEY (id),
  KEY idx_obs_diagnostic (diagnostic_id),
  CONSTRAINT chk_obs_cible CHECK (((regle_declenchee_id IS NOT NULL) + (risque_id IS NOT NULL) + (recommandation_id IS NOT NULL)) <= 1),
  CONSTRAINT fk_obs_diagnostic FOREIGN KEY (diagnostic_id) REFERENCES diagnostics (id),
  CONSTRAINT fk_obs_auteur FOREIGN KEY (auteur_id) REFERENCES users (id),
  CONSTRAINT fk_obs_regle FOREIGN KEY (regle_declenchee_id) REFERENCES regles_declenchees (id),
  CONSTRAINT fk_obs_risque FOREIGN KEY (risque_id) REFERENCES risques (id),
  CONSTRAINT fk_obs_reco FOREIGN KEY (recommandation_id) REFERENCES recommandations (id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
SQL,
        ]);
    }

    public function down(): void
    {
        $this->supprimerTables([
            'observations_juridiques',
            'validations',
            'assignations_revue',
            'consentements',
        ]);
    }
}
