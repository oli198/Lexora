<?php

namespace App\Database\Migrations;

use App\Database\MigrationLexora;

/**
 * Assistant IA (phase 4).
 * Contenu : 3 tables.
 */
class CreateLexoraAssistantIa extends MigrationLexora
{
    public function up(): void
    {
        $this->executer([
            <<<'SQL'
CREATE TABLE conversations_ia (
  id          INT UNSIGNED NOT NULL AUTO_INCREMENT,
  user_id     INT UNSIGNED NOT NULL,
  dossier_id  INT UNSIGNED NULL,
  titre       VARCHAR(190) NULL,
  fournisseur VARCHAR(30)  NOT NULL,
  created_at DATETIME NULL, updated_at DATETIME NULL,
  PRIMARY KEY (id),
  CONSTRAINT fk_conv_user FOREIGN KEY (user_id) REFERENCES users (id),
  CONSTRAINT fk_conv_dossier FOREIGN KEY (dossier_id) REFERENCES dossiers (id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
SQL,
            <<<'SQL'
CREATE TABLE messages_ia (
  id                BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  conversation_id   INT UNSIGNED NOT NULL,
  role              ENUM('utilisateur','assistant','systeme') NOT NULL,
  contenu           MEDIUMTEXT NOT NULL,
  modele            VARCHAR(60) NULL,
  perimetre_transmis JSON NULL,
  consentement_id   INT UNSIGNED NULL,
  statut_appel      ENUM('ok','indisponible','erreur','bloque_consentement') NOT NULL DEFAULT 'ok',
  created_at        DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  KEY idx_messages_conv (conversation_id, created_at),
  CONSTRAINT fk_messages_conv FOREIGN KEY (conversation_id) REFERENCES conversations_ia (id) ON DELETE CASCADE,
  CONSTRAINT fk_messages_consentement FOREIGN KEY (consentement_id) REFERENCES consentements (id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
SQL,
            <<<'SQL'
CREATE TABLE messages_ia_sources (
  id                  INT UNSIGNED NOT NULL AUTO_INCREMENT,
  message_id          BIGINT UNSIGNED NOT NULL,
  article_id          INT UNSIGNED NULL,
  regle_declenchee_id INT UNSIGNED NULL,
  PRIMARY KEY (id),
  CONSTRAINT chk_sources_une CHECK (article_id IS NOT NULL OR regle_declenchee_id IS NOT NULL),
  CONSTRAINT fk_sources_message FOREIGN KEY (message_id) REFERENCES messages_ia (id) ON DELETE CASCADE,
  CONSTRAINT fk_sources_article FOREIGN KEY (article_id) REFERENCES articles_juridiques (id),
  CONSTRAINT fk_sources_regle FOREIGN KEY (regle_declenchee_id) REFERENCES regles_declenchees (id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
SQL,
        ]);
    }

    public function down(): void
    {
        $this->supprimerTables([
            'messages_ia_sources',
            'messages_ia',
            'conversations_ia',
        ]);
    }
}
