<?php
namespace common\components;

use Yii;
use yii\web\ForbiddenHttpException;

/**
 * SPBE C.4 — pembatas akses data per pemilik (anti-IDOR).
 *
 * Model dengan kolom pemilik eksplisit (id_user / id_plant / userAdd) hanya
 * boleh dilihat/ubah/hapus oleh pemiliknya. Peran admin selalu lolos; peran
 * pengawas lintas-pemilik (dirjen, adminprovinsi, adminkotakabupaten,
 * adminasosiasi, asosiasi) juga lolos karena tidak memiliki kolom pemilik
 * pada datanya sendiri dan memang berwenang memantau data lintas plant —
 * dan tetap dibatasi oleh permission route (mimin AccessControl).
 */
class AksesData
{
    /**
     * Peran yang berwenang mengakses data milik pengguna lain.
     * @var array
     */
    public static $bypassRoles = [
        'superadmin',
        'admin',
        'dirjen',
        'adminprovinsi',
        'adminkotakabupaten',
        'adminasosiasi',
        'asosiasi',
    ];

    /**
     * Apakah pengguna aktif berperan sebagai admin/pengawas lintas-pemilik?
     * @return bool
     */
    public static function bypass()
    {
        foreach (self::$bypassRoles as $role) {
            if (Yii::$app->user->can($role)) {
                return true;
            }
        }

        return false;
    }

    /**
     * Pastikan data dengan pemilik $ownerUserId boleh diakses pengguna aktif.
     *
     * @param int|null $ownerUserId id pemilik data (kolom id_user/id_plant/userAdd)
     * @throws ForbiddenHttpException bila bukan pemilik dan bukan admin/pengawas
     */
    public static function pastikanMilik($ownerUserId)
    {
        if (self::bypass()) {
            return;
        }
        $ownerUserId = (int) $ownerUserId;
        if ($ownerUserId > 0 && $ownerUserId === (int) Yii::$app->user->id) {
            return;
        }

        throw new ForbiddenHttpException('Anda tidak memiliki izin mengakses data ini.');
    }
}
