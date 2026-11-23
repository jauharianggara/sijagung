<?php

use yii\db\Migration;

class m261020_000000_add_lockout_columns_to_user_table extends Migration
{
    public function safeUp()
    {
        $this->addColumn('{{%user}}', 'failed_attempts', $this->integer()->notNull()->defaultValue(0));
        $this->addColumn('{{%user}}', 'locked_until', $this->dateTime()->null());
    }

    public function safeDown()
    {
        $this->dropColumn('{{%user}}', 'failed_attempts');
        $this->dropColumn('{{%user}}', 'locked_until');
    }
}
