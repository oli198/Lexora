<?php

namespace App\Database\Migrations;

use App\Database\MigrationLexora;

/**
 * Questionnaire juridique dynamique, faits et réponses.
 * Contenu : 6 tables.
 */
class CreateLexoraQuestionnaire extends MigrationLexora
{
    public function up(): void
    {
        $this->executer([
            <<<'SQL'
CREATE TABLE definitions_faits (
  id           INT UNSIGNED NOT NULL AUTO_INCREMENT,
  code         VARCHAR(120) NOT NULL,
  libelle      VARCHAR(190) NOT NULL,
  type_valeur  ENUM('boolean','string','number','date','enum','list') NOT NULL,
  portee       ENUM('actif','dossier','partie') NOT NULL,
  origine      ENUM('question','systeme','calculee') NOT NULL,
  source_calcul VARCHAR(120) NULL,
  description  TEXT NULL,
  created_at DATETIME NULL, updated_at DATETIME NULL,
  PRIMARY KEY (id),
  UNIQUE KEY uq_definitions_faits_code (code),
  CONSTRAINT chk_faits_calcul CHECK (origine <> 'calculee' OR source_calcul IS NOT NULL)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
SQL,
            <<<'SQL'
CREATE TABLE questionnaires (
  id               INT UNSIGNED NOT NULL AUTO_INCREMENT,
  code             VARCHAR(60)  NOT NULL,
  version          SMALLINT UNSIGNED NOT NULL,
  libelle          VARCHAR(190) NOT NULL,
  categorie_id     INT UNSIGNED NULL,
  actif            TINYINT(1) NOT NULL DEFAULT 1,
  date_publication DATE NULL,
  created_at DATETIME NULL, updated_at DATETIME NULL,
  PRIMARY KEY (id),
  UNIQUE KEY uq_questionnaires_code_version (code, version),
  CONSTRAINT fk_questionnaires_categorie FOREIGN KEY (categorie_id) REFERENCES categories_actifs (id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
SQL,
            <<<'SQL'
CREATE TABLE glossaire (
  id          INT UNSIGNED NOT NULL AUTO_INCREMENT,
  terme       VARCHAR(120) NOT NULL,
  definition  TEXT NOT NULL,
  exemple     TEXT NULL,
  article_id  INT UNSIGNED NULL,
  created_at DATETIME NULL, updated_at DATETIME NULL,
  PRIMARY KEY (id),
  UNIQUE KEY uq_glossaire_terme (terme),
  CONSTRAINT fk_glossaire_article FOREIGN KEY (article_id) REFERENCES articles_juridiques (id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
SQL,
            <<<'SQL'
CREATE TABLE questions (
  id                 INT UNSIGNED NOT NULL AUTO_INCREMENT,
  questionnaire_id   INT UNSIGNED NOT NULL,
  code               VARCHAR(60)  NOT NULL,
  libelle            TEXT NOT NULL,
  type_question      ENUM('booleen','choix_unique','choix_multiple','texte','date','nombre') NOT NULL,
  definition_fait_id INT UNSIGNED NOT NULL,
  obligatoire        TINYINT(1) NOT NULL DEFAULT 1,
  ordre              SMALLINT UNSIGNED NOT NULL DEFAULT 0,
  aide               TEXT NULL,
  exemple            TEXT NULL,
  glossaire_id       INT UNSIGNED NULL,
  created_at DATETIME NULL, updated_at DATETIME NULL,
  PRIMARY KEY (id),
  UNIQUE KEY uq_questions_code (questionnaire_id, code),
  UNIQUE KEY uq_questions_fait (questionnaire_id, definition_fait_id),
  CONSTRAINT fk_questions_questionnaire FOREIGN KEY (questionnaire_id) REFERENCES questionnaires (id) ON DELETE CASCADE,
  CONSTRAINT fk_questions_fait FOREIGN KEY (definition_fait_id) REFERENCES definitions_faits (id),
  CONSTRAINT fk_questions_glossaire FOREIGN KEY (glossaire_id) REFERENCES glossaire (id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
SQL,
            <<<'SQL'
CREATE TABLE options_reponse (
  id          INT UNSIGNED NOT NULL AUTO_INCREMENT,
  question_id INT UNSIGNED NOT NULL,
  valeur      VARCHAR(100) NOT NULL,
  libelle     VARCHAR(190) NOT NULL,
  ordre       SMALLINT UNSIGNED NULL,
  created_at DATETIME NULL, updated_at DATETIME NULL,
  PRIMARY KEY (id),
  UNIQUE KEY uq_options_valeur (question_id, valeur),
  CONSTRAINT fk_options_question FOREIGN KEY (question_id) REFERENCES questions (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
SQL,
            <<<'SQL'
CREATE TABLE conditions_affichage (
  id                 INT UNSIGNED NOT NULL AUTO_INCREMENT,
  question_id        INT UNSIGNED NOT NULL,
  groupe             TINYINT UNSIGNED NOT NULL DEFAULT 1,
  definition_fait_id INT UNSIGNED NOT NULL,
  operateur          ENUM('egal','different','dans','hors','vrai','faux','manquant','renseigne','inferieur','superieur','avant','apres') NOT NULL,
  valeur             JSON NULL,
  created_at DATETIME NULL, updated_at DATETIME NULL,
  PRIMARY KEY (id),
  KEY idx_conditions_aff_question (question_id),
  CONSTRAINT fk_conditions_aff_question FOREIGN KEY (question_id) REFERENCES questions (id) ON DELETE CASCADE,
  CONSTRAINT fk_conditions_aff_fait FOREIGN KEY (definition_fait_id) REFERENCES definitions_faits (id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
SQL,
        ]);
    }

    public function down(): void
    {
        $this->supprimerTables([
            'conditions_affichage',
            'options_reponse',
            'questions',
            'glossaire',
            'questionnaires',
            'definitions_faits',
        ]);
    }
}
