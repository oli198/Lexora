<?php

namespace App\Database\Migrations;

use App\Database\MigrationLexora;

class CreateLexoraDependancesLogicielles extends MigrationLexora
{
    public function up(): void
    {
        $this->executer([
            <<<'SQL'
ALTER TABLE dependances_logicielles
  ADD COLUMN dossier_id INT UNSIGNED NULL AFTER id,
  ADD COLUMN nom_composant VARCHAR(190) NULL AFTER actif_id,
  ADD COLUMN licence VARCHAR(120) NULL AFTER nom_composant,
  ADD COLUMN origine ENUM('directe','transitive','inconnue') NOT NULL DEFAULT 'inconnue' AFTER licence,
  ADD COLUMN document_id INT UNSIGNED NULL AFTER url_source
SQL,
            <<<'SQL'
UPDATE dependances_logicielles dl
JOIN actifs a ON a.id = dl.actif_id
SET dl.dossier_id = a.dossier_id,
    dl.nom_composant = dl.nom,
    dl.licence = dl.licence_declaree,
    dl.version = NULLIF(dl.version, '')
SQL,
            <<<'SQL'
ALTER TABLE dependances_logicielles
  MODIFY dossier_id INT UNSIGNED NOT NULL,
  MODIFY nom_composant VARCHAR(190) NOT NULL,
  MODIFY version VARCHAR(80) NULL,
  MODIFY nom VARCHAR(190) NULL,
  MODIFY url_source VARCHAR(500) NULL,
  ADD KEY idx_dependances_dossier_actif (dossier_id, actif_id),
  ADD CONSTRAINT fk_dependances_dossier_actif FOREIGN KEY (dossier_id, actif_id) REFERENCES actifs (dossier_id, id),
  ADD CONSTRAINT fk_dependances_dossier_document FOREIGN KEY (dossier_id, document_id) REFERENCES documents (dossier_id, id)
SQL,
        ]);
    }

    public function down(): void
    {
        $this->executer([
            <<<'SQL'
UPDATE dependances_logicielles
SET nom = nom_composant,
    licence_declaree = licence,
    version = COALESCE(version, '')
SQL,
            <<<'SQL'
ALTER TABLE dependances_logicielles
  DROP FOREIGN KEY fk_dependances_dossier_document,
  DROP FOREIGN KEY fk_dependances_dossier_actif,
  DROP KEY idx_dependances_dossier_actif,
  DROP COLUMN document_id,
  DROP COLUMN origine,
  DROP COLUMN licence,
  DROP COLUMN nom_composant,
  DROP COLUMN dossier_id,
  MODIFY version VARCHAR(50) NOT NULL DEFAULT '',
  MODIFY url_source VARCHAR(255) NULL,
  MODIFY nom VARCHAR(190) NOT NULL
SQL,
        ]);
    }
}
