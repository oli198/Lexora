<?php

namespace App\Database\Migrations;

use App\Database\MigrationLexora;

/**
 * Utilisateurs (compatibles Shield), juridictions, organismes, organisations, profils, référentiels.
 * Contenu : 8 tables (+ users si absente).
 */
class CreateLexoraFondations extends MigrationLexora
{
    public function up(): void
    {
        $this->executer([
            <<<'SQL'
CREATE TABLE IF NOT EXISTS users (
  id             INT UNSIGNED NOT NULL AUTO_INCREMENT,
  username       VARCHAR(30)  NULL,
  status         VARCHAR(255) NULL,
  status_message VARCHAR(255) NULL,
  active         TINYINT(1)   NOT NULL DEFAULT 0,
  last_active    DATETIME     NULL,
  created_at     DATETIME     NULL,
  updated_at     DATETIME     NULL,
  deleted_at     DATETIME     NULL,
  PRIMARY KEY (id),
  UNIQUE KEY username (username)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
SQL,
            <<<'SQL'
CREATE TABLE juridictions (
  id            INT UNSIGNED NOT NULL AUTO_INCREMENT,
  code          VARCHAR(10)  NOT NULL,
  nom           VARCHAR(120) NOT NULL,
  est_nationale TINYINT(1)   NOT NULL DEFAULT 1,
  created_at    DATETIME NULL, updated_at DATETIME NULL,
  PRIMARY KEY (id),
  UNIQUE KEY uq_juridictions_code (code)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
SQL,
            <<<'SQL'
CREATE TABLE organismes (
  id            INT UNSIGNED NOT NULL AUTO_INCREMENT,
  code          VARCHAR(20)  NOT NULL,
  nom           VARCHAR(190) NOT NULL,
  competence    ENUM('propriete_industrielle','droit_auteur','international') NOT NULL,
  description   TEXT NULL,
  site_web      VARCHAR(255) NULL,
  juridiction_id INT UNSIGNED NULL,
  created_at    DATETIME NULL, updated_at DATETIME NULL,
  PRIMARY KEY (id),
  UNIQUE KEY uq_organismes_code (code),
  CONSTRAINT fk_organismes_juridiction FOREIGN KEY (juridiction_id) REFERENCES juridictions (id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
SQL,
            <<<'SQL'
CREATE TABLE organisations (
  id               INT UNSIGNED NOT NULL AUTO_INCREMENT,
  nom              VARCHAR(190) NOT NULL,
  forme_juridique  VARCHAR(100) NULL,
  secteur_activite VARCHAR(150) NULL,
  adresse          VARCHAR(255) NULL,
  juridiction_id   INT UNSIGNED NOT NULL,
  cree_par         INT UNSIGNED NOT NULL,
  created_at DATETIME NULL, updated_at DATETIME NULL, deleted_at DATETIME NULL,
  PRIMARY KEY (id),
  CONSTRAINT fk_organisations_juridiction FOREIGN KEY (juridiction_id) REFERENCES juridictions (id),
  CONSTRAINT fk_organisations_cree_par FOREIGN KEY (cree_par) REFERENCES users (id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
SQL,
            <<<'SQL'
CREATE TABLE profils (
  id               INT UNSIGNED NOT NULL AUTO_INCREMENT,
  user_id          INT UNSIGNED NOT NULL,
  type_profil      ENUM('entrepreneur','startup','pme','grande_entreprise','developpeur','artiste','createur_contenu','designer','inventeur','producteur','juriste','autre') NOT NULL,
  nom              VARCHAR(100) NOT NULL,
  prenom           VARCHAR(100) NOT NULL,
  telephone        VARCHAR(30)  NULL,
  secteur_activite VARCHAR(150) NULL,
  juridiction_id   INT UNSIGNED NOT NULL,
  organisation_id  INT UNSIGNED NULL,
  langue           CHAR(2) NOT NULL DEFAULT 'fr',
  created_at DATETIME NULL, updated_at DATETIME NULL,
  PRIMARY KEY (id),
  UNIQUE KEY uq_profils_user (user_id),
  CONSTRAINT fk_profils_user FOREIGN KEY (user_id) REFERENCES users (id),
  CONSTRAINT fk_profils_juridiction FOREIGN KEY (juridiction_id) REFERENCES juridictions (id),
  CONSTRAINT fk_profils_organisation FOREIGN KEY (organisation_id) REFERENCES organisations (id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
SQL,
            <<<'SQL'
CREATE TABLE organisation_membres (
  organisation_id INT UNSIGNED NOT NULL,
  user_id         INT UNSIGNED NOT NULL,
  droit           ENUM('lecture','edition','gestion') NOT NULL,
  created_at DATETIME NULL, updated_at DATETIME NULL,
  PRIMARY KEY (organisation_id, user_id),
  CONSTRAINT fk_orgmembres_org FOREIGN KEY (organisation_id) REFERENCES organisations (id) ON DELETE CASCADE,
  CONSTRAINT fk_orgmembres_user FOREIGN KEY (user_id) REFERENCES users (id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
SQL,
            <<<'SQL'
CREATE TABLE categories_actifs (
  id          INT UNSIGNED NOT NULL AUTO_INCREMENT,
  code        VARCHAR(50)  NOT NULL,
  libelle     VARCHAR(150) NOT NULL,
  famille     ENUM('propriete_industrielle','droit_auteur','droits_voisins','transversal') NOT NULL,
  description TEXT NULL,
  ordre       SMALLINT UNSIGNED NULL,
  actif       TINYINT(1) NOT NULL DEFAULT 1,
  created_at DATETIME NULL, updated_at DATETIME NULL,
  PRIMARY KEY (id),
  UNIQUE KEY uq_categories_actifs_code (code)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
SQL,
            <<<'SQL'
CREATE TABLE types_protection (
  id                       INT UNSIGNED NOT NULL AUTO_INCREMENT,
  code                     VARCHAR(50)  NOT NULL,
  libelle                  VARCHAR(150) NOT NULL,
  famille                  ENUM('propriete_industrielle','droit_auteur','droits_voisins','transversal') NOT NULL,
  necessite_enregistrement TINYINT(1) NOT NULL DEFAULT 0,
  organisme_id             INT UNSIGNED NULL,
  created_at DATETIME NULL, updated_at DATETIME NULL,
  PRIMARY KEY (id),
  UNIQUE KEY uq_types_protection_code (code),
  CONSTRAINT fk_types_protection_organisme FOREIGN KEY (organisme_id) REFERENCES organismes (id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
SQL,
            <<<'SQL'
CREATE TABLE roles_parties (
  id          INT UNSIGNED NOT NULL AUTO_INCREMENT,
  code        VARCHAR(50)  NOT NULL,
  libelle     VARCHAR(150) NOT NULL,
  famille     ENUM('propriete_industrielle','droit_auteur','droits_voisins','transversal') NOT NULL,
  description TEXT NULL,
  created_at DATETIME NULL, updated_at DATETIME NULL,
  PRIMARY KEY (id),
  UNIQUE KEY uq_roles_parties_code (code)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
SQL,
        ]);
    }

    public function down(): void
    {
        $this->supprimerTables([
            'roles_parties',
            'types_protection',
            'categories_actifs',
            'organisation_membres',
            'profils',
            'organisations',
            'organismes',
            'juridictions',
        ]);
    }
}
