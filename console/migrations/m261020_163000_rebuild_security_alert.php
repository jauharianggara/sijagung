<?php

use yii\db\Migration;

/**
 * SPBE C.2 — tabel security_alert untuk aktivitas keamanan mencurigakan.
 *
 * Tabel lama (skema reason/message/ip/created_at int, tanpa kode pemakai)
 * dipindahkan isinya ke skema baru sebelum diganti.
 */
class m261020_163000_rebuild_security_alert extends Migration
{
    /**
     * @inheritdoc
     */
    public function safeUp()
    {
        $db = Yii::$app->db;
        $schema = $db->getTableSchema('{{%security_alert}}');
        $legacy = $schema !== null && $schema->getColumn('reason') !== null;

        if ($schema !== null && !$legacy) {
            return true; // skema sudah sesuai
        }

        if ($legacy) {
            $this->renameTable('{{%security_alert}}', '{{%security_alert_skema_lama}}');
        }

        $this->createTable('{{%security_alert}}', [
            'id' => $this->primaryKey(),
            'jenis' => $this->string(50)->notNull(),
            'username' => $this->string(64)->null(),
            'ip_address' => $this->string(45)->null(),
            'user_agent' => $this->string(255)->null(),
            'detail' => $this->string(255)->null(),
            'created_at' => $this->dateTime()->notNull(),
        ], 'ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci');

        $this->createIndex('idx-security_alert-created_at', '{{%security_alert}}', 'created_at');

        if ($legacy) {
            $db->createCommand(
                'INSERT INTO {{%security_alert}} (jenis, username, ip_address, detail, created_at)
                 SELECT \'lockout\', username, ip, COALESCE(message, \'\'), FROM_UNIXTIME(created_at)
                 FROM {{%security_alert_skema_lama}}'
            )->execute();
            $this->dropTable('{{%security_alert_skema_lama}}');
        }

        return true;
    }

    /**
     * @inheritdoc
     */
    public function safeDown()
    {
        $this->dropTable('{{%security_alert}}');

        return true;
    }
}
