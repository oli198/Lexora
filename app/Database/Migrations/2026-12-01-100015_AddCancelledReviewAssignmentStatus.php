<?php

namespace App\Database\Migrations;

use App\Database\MigrationLexora;

class AddCancelledReviewAssignmentStatus extends MigrationLexora
{
    public function up(): void
    {
        $this->executer([
            "ALTER TABLE assignations_revue MODIFY statut ENUM('en_attente','acceptee','refusee','terminee','annulee') NOT NULL DEFAULT 'en_attente'",
        ]);
    }

    public function down(): void
    {
        $this->executer([
            "UPDATE assignations_revue SET statut = 'refusee' WHERE statut = 'annulee'",
            "ALTER TABLE assignations_revue MODIFY statut ENUM('en_attente','acceptee','refusee','terminee') NOT NULL DEFAULT 'en_attente'",
        ]);
    }
}
