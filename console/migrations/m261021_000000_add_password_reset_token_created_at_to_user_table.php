<?php

use yii\db\Migration;

/**
 * SPBE A.5 — kolom waktu pembuatan token reset kata sandi.
 */
class m261021_000000_add_password_reset_token_created_at_to_user_table extends Migration
{
    public function safeUp()
    {
        $this->addColumn('{{%user}}', 'password_reset_token_created_at', $this->integer()->null()->defaultValue(null)->after('password_reset_token'));
    }

    public function safeDown()
    {
        $this->dropColumn('{{%user}}', 'password_reset_token_created_at');
    }
}
