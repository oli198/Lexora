<?php

namespace App\Database\Migrations;

use App\Database\MigrationLexora;

/**
 * Diagnostics, risques, recommandations, rapports.
 * Contenu : 9 tables.
 */
class CreateLexoraDiagnostics extends MigrationLexora
{
    public function up(): void
    {
        $this->executer([
            <<<'SQL'
CREATE TABLE diagnostics (
  id                   INT UNSIGNED NOT NULL AUTO_INCREMENT,
  reference            VARCHAR(40) NOT NULL,
  dossier_id           INT UNSIGNED NOT NULL,
  numero_version       SMALLINT UNSIGNED NOT NULL,
  statut               ENUM('genere','en_revue','valide','remplace') NOT NULL DEFAULT 'genere',
  niveau_risque_global ENUM('faible','modere','eleve','critique','non_evalue','a_verifier') NOT NULL,
  revue_requise        TINYINT(1) NOT NULL DEFAULT 0,
  genere_par           INT UNSIGNED NOT NULL,
  date_generation      DATETIME NOT NULL,
  version_moteur       VARCHAR(20) NOT NULL,
  remplace_par_id      INT UNSIGNED NULL,
  empreinte            CHAR(64) NOT NULL,
  created_at DATETIME NULL, updated_at DATETIME NULL,
  PRIMARY KEY (id),
  UNIQUE KEY uq_diagnostics_reference (reference),
  UNIQUE KEY uq_diagnostics_version (dossier_id, numero_version),
  KEY idx_diagnostics_dossier_statut (dossier_id, statut),
  CONSTRAINT fk_diagnostics_dossier FOREIGN KEY (dossier_id) REFERENCES dossiers (id),
  CONSTRAINT fk_diagnostics_user FOREIGN KEY (genere_par) REFERENCES users (id),
  CONSTRAINT fk_diagnostics_remplace FOREIGN KEY (remplace_par_id) REFERENCES diagnostics (id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
SQL,
            <<<'SQL'
CREATE TABLE diagnostic_motifs_revue (
  diagnostic_id INT UNSIGNED NOT NULL,
  motif         ENUM('risque_eleve_critique','point_a_verifier','demande_utilisateur','source_a_confirmer') NOT NULL,
  PRIMARY KEY (diagnostic_id, motif),
  CONSTRAINT fk_dmr_diagnostic FOREIGN KEY (diagnostic_id) REFERENCES diagnostics (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
SQL,
            <<<'SQL'
CREATE TABLE diagnostic_faits (
  id                 INT UNSIGNED NOT NULL AUTO_INCREMENT,
  diagnostic_id      INT UNSIGNED NOT NULL,
  actif_id           INT UNSIGNED NULL,
  definition_fait_id INT UNSIGNED NOT NULL,
  etat               ENUM('repondu','ne_sait_pas','non_applicable') NOT NULL,
  valeur             JSON NULL,
  provenance         ENUM('declare','justifie','verifie') NOT NULL,
  actif_cle          INT UNSIGNED GENERATED ALWAYS AS (IFNULL(actif_id, 0)) STORED,
  PRIMARY KEY (id),
  UNIQUE KEY uq_diag_faits (diagnostic_id, actif_cle, definition_fait_id),
  CONSTRAINT fk_df_diagnostic FOREIGN KEY (diagnostic_id) REFERENCES diagnostics (id),
  CONSTRAINT fk_df_actif FOREIGN KEY (actif_id) REFERENCES actifs (id),
  CONSTRAINT fk_df_fait FOREIGN KEY (definition_fait_id) REFERENCES definitions_faits (id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
SQL,
            <<<'SQL'
CREATE TABLE regles_declenchees (
  id               INT UNSIGNED NOT NULL AUTO_INCREMENT,
  diagnostic_id    INT UNSIGNED NOT NULL,
  version_regle_id INT UNSIGNED NOT NULL,
  actif_id         INT UNSIGNED NULL,
  resultat         ENUM('declenchee','indeterminee') NOT NULL,
  justification    TEXT NOT NULL,
  evaluation       JSON NOT NULL,
  actif_cle        INT UNSIGNED GENERATED ALWAYS AS (IFNULL(actif_id, 0)) STORED,
  created_at DATETIME NULL,
  PRIMARY KEY (id),
  UNIQUE KEY uq_regles_declenchees (diagnostic_id, version_regle_id, actif_cle),
  CONSTRAINT fk_rd_diagnostic FOREIGN KEY (diagnostic_id) REFERENCES diagnostics (id),
  CONSTRAINT fk_rd_version FOREIGN KEY (version_regle_id) REFERENCES versions_regles (id),
  CONSTRAINT fk_rd_actif FOREIGN KEY (actif_id) REFERENCES actifs (id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
SQL,
            <<<'SQL'
CREATE TABLE informations_manquantes (
  id                  INT UNSIGNED NOT NULL AUTO_INCREMENT,
  diagnostic_id       INT UNSIGNED NOT NULL,
  actif_id            INT UNSIGNED NULL,
  nature              ENUM('fait','document') NOT NULL,
  definition_fait_id  INT UNSIGNED NULL,
  type_document_id    INT UNSIGNED NULL,
  regle_declenchee_id INT UNSIGNED NULL,
  message             TEXT NULL,
  created_at DATETIME NULL,
  PRIMARY KEY (id),
  KEY idx_im_diagnostic (diagnostic_id),
  CONSTRAINT chk_im_nature CHECK ((nature = 'fait' AND definition_fait_id IS NOT NULL) OR (nature = 'document' AND type_document_id IS NOT NULL)),
  CONSTRAINT fk_im_diagnostic FOREIGN KEY (diagnostic_id) REFERENCES diagnostics (id),
  CONSTRAINT fk_im_actif FOREIGN KEY (actif_id) REFERENCES actifs (id),
  CONSTRAINT fk_im_fait FOREIGN KEY (definition_fait_id) REFERENCES definitions_faits (id),
  CONSTRAINT fk_im_type_doc FOREIGN KEY (type_document_id) REFERENCES types_documents (id),
  CONSTRAINT fk_im_regle FOREIGN KEY (regle_declenchee_id) REFERENCES regles_declenchees (id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
SQL,
            <<<'SQL'
CREATE TABLE qualifications (
  id                  INT UNSIGNED NOT NULL AUTO_INCREMENT,
  diagnostic_id       INT UNSIGNED NOT NULL,
  actif_id            INT UNSIGNED NOT NULL,
  type_protection_id  INT UNSIGNED NOT NULL,
  conclusion          ENUM('potentielle','a_verifier','douteuse','ecartee') NOT NULL,
  regle_declenchee_id INT UNSIGNED NOT NULL,
  created_at DATETIME NULL,
  PRIMARY KEY (id),
  UNIQUE KEY uq_qualifications (regle_declenchee_id, type_protection_id),
  KEY idx_qualifications_diag_actif (diagnostic_id, actif_id),
  CONSTRAINT fk_q_diagnostic FOREIGN KEY (diagnostic_id) REFERENCES diagnostics (id),
  CONSTRAINT fk_q_actif FOREIGN KEY (actif_id) REFERENCES actifs (id),
  CONSTRAINT fk_q_type FOREIGN KEY (type_protection_id) REFERENCES types_protection (id),
  CONSTRAINT fk_q_regle FOREIGN KEY (regle_declenchee_id) REFERENCES regles_declenchees (id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
SQL,
            <<<'SQL'
CREATE TABLE risques (
  id                  INT UNSIGNED NOT NULL AUTO_INCREMENT,
  diagnostic_id       INT UNSIGNED NOT NULL,
  actif_id            INT UNSIGNED NULL,
  type_risque_id      INT UNSIGNED NOT NULL,
  regle_declenchee_id INT UNSIGNED NOT NULL,
  probabilite         TINYINT UNSIGNED NULL,
  impact              TINYINT UNSIGNED NULL,
  score               TINYINT UNSIGNED GENERATED ALWAYS AS (probabilite * impact) STORED,
  niveau              ENUM('faible','modere','eleve','critique','non_evalue','a_verifier') NOT NULL,
  justification       TEXT NOT NULL,
  modifie_par_juriste TINYINT(1) NOT NULL DEFAULT 0,
  created_at DATETIME NULL, updated_at DATETIME NULL,
  PRIMARY KEY (id),
  KEY idx_risques_diag_niveau (diagnostic_id, niveau),
  CONSTRAINT chk_risques_plage CHECK ((probabilite IS NULL OR probabilite BETWEEN 1 AND 5) AND (impact IS NULL OR impact BETWEEN 1 AND 5)),
  CONSTRAINT chk_risques_niveau CHECK (
       (probabilite IS NULL AND impact IS NULL AND niveau IN ('non_evalue','a_verifier'))
    OR (probabilite IS NOT NULL AND impact IS NOT NULL AND niveau IN ('faible','modere','eleve','critique'))),
  CONSTRAINT fk_risques_diagnostic FOREIGN KEY (diagnostic_id) REFERENCES diagnostics (id),
  CONSTRAINT fk_risques_actif FOREIGN KEY (actif_id) REFERENCES actifs (id),
  CONSTRAINT fk_risques_type FOREIGN KEY (type_risque_id) REFERENCES types_risques (id),
  CONSTRAINT fk_risques_regle FOREIGN KEY (regle_declenchee_id) REFERENCES regles_declenchees (id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
SQL,
            <<<'SQL'
CREATE TABLE recommandations (
  id                    INT UNSIGNED NOT NULL AUTO_INCREMENT,
  diagnostic_id         INT UNSIGNED NOT NULL,
  regle_declenchee_id   INT UNSIGNED NULL,
  risque_id             INT UNSIGNED NULL,
  actif_id              INT UNSIGNED NULL,
  type                  ENUM('demarche','document','contrat','autorisation','prevention','verification') NOT NULL,
  libelle               VARCHAR(255) NOT NULL,
  description           TEXT NULL,
  priorite              ENUM('basse','moyenne','haute','critique') NOT NULL,
  organisme_id          INT UNSIGNED NULL,
  delai_indicatif_jours SMALLINT UNSIGNED NULL,
  origine               ENUM('moteur','juriste') NOT NULL DEFAULT 'moteur',
  ordre                 SMALLINT UNSIGNED NULL,
  created_at DATETIME NULL, updated_at DATETIME NULL,
  PRIMARY KEY (id),
  KEY idx_reco_diagnostic (diagnostic_id),
  CONSTRAINT chk_reco_origine CHECK (origine = 'juriste' OR regle_declenchee_id IS NOT NULL),
  CONSTRAINT fk_reco_diagnostic FOREIGN KEY (diagnostic_id) REFERENCES diagnostics (id),
  CONSTRAINT fk_reco_regle FOREIGN KEY (regle_declenchee_id) REFERENCES regles_declenchees (id),
  CONSTRAINT fk_reco_risque FOREIGN KEY (risque_id) REFERENCES risques (id),
  CONSTRAINT fk_reco_actif FOREIGN KEY (actif_id) REFERENCES actifs (id),
  CONSTRAINT fk_reco_organisme FOREIGN KEY (organisme_id) REFERENCES organismes (id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
SQL,
            <<<'SQL'
CREATE TABLE rapports (
  id                 INT UNSIGNED NOT NULL AUTO_INCREMENT,
  reference          VARCHAR(40)  NOT NULL,
  diagnostic_id      INT UNSIGNED NOT NULL,
  numero_version     SMALLINT UNSIGNED NOT NULL,
  chemin_relatif     VARCHAR(255) NOT NULL,
  empreinte          CHAR(64)     NOT NULL,
  taille_octets      INT UNSIGNED NOT NULL,
  mention_validation ENUM('non_valide','valide_juriste') NOT NULL,
  genere_par         INT UNSIGNED NOT NULL,
  date_generation    DATETIME NOT NULL,
  created_at DATETIME NULL, updated_at DATETIME NULL,
  PRIMARY KEY (id),
  UNIQUE KEY uq_rapports_reference (reference),
  UNIQUE KEY uq_rapports_version (diagnostic_id, numero_version),
  CONSTRAINT fk_rapports_diagnostic FOREIGN KEY (diagnostic_id) REFERENCES diagnostics (id),
  CONSTRAINT fk_rapports_user FOREIGN KEY (genere_par) REFERENCES users (id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
SQL,
        ]);
    }

    public function down(): void
    {
        $this->supprimerTables([
            'rapports',
            'recommandations',
            'risques',
            'qualifications',
            'informations_manquantes',
            'regles_declenchees',
            'diagnostic_faits',
            'diagnostic_motifs_revue',
            'diagnostics',
        ]);
    }
}
