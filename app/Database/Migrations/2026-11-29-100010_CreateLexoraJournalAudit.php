<?php

namespace App\Database\Migrations;

use App\Database\MigrationLexora;

/**
 * Journal d'audit (append-only).
 * Contenu : 1 tables.
 */
class CreateLexoraJournalAudit extends MigrationLexora
{
    public function up(): void
    {
        $this->executer([
            <<<'SQL'
CREATE TABLE journal_audit (
  id         BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  user_id    INT UNSIGNED NULL,
  dossier_id INT UNSIGNED NULL,
  action     VARCHAR(60) NOT NULL,
  entite     VARCHAR(60) NOT NULL,
  entite_id  INT UNSIGNED NULL,
  ancien     JSON NULL,
  nouveau    JSON NULL,
  adresse_ip VARBINARY(16) NULL,
  user_agent VARCHAR(255) NULL,
  created_at DATETIME(3) NOT NULL DEFAULT CURRENT_TIMESTAMP(3),
  PRIMARY KEY (id),
  KEY idx_audit_dossier (dossier_id, created_at),
  KEY idx_audit_user (user_id, created_at),
  KEY idx_audit_entite (entite, entite_id),
  CONSTRAINT fk_audit_user FOREIGN KEY (user_id) REFERENCES users (id) ON DELETE SET NULL,
  CONSTRAINT fk_audit_dossier FOREIGN KEY (dossier_id) REFERENCES dossiers (id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
SQL,
        ]);
    }

    public function down(): void
    {
        $this->supprimerTables([
            'journal_audit',
        ]);
    }
}
