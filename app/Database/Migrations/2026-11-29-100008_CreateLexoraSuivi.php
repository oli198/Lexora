<?php

namespace App\Database\Migrations;

use App\Database\MigrationLexora;

/**
 * Plans d'action, échéances, notifications.
 * Contenu : 5 tables.
 */
class CreateLexoraSuivi extends MigrationLexora
{
    public function up(): void
    {
        $this->executer([
            <<<'SQL'
CREATE TABLE plans_action (
  id              INT UNSIGNED NOT NULL AUTO_INCREMENT,
  dossier_id      INT UNSIGNED NOT NULL,
  diagnostic_id   INT UNSIGNED NOT NULL,
  statut          ENUM('propose','active','termine','abandonne') NOT NULL DEFAULT 'propose',
  active_par      INT UNSIGNED NULL,
  date_activation DATETIME NULL,
  created_at DATETIME NULL, updated_at DATETIME NULL,
  PRIMARY KEY (id),
  UNIQUE KEY uq_plans_diagnostic (diagnostic_id),
  CONSTRAINT fk_plans_dossier FOREIGN KEY (dossier_id) REFERENCES dossiers (id),
  CONSTRAINT fk_plans_diagnostic FOREIGN KEY (diagnostic_id) REFERENCES diagnostics (id),
  CONSTRAINT fk_plans_active_par FOREIGN KEY (active_par) REFERENCES users (id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
SQL,
            <<<'SQL'
CREATE TABLE taches (
  id                       INT UNSIGNED NOT NULL AUTO_INCREMENT,
  plan_action_id           INT UNSIGNED NOT NULL,
  recommandation_id        INT UNSIGNED NOT NULL,
  titre                    VARCHAR(190) NOT NULL,
  description              TEXT NULL,
  priorite                 ENUM('basse','moyenne','haute','critique') NOT NULL,
  responsable_id           INT UNSIGNED NULL,
  statut                   ENUM('proposee','a_faire','en_cours','realisee','abandonnee') NOT NULL DEFAULT 'proposee',
  date_realisation         DATE NULL,
  observation              TEXT NULL,
  justificatif_document_id INT UNSIGNED NULL,
  created_at DATETIME NULL, updated_at DATETIME NULL,
  PRIMARY KEY (id),
  KEY idx_taches_plan_statut (plan_action_id, statut),
  KEY idx_taches_responsable_statut (responsable_id, statut),
  CONSTRAINT fk_taches_plan FOREIGN KEY (plan_action_id) REFERENCES plans_action (id),
  CONSTRAINT fk_taches_reco FOREIGN KEY (recommandation_id) REFERENCES recommandations (id),
  CONSTRAINT fk_taches_responsable FOREIGN KEY (responsable_id) REFERENCES users (id) ON DELETE SET NULL,
  CONSTRAINT fk_taches_document FOREIGN KEY (justificatif_document_id) REFERENCES documents (id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
SQL,
            <<<'SQL'
CREATE TABLE echeances (
  id                  INT UNSIGNED NOT NULL AUTO_INCREMENT,
  dossier_id          INT UNSIGNED NOT NULL,
  actif_id            INT UNSIGNED NULL,
  titre_id            INT UNSIGNED NULL,
  contrat_id          INT UNSIGNED NULL,
  tache_id            INT UNSIGNED NULL,
  regle_declenchee_id INT UNSIGNED NULL,
  article_id          INT UNSIGNED NULL,
  nature              ENUM('legale','interne_recommandee') NOT NULL,
  type_echeance       ENUM('renouvellement','annuite','expiration_contrat','expiration_licence','usage_marque','tache','autre') NOT NULL,
  libelle             VARCHAR(190) NOT NULL,
  date_echeance       DATE NOT NULL,
  statut              ENUM('a_venir','notifiee','realisee','depassee','annulee') NOT NULL DEFAULT 'a_venir',
  created_at DATETIME NULL, updated_at DATETIME NULL,
  PRIMARY KEY (id),
  UNIQUE KEY uq_echeances_tache (tache_id),
  KEY idx_echeances_date_statut (date_echeance, statut),
  KEY idx_echeances_dossier (dossier_id),
  CONSTRAINT chk_echeances_legale CHECK (nature <> 'legale' OR article_id IS NOT NULL),
  CONSTRAINT fk_echeances_dossier FOREIGN KEY (dossier_id) REFERENCES dossiers (id),
  CONSTRAINT fk_echeances_actif FOREIGN KEY (dossier_id, actif_id) REFERENCES actifs (dossier_id, id),
  CONSTRAINT fk_echeances_titre FOREIGN KEY (titre_id) REFERENCES titres_pi (id),
  CONSTRAINT fk_echeances_contrat FOREIGN KEY (dossier_id, contrat_id) REFERENCES contrats (dossier_id, id),
  CONSTRAINT fk_echeances_tache FOREIGN KEY (tache_id) REFERENCES taches (id),
  CONSTRAINT fk_echeances_regle FOREIGN KEY (regle_declenchee_id) REFERENCES regles_declenchees (id),
  CONSTRAINT fk_echeances_article FOREIGN KEY (article_id) REFERENCES articles_juridiques (id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
SQL,
            <<<'SQL'
CREATE TABLE notifications (
  id                  INT UNSIGNED NOT NULL AUTO_INCREMENT,
  user_id             INT UNSIGNED NOT NULL,
  dossier_id          INT UNSIGNED NULL,
  echeance_id         INT UNSIGNED NULL,
  `type`              ENUM('echeance','document_manquant','dossier_a_completer','risque_eleve','action_non_realisee','rappel','validation') NOT NULL,
  titre               VARCHAR(190) NOT NULL,
  message             TEXT NOT NULL,
  canal               ENUM('interne','email') NOT NULL DEFAULT 'interne',
  statut              ENUM('en_attente','envoyee','lue','echec') NOT NULL DEFAULT 'en_attente',
  cle_deduplication   VARCHAR(120) NOT NULL,
  date_planifiee      DATETIME NULL,
  date_envoi          DATETIME NULL,
  date_lecture        DATETIME NULL,
  tentatives          TINYINT UNSIGNED NOT NULL DEFAULT 0,
  created_at DATETIME NULL, updated_at DATETIME NULL,
  PRIMARY KEY (id),
  UNIQUE KEY uq_notifications_dedup (cle_deduplication),
  KEY idx_notifications_user_statut (user_id, statut),
  CONSTRAINT fk_notifications_user FOREIGN KEY (user_id) REFERENCES users (id),
  CONSTRAINT fk_notifications_dossier FOREIGN KEY (dossier_id) REFERENCES dossiers (id),
  CONSTRAINT fk_notifications_echeance FOREIGN KEY (echeance_id) REFERENCES echeances (id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
SQL,
            <<<'SQL'
CREATE TABLE preferences_notification (
  id          INT UNSIGNED NOT NULL AUTO_INCREMENT,
  user_id     INT UNSIGNED NOT NULL,
  type_alerte ENUM('renouvellement','expiration_licence','tache','document_manquant','risque') NOT NULL,
  jours_avant SMALLINT UNSIGNED NOT NULL DEFAULT 30,
  canal       ENUM('interne','email','les_deux') NOT NULL DEFAULT 'interne',
  actif       TINYINT(1) NOT NULL DEFAULT 1,
  created_at DATETIME NULL, updated_at DATETIME NULL,
  PRIMARY KEY (id),
  UNIQUE KEY uq_pref_notif (user_id, type_alerte),
  CONSTRAINT fk_pref_notif_user FOREIGN KEY (user_id) REFERENCES users (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
SQL,
        ]);
    }

    public function down(): void
    {
        $this->supprimerTables([
            'preferences_notification',
            'notifications',
            'echeances',
            'taches',
            'plans_action',
        ]);
    }
}
