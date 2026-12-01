<?php

namespace App\Database\Migrations;

use App\Database\MigrationLexora;

class CreateLexoraAcceptationsTextes extends MigrationLexora
{
    public function up(): void
    {
        $this->executer([
            <<<'SQL'
CREATE TABLE acceptations_textes (
  id            INT UNSIGNED NOT NULL AUTO_INCREMENT,
  user_id       INT UNSIGNED NOT NULL,
  type_texte    ENUM('conditions','confidentialite') NOT NULL,
  version       VARCHAR(60) NOT NULL,
  acceptee_le   DATETIME NOT NULL,
  created_at    DATETIME NULL,
  PRIMARY KEY (id),
  UNIQUE KEY uq_acceptations_user_texte_version (user_id, type_texte, version),
  KEY idx_acceptations_user (user_id, acceptee_le),
  CONSTRAINT fk_acceptations_user FOREIGN KEY (user_id) REFERENCES users (id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
SQL,
        ]);
    }

    public function down(): void
    {
        $this->supprimerTables(['acceptations_textes']);
    }
}
