<?php

use yii\db\Migration;

/**
 * SPBE B.7 — batas sesi konkuren (maks 2 perangkat per user).
 */
class m261020_010000_create_user_device_session_table extends Migration
{
    public function safeUp()
    {
        $this->createTable('{{%user_device_session}}', [
            'id' => $this->primaryKey(),
            'user_id' => $this->integer()->notNull(),
            'session_id' => $this->string(64)->notNull(),
            'device_info' => $this->string(255)->null(),
            'ip_address' => $this->string(45)->null(),
            'created_at' => $this->dateTime()->notNull(),
        ]);
        $this->createIndex('idx-user_device_session-user_id', '{{%user_device_session}}', 'user_id');
    }

    public function safeDown()
    {
        $this->dropTable('{{%user_device_session}}');
    }
}
