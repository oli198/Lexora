<?php

namespace App\Database\Migrations;

use App\Database\MigrationLexora;

/**
 * Documents et contrats.
 * Contenu : 7 tables.
 */
class CreateLexoraDocuments extends MigrationLexora
{
    public function up(): void
    {
        $this->executer([
            <<<'SQL'
CREATE TABLE types_documents (
  id          INT UNSIGNED NOT NULL AUTO_INCREMENT,
  code        VARCHAR(50)  NOT NULL,
  libelle     VARCHAR(150) NOT NULL,
  categorie   ENUM('preuve_creation','contrat','justificatif','correspondance_organisme','autre') NOT NULL,
  description TEXT NULL,
  created_at DATETIME NULL, updated_at DATETIME NULL,
  PRIMARY KEY (id),
  UNIQUE KEY uq_types_documents_code (code)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
SQL,
            <<<'SQL'
CREATE TABLE documents (
  id                 INT UNSIGNED NOT NULL AUTO_INCREMENT,
  dossier_id         INT UNSIGNED NOT NULL,
  type_document_id   INT UNSIGNED NOT NULL,
  titre              VARCHAR(190) NOT NULL,
  nom_original       VARCHAR(255) NOT NULL,
  nom_stockage       CHAR(40)     NOT NULL,
  chemin_relatif     VARCHAR(255) NOT NULL,
  extension          VARCHAR(10)  NOT NULL,
  type_mime          VARCHAR(100) NOT NULL,
  taille_octets      INT UNSIGNED NOT NULL,
  empreinte_sha256   CHAR(64)     NOT NULL,
  document_parent_id INT UNSIGNED NULL,
  numero_version     SMALLINT UNSIGNED NOT NULL DEFAULT 1,
  confidentialite    ENUM('standard','confidentiel') NOT NULL DEFAULT 'standard',
  date_document      DATE NULL,
  televerse_par      INT UNSIGNED NOT NULL,
  created_at DATETIME NULL, updated_at DATETIME NULL, deleted_at DATETIME NULL,
  PRIMARY KEY (id),
  UNIQUE KEY uq_documents_stockage (nom_stockage),
  UNIQUE KEY uq_documents_dossier_id (dossier_id, id),
  KEY idx_documents_dossier_type (dossier_id, type_document_id),
  CONSTRAINT fk_documents_dossier FOREIGN KEY (dossier_id) REFERENCES dossiers (id),
  CONSTRAINT fk_documents_type FOREIGN KEY (type_document_id) REFERENCES types_documents (id),
  CONSTRAINT fk_documents_parent FOREIGN KEY (document_parent_id) REFERENCES documents (id) ON DELETE SET NULL,
  CONSTRAINT fk_documents_user FOREIGN KEY (televerse_par) REFERENCES users (id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
SQL,
            <<<'SQL'
CREATE TABLE document_actifs (
  dossier_id  INT UNSIGNED NOT NULL,
  document_id INT UNSIGNED NOT NULL,
  actif_id    INT UNSIGNED NOT NULL,
  created_at DATETIME NULL,
  PRIMARY KEY (document_id, actif_id),
  CONSTRAINT fk_da_document FOREIGN KEY (dossier_id, document_id) REFERENCES documents (dossier_id, id),
  CONSTRAINT fk_da_actif FOREIGN KEY (dossier_id, actif_id) REFERENCES actifs (dossier_id, id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
SQL,
            <<<'SQL'
CREATE TABLE contrats (
  id                      INT UNSIGNED NOT NULL AUTO_INCREMENT,
  dossier_id              INT UNSIGNED NOT NULL,
  document_id             INT UNSIGNED NULL,
  type_contrat            ENUM('cession','licence','autorisation_exploitation','prestation','travail','licence_informatique','commande_publicite','autre') NOT NULL,
  intitule                VARCHAR(190) NOT NULL,
  date_signature          DATE NULL,
  date_debut              DATE NULL,
  date_fin                DATE NULL,
  reconduction_tacite     TINYINT(1) NOT NULL DEFAULT 0,
  territoire              VARCHAR(190) NULL,
  exclusif                TINYINT(1) NULL,
  restrictions            TEXT NULL,
  forme_ecrite            TINYINT(1) NOT NULL DEFAULT 0,
  signe                   TINYINT(1) NOT NULL DEFAULT 0,
  transcrit_organisme     TINYINT(1) NOT NULL DEFAULT 0,
  reference_transcription VARCHAR(100) NULL,
  date_transcription      DATE NULL,
  statut                  ENUM('brouillon','actif','expire','resilie') NOT NULL DEFAULT 'brouillon',
  created_at DATETIME NULL, updated_at DATETIME NULL, deleted_at DATETIME NULL,
  PRIMARY KEY (id),
  UNIQUE KEY uq_contrats_dossier_id (dossier_id, id),
  KEY idx_contrats_fin (date_fin),
  CONSTRAINT chk_contrats_dates CHECK (date_fin IS NULL OR date_debut IS NULL OR date_fin >= date_debut),
  CONSTRAINT fk_contrats_dossier FOREIGN KEY (dossier_id) REFERENCES dossiers (id),
  CONSTRAINT fk_contrats_document FOREIGN KEY (document_id) REFERENCES documents (id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
SQL,
            <<<'SQL'
CREATE TABLE contrat_parties (
  dossier_id   INT UNSIGNED NOT NULL,
  contrat_id   INT UNSIGNED NOT NULL,
  partie_id    INT UNSIGNED NOT NULL,
  role_contrat ENUM('donneur_licence','preneur_licence','cedant','cessionnaire','prestataire','client','employeur','salarie','autre') NOT NULL,
  created_at DATETIME NULL,
  PRIMARY KEY (contrat_id, partie_id, role_contrat),
  CONSTRAINT fk_cp_contrat FOREIGN KEY (dossier_id, contrat_id) REFERENCES contrats (dossier_id, id),
  CONSTRAINT fk_cp_partie FOREIGN KEY (dossier_id, partie_id) REFERENCES parties (dossier_id, id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
SQL,
            <<<'SQL'
CREATE TABLE contrat_actifs (
  dossier_id INT UNSIGNED NOT NULL,
  contrat_id INT UNSIGNED NOT NULL,
  actif_id   INT UNSIGNED NOT NULL,
  created_at DATETIME NULL,
  PRIMARY KEY (contrat_id, actif_id),
  CONSTRAINT fk_ca_contrat FOREIGN KEY (dossier_id, contrat_id) REFERENCES contrats (dossier_id, id),
  CONSTRAINT fk_ca_actif FOREIGN KEY (dossier_id, actif_id) REFERENCES actifs (dossier_id, id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
SQL,
            <<<'SQL'
CREATE TABLE reponses (
  id                 INT UNSIGNED NOT NULL AUTO_INCREMENT,
  dossier_id         INT UNSIGNED NOT NULL,
  actif_id           INT UNSIGNED NULL,
  question_id        INT UNSIGNED NOT NULL,
  definition_fait_id INT UNSIGNED NOT NULL,
  etat               ENUM('repondu','ne_sait_pas','non_applicable') NOT NULL,
  valeur             JSON NULL,
  provenance         ENUM('declare','justifie','verifie') NOT NULL DEFAULT 'declare',
  document_id        INT UNSIGNED NULL,
  verifie_par        INT UNSIGNED NULL,
  date_verification  DATETIME NULL,
  saisi_par          INT UNSIGNED NOT NULL,
  actif_cle          INT UNSIGNED GENERATED ALWAYS AS (IFNULL(actif_id, 0)) STORED,
  created_at DATETIME NULL, updated_at DATETIME NULL,
  PRIMARY KEY (id),
  UNIQUE KEY uq_reponses_fait (dossier_id, actif_cle, definition_fait_id),
  KEY idx_reponses_question (question_id),
  CONSTRAINT chk_reponses_valeur CHECK ((etat = 'repondu' AND valeur IS NOT NULL) OR (etat <> 'repondu' AND valeur IS NULL)),
  CONSTRAINT chk_reponses_verifie CHECK (provenance <> 'verifie' OR verifie_par IS NOT NULL),
  CONSTRAINT fk_reponses_dossier FOREIGN KEY (dossier_id) REFERENCES dossiers (id),
  CONSTRAINT fk_reponses_actif FOREIGN KEY (dossier_id, actif_id) REFERENCES actifs (dossier_id, id),
  CONSTRAINT fk_reponses_question FOREIGN KEY (question_id) REFERENCES questions (id),
  CONSTRAINT fk_reponses_fait FOREIGN KEY (definition_fait_id) REFERENCES definitions_faits (id),
  CONSTRAINT fk_reponses_document FOREIGN KEY (dossier_id, document_id) REFERENCES documents (dossier_id, id),
  CONSTRAINT fk_reponses_verifie FOREIGN KEY (verifie_par) REFERENCES users (id),
  CONSTRAINT fk_reponses_saisi FOREIGN KEY (saisi_par) REFERENCES users (id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
SQL,
        ]);
    }

    public function down(): void
    {
        $this->supprimerTables([
            'reponses',
            'contrat_actifs',
            'contrat_parties',
            'contrats',
            'document_actifs',
            'documents',
            'types_documents',
        ]);
    }
}
