<?php

namespace App\Database;

use CodeIgniter\Database\Migration;

/**
 * Base commune des migrations LEXORA : exécute des instructions SQL brutes
 * (colonnes générées, CHECK, triggers) avec les mêmes réglages que lexora.sql.
 */
abstract class MigrationLexora extends Migration
{
    /**
     * @param list<string> $instructions
     */
    protected function executer(array $instructions): void
    {
        $this->db->query('SET @lexora_ancien_mode = @@SQL_MODE');
        $this->db->query("SET SQL_MODE = 'STRICT_TRANS_TABLES,ERROR_FOR_DIVISION_BY_ZERO,NO_ENGINE_SUBSTITUTION'");
        $this->db->query('SET FOREIGN_KEY_CHECKS = 0');

        try {
            foreach ($instructions as $sql) {
                $this->db->query($sql);
            }
        } finally {
            $this->db->query('SET FOREIGN_KEY_CHECKS = 1');
            $this->db->query('SET SQL_MODE = @lexora_ancien_mode');
        }
    }

    /**
     * @param list<string> $tables
     */
    protected function supprimerTables(array $tables): void
    {
        $this->db->query('SET FOREIGN_KEY_CHECKS = 0');

        try {
            foreach ($tables as $table) {
                $this->db->query('DROP TABLE IF EXISTS `' . $table . '`');
            }
        } finally {
            $this->db->query('SET FOREIGN_KEY_CHECKS = 1');
        }
    }
}
