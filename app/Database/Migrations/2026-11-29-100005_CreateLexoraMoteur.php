<?php

namespace App\Database\Migrations;

use App\Database\MigrationLexora;

/**
 * Textes juridiques et moteur de règles.
 * Contenu : 11 tables.
 */
class CreateLexoraMoteur extends MigrationLexora
{
    public function up(): void
    {
        $this->executer([
            <<<'SQL'
CREATE TABLE textes_juridiques (
  id                  INT UNSIGNED NOT NULL AUTO_INCREMENT,
  code                VARCHAR(40)  NOT NULL,
  intitule            VARCHAR(255) NOT NULL,
  type_texte          ENUM('constitution','ordonnance','loi','decret','arrete','convention','autre') NOT NULL,
  numero              VARCHAR(30)  NULL,
  juridiction_id      INT UNSIGNED NOT NULL,
  domaine             ENUM('propriete_industrielle','droit_auteur','droits_voisins','institutionnel','international') NOT NULL,
  date_adoption       DATE NULL,
  date_promulgation   DATE NULL,
  date_entree_vigueur DATE NULL,
  reference_jo        VARCHAR(100) NULL,
  url_officielle      VARCHAR(255) NULL,
  statut_vigueur      ENUM('en_vigueur','a_confirmer','abroge','projet') NOT NULL,
  statut_verification ENUM('verifie','partiel','non_verifie') NOT NULL,
  date_consultation   DATE NULL,
  version_label       VARCHAR(50)  NULL,
  remplace_texte_id   INT UNSIGNED NULL,
  notes               TEXT NULL,
  created_at DATETIME NULL, updated_at DATETIME NULL,
  PRIMARY KEY (id),
  UNIQUE KEY uq_textes_code (code),
  CONSTRAINT fk_textes_juridiction FOREIGN KEY (juridiction_id) REFERENCES juridictions (id),
  CONSTRAINT fk_textes_remplace FOREIGN KEY (remplace_texte_id) REFERENCES textes_juridiques (id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
SQL,
            <<<'SQL'
CREATE TABLE articles_juridiques (
  id                  INT UNSIGNED NOT NULL AUTO_INCREMENT,
  texte_id            INT UNSIGNED NOT NULL,
  numero              VARCHAR(20)  NOT NULL,
  intitule            VARCHAR(255) NULL,
  contenu             MEDIUMTEXT NULL,
  resume              TEXT NULL,
  statut_verification ENUM('verifie','partiel','non_verifie') NOT NULL DEFAULT 'non_verifie',
  date_consultation   DATE NULL,
  mots_cles           VARCHAR(255) NULL,
  created_at DATETIME NULL, updated_at DATETIME NULL,
  PRIMARY KEY (id),
  UNIQUE KEY uq_articles_texte_numero (texte_id, numero),
  FULLTEXT KEY ft_articles (contenu, resume, mots_cles),
  CONSTRAINT fk_articles_texte FOREIGN KEY (texte_id) REFERENCES textes_juridiques (id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
SQL,
            <<<'SQL'
CREATE TABLE durees_protection (
  id                    INT UNSIGNED NOT NULL AUTO_INCREMENT,
  type_protection_id    INT UNSIGNED NOT NULL,
  categorie_id          INT UNSIGNED NULL,
  duree_annees          SMALLINT UNSIGNED NULL,
  supplement_annees     SMALLINT UNSIGNED NULL,
  point_depart          ENUM('depot','creation','deces_auteur','publication','fixation') NOT NULL,
  renouvelable          TINYINT(1) NOT NULL DEFAULT 0,
  renouvellement_annees SMALLINT UNSIGNED NULL,
  renouvellements_max   TINYINT UNSIGNED NULL,
  article_id            INT UNSIGNED NOT NULL,
  created_at DATETIME NULL, updated_at DATETIME NULL,
  PRIMARY KEY (id),
  UNIQUE KEY uq_durees (type_protection_id, categorie_id, article_id),
  CONSTRAINT fk_durees_type FOREIGN KEY (type_protection_id) REFERENCES types_protection (id),
  CONSTRAINT fk_durees_categorie FOREIGN KEY (categorie_id) REFERENCES categories_actifs (id),
  CONSTRAINT fk_durees_article FOREIGN KEY (article_id) REFERENCES articles_juridiques (id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
SQL,
            <<<'SQL'
CREATE TABLE regles (
  id                 INT UNSIGNED NOT NULL AUTO_INCREMENT,
  code               VARCHAR(60) NOT NULL,
  categorie_juridique ENUM('pi_marque','pi_brevet','pi_dessin_modele','pi_nom_commercial','droit_auteur','droits_voisins','contrat','transversal') NOT NULL,
  juridiction_id     INT UNSIGNED NOT NULL,
  archivee           TINYINT(1) NOT NULL DEFAULT 0,
  cree_par           INT UNSIGNED NULL,
  created_at DATETIME NULL, updated_at DATETIME NULL,
  PRIMARY KEY (id),
  UNIQUE KEY uq_regles_code (code),
  CONSTRAINT fk_regles_juridiction FOREIGN KEY (juridiction_id) REFERENCES juridictions (id),
  CONSTRAINT fk_regles_cree_par FOREIGN KEY (cree_par) REFERENCES users (id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
SQL,
            <<<'SQL'
CREATE TABLE versions_regles (
  id                  INT UNSIGNED NOT NULL AUTO_INCREMENT,
  regle_id            INT UNSIGNED NOT NULL,
  numero_version      SMALLINT UNSIGNED NOT NULL,
  intitule            VARCHAR(255) NOT NULL,
  description         TEXT NOT NULL,
  date_validite_debut DATE NOT NULL,
  date_validite_fin   DATE NULL,
  statut              ENUM('brouillon','validee_juridiquement','active','retiree') NOT NULL DEFAULT 'brouillon',
  valide_par          INT UNSIGNED NULL,
  date_validation     DATETIME NULL,
  actif_cle           INT UNSIGNED GENERATED ALWAYS AS (IF(statut = 'active', regle_id, NULL)) STORED,
  created_at DATETIME NULL, updated_at DATETIME NULL,
  PRIMARY KEY (id),
  UNIQUE KEY uq_versions_regle_numero (regle_id, numero_version),
  UNIQUE KEY uq_versions_une_active (actif_cle),
  CONSTRAINT chk_versions_validation CHECK (statut = 'brouillon' OR valide_par IS NOT NULL),
  CONSTRAINT fk_versions_regle FOREIGN KEY (regle_id) REFERENCES regles (id),
  CONSTRAINT fk_versions_valide_par FOREIGN KEY (valide_par) REFERENCES users (id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
SQL,
            <<<'SQL'
CREATE TABLE conditions_regles (
  id                 INT UNSIGNED NOT NULL AUTO_INCREMENT,
  version_regle_id   INT UNSIGNED NOT NULL,
  groupe             TINYINT UNSIGNED NOT NULL DEFAULT 1,
  ordre              TINYINT UNSIGNED NOT NULL DEFAULT 1,
  definition_fait_id INT UNSIGNED NOT NULL,
  operateur          ENUM('egal','different','dans','hors','vrai','faux','manquant','renseigne','inferieur','superieur','avant','apres') NOT NULL,
  valeur             JSON NULL,
  created_at DATETIME NULL, updated_at DATETIME NULL,
  PRIMARY KEY (id),
  KEY idx_conditions_regles_version (version_regle_id),
  CONSTRAINT fk_conditions_regles_version FOREIGN KEY (version_regle_id) REFERENCES versions_regles (id) ON DELETE CASCADE,
  CONSTRAINT fk_conditions_regles_fait FOREIGN KEY (definition_fait_id) REFERENCES definitions_faits (id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
SQL,
            <<<'SQL'
CREATE TABLE types_risques (
  id          INT UNSIGNED NOT NULL AUTO_INCREMENT,
  code        VARCHAR(50)  NOT NULL,
  libelle     VARCHAR(150) NOT NULL,
  description TEXT NULL,
  created_at DATETIME NULL, updated_at DATETIME NULL,
  PRIMARY KEY (id),
  UNIQUE KEY uq_types_risques_code (code)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
SQL,
            <<<'SQL'
CREATE TABLE actions_regles (
  id                    INT UNSIGNED NOT NULL AUTO_INCREMENT,
  version_regle_id      INT UNSIGNED NOT NULL,
  ordre                 TINYINT UNSIGNED NOT NULL DEFAULT 1,
  type_action           ENUM('qualifier_protection','creer_risque','creer_recommandation','demander_precisions','signaler_a_verifier') NOT NULL,
  type_protection_id    INT UNSIGNED NULL,
  conclusion            ENUM('potentielle','a_verifier','douteuse','ecartee') NULL,
  type_risque_id        INT UNSIGNED NULL,
  probabilite_defaut    TINYINT UNSIGNED NULL,
  impact_defaut         TINYINT UNSIGNED NULL,
  reco_libelle          VARCHAR(255) NULL,
  reco_description      TEXT NULL,
  reco_type             ENUM('demarche','document','contrat','autorisation','prevention','verification') NULL,
  priorite              ENUM('basse','moyenne','haute','critique') NULL,
  organisme_id          INT UNSIGNED NULL,
  delai_indicatif_jours SMALLINT UNSIGNED NULL,
  message               TEXT NULL,
  created_at DATETIME NULL, updated_at DATETIME NULL,
  PRIMARY KEY (id),
  KEY idx_actions_regles_version (version_regle_id),
  CONSTRAINT chk_actions_type CHECK (
       (type_action = 'qualifier_protection' AND type_protection_id IS NOT NULL AND conclusion IS NOT NULL)
    OR (type_action = 'creer_risque' AND type_risque_id IS NOT NULL)
    OR (type_action = 'creer_recommandation' AND reco_libelle IS NOT NULL AND reco_type IS NOT NULL AND priorite IS NOT NULL)
    OR (type_action IN ('demander_precisions','signaler_a_verifier') AND message IS NOT NULL)),
  CONSTRAINT chk_actions_scores CHECK ((probabilite_defaut IS NULL OR probabilite_defaut BETWEEN 1 AND 5) AND (impact_defaut IS NULL OR impact_defaut BETWEEN 1 AND 5)),
  CONSTRAINT fk_actions_version FOREIGN KEY (version_regle_id) REFERENCES versions_regles (id) ON DELETE CASCADE,
  CONSTRAINT fk_actions_protection FOREIGN KEY (type_protection_id) REFERENCES types_protection (id),
  CONSTRAINT fk_actions_risque FOREIGN KEY (type_risque_id) REFERENCES types_risques (id),
  CONSTRAINT fk_actions_organisme FOREIGN KEY (organisme_id) REFERENCES organismes (id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
SQL,
            <<<'SQL'
CREATE TABLE regles_references (
  version_regle_id INT UNSIGNED NOT NULL,
  article_id       INT UNSIGNED NOT NULL,
  commentaire      VARCHAR(255) NULL,
  created_at DATETIME NULL,
  PRIMARY KEY (version_regle_id, article_id),
  CONSTRAINT fk_refs_version FOREIGN KEY (version_regle_id) REFERENCES versions_regles (id) ON DELETE CASCADE,
  CONSTRAINT fk_refs_article FOREIGN KEY (article_id) REFERENCES articles_juridiques (id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
SQL,
            <<<'SQL'
CREATE TABLE criteres_notation (
  id             INT UNSIGNED NOT NULL AUTO_INCREMENT,
  type_risque_id INT UNSIGNED NOT NULL,
  axe            ENUM('probabilite','impact') NOT NULL,
  niveau         TINYINT UNSIGNED NOT NULL,
  libelle        VARCHAR(120) NOT NULL,
  critere        TEXT NOT NULL,
  created_at DATETIME NULL, updated_at DATETIME NULL,
  PRIMARY KEY (id),
  UNIQUE KEY uq_criteres (type_risque_id, axe, niveau),
  CONSTRAINT chk_criteres_niveau CHECK (niveau BETWEEN 1 AND 5),
  CONSTRAINT fk_criteres_type FOREIGN KEY (type_risque_id) REFERENCES types_risques (id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
SQL,
            <<<'SQL'
CREATE TABLE seuils_risque (
  niveau    ENUM('faible','modere','eleve','critique') NOT NULL,
  score_min TINYINT UNSIGNED NOT NULL,
  score_max TINYINT UNSIGNED NOT NULL,
  PRIMARY KEY (niveau),
  CONSTRAINT chk_seuils CHECK (score_min <= score_max)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
SQL,
        ]);
    }

    public function down(): void
    {
        $this->supprimerTables([
            'seuils_risque',
            'criteres_notation',
            'regles_references',
            'actions_regles',
            'types_risques',
            'conditions_regles',
            'versions_regles',
            'regles',
            'durees_protection',
            'articles_juridiques',
            'textes_juridiques',
        ]);
    }
}
