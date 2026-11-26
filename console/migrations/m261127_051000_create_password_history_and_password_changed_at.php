<?php

use yii\db\Migration;

/**
 * SPBE A.3 — migrasi idempoten tabel password_history dan kolom user.password_changed_at.
 * Aman dijalankan baik pada DB kosong/prod resmi maupun DB yang sudah memiliki tabel/kolom ini.
 */
class m261127_051000_create_password_history_and_password_changed_at extends Migration
{
    public function safeUp()
    {
        $schema = $this->db->schema;

        if ($schema->getTableSchema('{{%password_history}}', true) === null) {
            $tableOptions = null;
            if ($this->db->driverName === 'mysql') {
                $tableOptions = 'CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci ENGINE=InnoDB';
            }
            $this->createTable('{{%password_history}}', [
                'id' => $this->primaryKey(),
                'user_id' => $this->integer()->notNull(),
                'password_hash' => $this->string(255)->notNull(),
                'created_at' => $this->dateTime()->notNull(),
            ], $tableOptions);
            $this->createIndex('idx_password_history_user', '{{%password_history}}', 'user_id');
        }

        $userTable = $schema->getTableSchema('{{%user}}', true);
        if ($userTable !== null && !isset($userTable->columns['password_changed_at'])) {
            $this->addColumn('{{%user}}', 'password_changed_at', $this->dateTime()->null()->after('password_hash'));
        }
    }

    public function safeDown()
    {
        $schema = $this->db->schema;

        $userTable = $schema->getTableSchema('{{%user}}', true);
        if ($userTable !== null && isset($userTable->columns['password_changed_at'])) {
            $this->dropColumn('{{%user}}', 'password_changed_at');
        }

        if ($schema->getTableSchema('{{%password_history}}', true) !== null) {
            $this->dropTable('{{%password_history}}');
        }
    }
}
