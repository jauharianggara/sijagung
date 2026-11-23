<?php
namespace common\components;

use Yii;
use hscstudio\mimin\components\Mimin;

/**
 * SPBE C.1 — pemeriksa hak tampil menu berdasarkan peran.
 *
 * Urutan pemeriksaan:
 *  1. admin (superadmin/admin) selalu melihat semua menu;
 *  2. route tanpa permission RBAC dianggap umum (fail-open);
 *  3. route berpermission tampil bila pengguna memiliki permission eksplisit
 *     ATAU mendapat akses lewat wildcard yang sama dengan yang dipakai
 *     filter akses mimin (mis. /profil-supplier/*), sehingga menu selalu
 *     konsisten dengan route yang benar-benar bisa dibuka.
 */
class MenuTampil
{
    /**
     * Bolehkan item menu dengan route "controller/action" tampil?
     *
     * @param string $route route tanpa awalan slash, mis. 'setting/index'
     * @return bool
     */
    public static function boleh($route)
    {
        if (Yii::$app->user->can('admin') || Yii::$app->user->can('superadmin')) {
            return true;
        }

        $permission = '/' . trim($route, '/');
        if (Yii::$app->authManager->getPermission($permission) === null) {
            return true;
        }

        return Yii::$app->user->can($permission) || Mimin::checkRoute($route);
    }
}
