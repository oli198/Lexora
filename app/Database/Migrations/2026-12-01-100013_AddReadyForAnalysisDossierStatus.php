<?php

namespace App\Database\Migrations;

use App\Database\MigrationLexora;

class AddReadyForAnalysisDossierStatus extends MigrationLexora
{
    private const STATUTS = "'brouillon','en_cours_analyse','pret_pour_analyse','a_completer','diagnostic_genere','en_attente_validation','valide_juriste','en_cours_regularisation','archive'";

    public function up(): void
    {
        $this->executer([
            "ALTER TABLE dossiers MODIFY statut ENUM(" . self::STATUTS . ") NOT NULL DEFAULT 'brouillon'",
            "ALTER TABLE dossier_historique_statuts MODIFY ancien_statut ENUM(" . self::STATUTS . ") NULL",
            "ALTER TABLE dossier_historique_statuts MODIFY nouveau_statut ENUM(" . self::STATUTS . ") NOT NULL",
        ]);
    }

    public function down(): void
    {
        $this->executer([
            "UPDATE dossiers SET statut = 'a_completer' WHERE statut = 'pret_pour_analyse'",
            "UPDATE dossier_historique_statuts SET ancien_statut = 'a_completer' WHERE ancien_statut = 'pret_pour_analyse'",
            "UPDATE dossier_historique_statuts SET nouveau_statut = 'a_completer' WHERE nouveau_statut = 'pret_pour_analyse'",
            "ALTER TABLE dossier_historique_statuts MODIFY ancien_statut ENUM('brouillon','en_cours_analyse','a_completer','diagnostic_genere','en_attente_validation','valide_juriste','en_cours_regularisation','archive') NULL",
            "ALTER TABLE dossier_historique_statuts MODIFY nouveau_statut ENUM('brouillon','en_cours_analyse','a_completer','diagnostic_genere','en_attente_validation','valide_juriste','en_cours_regularisation','archive') NOT NULL",
            "ALTER TABLE dossiers MODIFY statut ENUM('brouillon','en_cours_analyse','a_completer','diagnostic_genere','en_attente_validation','valide_juriste','en_cours_regularisation','archive') NOT NULL DEFAULT 'brouillon'",
        ]);
    }
}
