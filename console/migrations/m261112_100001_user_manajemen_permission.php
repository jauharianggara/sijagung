<?php

use yii\db\Migration;

/**
 * Permission RBAC untuk manajemen user native (pengganti modul mimin/user).
 * Route: /user-manajemen/* diwariskan ke admin & superadmin.
 */
class m261112_100001_user_manajemen_permission extends Migration
{
    public function safeUp()
    {
        $now = time();
        $this->insert('{{%auth_item}}', [
            'name' => '/user-manajemen/*',
            'rule_name' => null,
            'type' => 2,
            'description' => 'Manajemen user native (tambah, ubah, reset sandi)',
            'created_at' => $now,
            'updated_at' => $now,
        ]);
        foreach (['admin', 'superadmin'] as $parent) {
            // hanya ikat ke role yang benar-benar ada di auth_item
            $ada = $this->db->createCommand(
                'SELECT COUNT(*) FROM {{%auth_item}} WHERE name = :parent'
            )->bindValue(':parent', $parent)->queryScalar();
            if ((int) $ada > 0) {
                $this->insert('{{%auth_item_child}}', [
                    'parent' => $parent,
                    'child' => '/user-manajemen/*',
                ]);
            }
        }
    }

    public function safeDown()
    {
        $this->delete('{{%auth_item_child}}', ['child' => '/user-manajemen/*']);
        $this->delete('{{%auth_item}}', ['name' => '/user-manajemen/*']);
    }
}
