<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Forge;
use CodeIgniter\Database\Migration;
use CodeIgniter\Shield\Config\Auth as ShieldAuth;

class CreateShieldAuxiliaryTables extends Migration
{
    private array $tables;

    private readonly array $attributes;

    public function __construct(?Forge $forge = null)
    {
        /** @var ShieldAuth $authConfig */
        $authConfig = config('Auth');

        if ($authConfig->DBGroup !== null) {
            $this->DBGroup = $authConfig->DBGroup;
        }

        parent::__construct($forge);

        $this->tables     = $authConfig->tables;
        $this->attributes = $this->db->getPlatform() === 'MySQLi' ? ['ENGINE' => 'InnoDB'] : [];
    }

    public function up(): void
    {
        $this->forge->addField([
            'id'           => ['type' => 'int', 'constraint' => 11, 'unsigned' => true, 'auto_increment' => true],
            'user_id'      => ['type' => 'int', 'constraint' => 11, 'unsigned' => true],
            'type'         => ['type' => 'varchar', 'constraint' => 255],
            'name'         => ['type' => 'varchar', 'constraint' => 255, 'null' => true],
            'secret'       => ['type' => 'varchar', 'constraint' => 255],
            'secret2'      => ['type' => 'varchar', 'constraint' => 255, 'null' => true],
            'expires'      => ['type' => 'datetime', 'null' => true],
            'extra'        => ['type' => 'text', 'null' => true],
            'force_reset'  => ['type' => 'tinyint', 'constraint' => 1, 'default' => 0],
            'last_used_at' => ['type' => 'datetime', 'null' => true],
            'created_at'   => ['type' => 'datetime', 'null' => true],
            'updated_at'   => ['type' => 'datetime', 'null' => true],
        ]);
        $this->forge->addPrimaryKey('id');
        $this->forge->addUniqueKey(['type', 'secret']);
        $this->forge->addKey('user_id');
        $this->forge->addForeignKey('user_id', $this->tables['users'], 'id', '', 'CASCADE');
        $this->createTable($this->tables['identities']);

        foreach (['logins', 'token_logins'] as $tableKey) {
            $this->forge->addField([
                'id'         => ['type' => 'int', 'constraint' => 11, 'unsigned' => true, 'auto_increment' => true],
                'ip_address' => ['type' => 'varchar', 'constraint' => 255],
                'user_agent' => ['type' => 'varchar', 'constraint' => 255, 'null' => true],
                'id_type'    => ['type' => 'varchar', 'constraint' => 255],
                'identifier' => ['type' => 'varchar', 'constraint' => 255],
                'user_id'    => ['type' => 'int', 'constraint' => 11, 'unsigned' => true, 'null' => true],
                'date'       => ['type' => 'datetime'],
                'success'    => ['type' => 'tinyint', 'constraint' => 1],
            ]);
            $this->forge->addPrimaryKey('id');
            $this->forge->addKey(['id_type', 'identifier']);
            $this->forge->addKey('user_id');
            $this->createTable($this->tables[$tableKey]);
        }

        $this->forge->addField([
            'id'              => ['type' => 'int', 'constraint' => 11, 'unsigned' => true, 'auto_increment' => true],
            'selector'        => ['type' => 'varchar', 'constraint' => 255],
            'hashedValidator' => ['type' => 'varchar', 'constraint' => 255],
            'user_id'         => ['type' => 'int', 'constraint' => 11, 'unsigned' => true],
            'expires'         => ['type' => 'datetime'],
            'created_at'      => ['type' => 'datetime', 'null' => false],
            'updated_at'      => ['type' => 'datetime', 'null' => false],
        ]);
        $this->forge->addPrimaryKey('id');
        $this->forge->addUniqueKey('selector');
        $this->forge->addForeignKey('user_id', $this->tables['users'], 'id', '', 'CASCADE');
        $this->createTable($this->tables['remember_tokens']);

        foreach (['groups_users' => 'group', 'permissions_users' => 'permission'] as $tableKey => $valueColumn) {
            $this->forge->addField([
                'id'         => ['type' => 'int', 'constraint' => 11, 'unsigned' => true, 'auto_increment' => true],
                'user_id'    => ['type' => 'int', 'constraint' => 11, 'unsigned' => true],
                $valueColumn => ['type' => 'varchar', 'constraint' => 255, 'null' => false],
                'created_at' => ['type' => 'datetime', 'null' => false],
            ]);
            $this->forge->addPrimaryKey('id');
            $this->forge->addForeignKey('user_id', $this->tables['users'], 'id', '', 'CASCADE');
            $this->createTable($this->tables[$tableKey]);
        }
    }

    public function down(): void
    {
        $this->db->disableForeignKeyChecks();

        try {
            foreach (['identities', 'logins', 'token_logins', 'remember_tokens', 'groups_users', 'permissions_users'] as $tableKey) {
                $this->forge->dropTable($this->tables[$tableKey], true);
            }
        } finally {
            $this->db->enableForeignKeyChecks();
        }
    }

    private function createTable(string $tableName): void
    {
        $this->forge->createTable($tableName, false, $this->attributes);
    }
}
