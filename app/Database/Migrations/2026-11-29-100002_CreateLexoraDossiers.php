<?php

namespace App\Database\Migrations;

use App\Database\MigrationLexora;

/**
 * Dossiers, actifs, parties, titres de propriété intellectuelle.
 * Contenu : 8 tables.
 */
class CreateLexoraDossiers extends MigrationLexora
{
    public function up(): void
    {
        $this->executer([
            <<<'SQL'
CREATE TABLE dossiers (
  id               INT UNSIGNED NOT NULL AUTO_INCREMENT,
  reference        VARCHAR(30)  NOT NULL,
  proprietaire_id  INT UNSIGNED NOT NULL,
  organisation_id  INT UNSIGNED NULL,
  juridiction_id   INT UNSIGNED NOT NULL,
  nom              VARCHAR(190) NOT NULL,
  description      TEXT NULL,
  nature_creations VARCHAR(255) NULL,
  objectifs        TEXT NULL,
  secteur_activite VARCHAR(150) NULL,
  statut           ENUM('brouillon','en_cours_analyse','a_completer','diagnostic_genere','en_attente_validation','valide_juriste','en_cours_regularisation','archive') NOT NULL DEFAULT 'brouillon',
  created_at DATETIME NULL, updated_at DATETIME NULL, deleted_at DATETIME NULL,
  PRIMARY KEY (id),
  UNIQUE KEY uq_dossiers_reference (reference),
  KEY idx_dossiers_proprietaire_statut (proprietaire_id, statut),
  CONSTRAINT fk_dossiers_proprietaire FOREIGN KEY (proprietaire_id) REFERENCES users (id),
  CONSTRAINT fk_dossiers_organisation FOREIGN KEY (organisation_id) REFERENCES organisations (id) ON DELETE SET NULL,
  CONSTRAINT fk_dossiers_juridiction FOREIGN KEY (juridiction_id) REFERENCES juridictions (id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
SQL,
            <<<'SQL'
CREATE TABLE dossier_historique_statuts (
  id              INT UNSIGNED NOT NULL AUTO_INCREMENT,
  dossier_id      INT UNSIGNED NOT NULL,
  ancien_statut   ENUM('brouillon','en_cours_analyse','a_completer','diagnostic_genere','en_attente_validation','valide_juriste','en_cours_regularisation','archive') NULL,
  nouveau_statut  ENUM('brouillon','en_cours_analyse','a_completer','diagnostic_genere','en_attente_validation','valide_juriste','en_cours_regularisation','archive') NOT NULL,
  motif           VARCHAR(255) NULL,
  change_par      INT UNSIGNED NULL,
  date_changement DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  KEY idx_dhs_dossier (dossier_id, date_changement),
  CONSTRAINT fk_dhs_dossier FOREIGN KEY (dossier_id) REFERENCES dossiers (id),
  CONSTRAINT fk_dhs_user FOREIGN KEY (change_par) REFERENCES users (id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
SQL,
            <<<'SQL'
CREATE TABLE parties (
  id          INT UNSIGNED NOT NULL AUTO_INCREMENT,
  dossier_id  INT UNSIGNED NOT NULL,
  type_partie ENUM('physique','morale') NOT NULL,
  nom         VARCHAR(190) NOT NULL,
  prenom      VARCHAR(100) NULL,
  email       VARCHAR(190) NULL,
  telephone   VARCHAR(30)  NULL,
  adresse     VARCHAR(255) NULL,
  notes       TEXT NULL,
  created_at DATETIME NULL, updated_at DATETIME NULL, deleted_at DATETIME NULL,
  PRIMARY KEY (id),
  UNIQUE KEY uq_parties_dossier_id (dossier_id, id),
  CONSTRAINT fk_parties_dossier FOREIGN KEY (dossier_id) REFERENCES dossiers (id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
SQL,
            <<<'SQL'
CREATE TABLE actifs (
  id                        INT UNSIGNED NOT NULL AUTO_INCREMENT,
  dossier_id                INT UNSIGNED NOT NULL,
  categorie_id              INT UNSIGNED NOT NULL,
  nom                       VARCHAR(190) NOT NULL,
  description               TEXT NULL,
  niveau_confidentialite    ENUM('standard','confidentiel') NOT NULL DEFAULT 'standard',
  date_creation             DATE NULL,
  precision_date            ENUM('exacte','mois','annee','inconnue') NOT NULL DEFAULT 'inconnue',
  statut_publication        ENUM('non_publie','divulgue_confidentiel','publie','inconnu') NOT NULL DEFAULT 'inconnu',
  date_premiere_publication DATE NULL,
  created_at DATETIME NULL, updated_at DATETIME NULL, deleted_at DATETIME NULL,
  PRIMARY KEY (id),
  UNIQUE KEY uq_actifs_dossier_id (dossier_id, id),
  KEY idx_actifs_dossier_categorie (dossier_id, categorie_id),
  CONSTRAINT fk_actifs_dossier FOREIGN KEY (dossier_id) REFERENCES dossiers (id),
  CONSTRAINT fk_actifs_categorie FOREIGN KEY (categorie_id) REFERENCES categories_actifs (id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
SQL,
            <<<'SQL'
CREATE TABLE actif_parties (
  id           INT UNSIGNED NOT NULL AUTO_INCREMENT,
  dossier_id   INT UNSIGNED NOT NULL,
  actif_id     INT UNSIGNED NOT NULL,
  partie_id    INT UNSIGNED NOT NULL,
  role_id      INT UNSIGNED NOT NULL,
  lien_emploi  ENUM('salarie','prestataire','independant','collaboration','aucun','inconnu') NOT NULL DEFAULT 'inconnu',
  contrat_id   INT UNSIGNED NULL,
  observations TEXT NULL,
  created_at DATETIME NULL, updated_at DATETIME NULL,
  PRIMARY KEY (id),
  UNIQUE KEY uq_actif_parties (actif_id, partie_id, role_id),
  CONSTRAINT fk_ap_actif  FOREIGN KEY (dossier_id, actif_id)  REFERENCES actifs  (dossier_id, id),
  CONSTRAINT fk_ap_partie FOREIGN KEY (dossier_id, partie_id) REFERENCES parties (dossier_id, id),
  CONSTRAINT fk_ap_role   FOREIGN KEY (role_id) REFERENCES roles_parties (id),
  CONSTRAINT fk_ap_contrat FOREIGN KEY (dossier_id, contrat_id) REFERENCES contrats (dossier_id, id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
SQL,
            <<<'SQL'
CREATE TABLE titres_pi (
  id                     INT UNSIGNED NOT NULL AUTO_INCREMENT,
  actif_id               INT UNSIGNED NOT NULL,
  type_protection_id     INT UNSIGNED NOT NULL,
  organisme_id           INT UNSIGNED NOT NULL,
  reference_depot        VARCHAR(100) NULL,
  numero_enregistrement  VARCHAR(100) NULL,
  statut_admin           ENUM('non_depose','depose','examine','enregistre','refuse','renouvellement_du','decheu_expire','cede') NOT NULL DEFAULT 'non_depose',
  date_statut            DATE NULL,
  date_depot             DATE NULL,
  date_enregistrement    DATE NULL,
  date_expiration        DATE NULL,
  classes_produits       VARCHAR(255) NULL,
  derniere_utilisation   DATE NULL,
  inscrit_registre_special TINYINT(1) NOT NULL DEFAULT 0,
  reference_inscription  VARCHAR(100) NULL,
  saisi_par              INT UNSIGNED NOT NULL,
  created_at DATETIME NULL, updated_at DATETIME NULL,
  PRIMARY KEY (id),
  KEY idx_titres_actif (actif_id),
  KEY idx_titres_expiration (date_expiration),
  CONSTRAINT chk_titres_dates CHECK (date_expiration IS NULL OR date_depot IS NULL OR date_expiration >= date_depot),
  CONSTRAINT fk_titres_actif FOREIGN KEY (actif_id) REFERENCES actifs (id),
  CONSTRAINT fk_titres_type FOREIGN KEY (type_protection_id) REFERENCES types_protection (id),
  CONSTRAINT fk_titres_organisme FOREIGN KEY (organisme_id) REFERENCES organismes (id),
  CONSTRAINT fk_titres_saisi_par FOREIGN KEY (saisi_par) REFERENCES users (id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
SQL,
            <<<'SQL'
CREATE TABLE titre_historique_statuts (
  id              INT UNSIGNED NOT NULL AUTO_INCREMENT,
  titre_id        INT UNSIGNED NOT NULL,
  ancien_statut   ENUM('non_depose','depose','examine','enregistre','refuse','renouvellement_du','decheu_expire','cede') NULL,
  nouveau_statut  ENUM('non_depose','depose','examine','enregistre','refuse','renouvellement_du','decheu_expire','cede') NOT NULL,
  date_changement DATE NOT NULL,
  saisi_par       INT UNSIGNED NULL,
  observation     TEXT NULL,
  PRIMARY KEY (id),
  KEY idx_ths_titre (titre_id),
  CONSTRAINT fk_ths_titre FOREIGN KEY (titre_id) REFERENCES titres_pi (id),
  CONSTRAINT fk_ths_user FOREIGN KEY (saisi_par) REFERENCES users (id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
SQL,
            <<<'SQL'
CREATE TABLE dependances_logicielles (
  id                 INT UNSIGNED NOT NULL AUTO_INCREMENT,
  actif_id           INT UNSIGNED NOT NULL,
  nom                VARCHAR(190) NOT NULL,
  version            VARCHAR(50)  NOT NULL DEFAULT '',
  licence_declaree   VARCHAR(100) NULL,
  statut_licence     ENUM('non_verifiee','conforme','non_conforme','a_clarifier') NOT NULL DEFAULT 'non_verifiee',
  url_source         VARCHAR(255) NULL,
  date_verification  DATE NULL,
  verifie_par        INT UNSIGNED NULL,
  created_at DATETIME NULL, updated_at DATETIME NULL,
  PRIMARY KEY (id),
  UNIQUE KEY uq_dependances (actif_id, nom, version),
  CONSTRAINT fk_dependances_actif FOREIGN KEY (actif_id) REFERENCES actifs (id),
  CONSTRAINT fk_dependances_user FOREIGN KEY (verifie_par) REFERENCES users (id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
SQL,
        ]);
    }

    public function down(): void
    {
        $this->supprimerTables([
            'dependances_logicielles',
            'titre_historique_statuts',
            'titres_pi',
            'actif_parties',
            'actifs',
            'parties',
            'dossier_historique_statuts',
            'dossiers',
        ]);
    }
}
