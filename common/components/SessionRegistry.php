<?php

namespace common\components;

use Yii;

/**
 * SPBE B.7 — registri sesi perangkat per user.
 * Membatasi sesi konkuren aktif (MAX_DEVICES) dan memungkinkan
 * pengguna menyetujui pengakhiran sesi perangkat lain (consent).
 */
class SessionRegistry
{
    const MAX_DEVICES = 2;
    const PRUNE_HOURS = 48;

    /**
     * Hapus baris milik user yang kedaluwarsa (>48 jam)
     * atau file sesinya sudah tidak ada.
     */
    public static function prune($userId)
    {
        $cutoff = date('Y-m-d H:i:s', time() - self::PRUNE_HOURS * 3600);
        $rows = (new \yii\db\Query())
            ->select(['id', 'session_id', 'created_at'])
            ->from('{{%user_device_session}}')
            ->where(['user_id' => $userId])
            ->all();

        foreach ($rows as $row) {
            $expired = strtotime($row['created_at']) < (time() - self::PRUNE_HOURS * 3600);
            $dead = !self::sessionAlive($userId, $row['session_id']);
            if ($expired || $dead) {
                Yii::$app->db->createCommand()
                    ->delete('{{%user_device_session}}', ['id' => $row['id']])
                    ->execute();
            }
        }
    }

    /**
     * Sesi masih hidup bila file sesinya ada (atau sesinya = sesi saat ini)
     * dan, bila isinya bisa dibaca, masih memuat identitas user tersebut.
     */
    private static function sessionAlive($userId, $sessionId)
    {
        if (!self::isValidSessionId($sessionId)) {
            return false;
        }
        if ($sessionId === session_id()) {
            return true;
        }
        $file = self::sessionPath($sessionId);
        if ($file === null || !is_file($file)) {
            return false;
        }
        $content = @file_get_contents($file);
        if ($content === false || $content === '') {
            return false;
        }
        // sesi tanpa identitas (tidak ada __id user) dianggap mati
        $uid = preg_quote((string)$userId, '/');

        return preg_match('/__id\|(?:i:' . $uid . ';|s:\d+:"' . $uid . '")/', $content) === 1;
    }

    /**
     * Baris sesi milik user KECUALI sesi saat ini, urut created_at ASC.
     */
    public static function others($userId)
    {
        return (new \yii\db\Query())
            ->from('{{%user_device_session}}')
            ->where(['user_id' => $userId])
            ->andWhere(['<>', 'session_id', session_id()])
            ->orderBy(['created_at' => SORT_ASC])
            ->all();
    }

    /**
     * Daftarkan sesi saat ini untuk user (panggil SETELAH login() sukses,
     * saat session id sudah regenerasi).
     */
    public static function register($userId)
    {
        $sessionId = session_id();
        if (!self::isValidSessionId($sessionId)) {
            return;
        }

        Yii::$app->db->createCommand()
            ->delete('{{%user_device_session}}', ['session_id' => $sessionId])
            ->execute();

        Yii::$app->db->createCommand()->insert('{{%user_device_session}}', [
            'user_id' => $userId,
            'session_id' => $sessionId,
            'device_info' => substr((string)Yii::$app->request->userAgent, 0, 255),
            'ip_address' => Yii::$app->request->userIP,
            'created_at' => date('Y-m-d H:i:s'),
        ])->execute();
    }

    /**
     * Akhiri sesi milik $userId dengan id baris $id:
     * hapus file sesi (jika ada) lalu hapus barisnya.
     */
    public static function destroyOwned($id, $userId)
    {
        $row = (new \yii\db\Query())
            ->from('{{%user_device_session}}')
            ->where(['id' => $id, 'user_id' => $userId])
            ->one();
        if (!$row) {
            return false;
        }

        if (self::isValidSessionId($row['session_id'])) {
            $file = self::sessionPath($row['session_id']);
            if ($file !== null && is_file($file)) {
                @unlink($file);
            }
        }

        Yii::$app->db->createCommand()
            ->delete('{{%user_device_session}}', ['id' => $row['id']])
            ->execute();

        // SPBE F.4 — audit: satu sesi perangkat dicabut
        AuditLogger::record('session.revoked', ['target_user_id' => (int) $userId, 'mode' => 'owned', 'count' => 1], 'warning');

        return true;
    }

    /**
     * SPBE A.5 — akhiri SEMUA sesi milik user: hapus file sesi
     * dan semua baris registri (untuk reset kata sandi).
     */
    public static function destroyAllForUser($userId)
    {
        $rows = (new \yii\db\Query())
            ->select(['id', 'session_id'])
            ->from('{{%user_device_session}}')
            ->where(['user_id' => $userId])
            ->all();

        foreach ($rows as $row) {
            if (self::isValidSessionId($row['session_id'])) {
                $file = self::sessionPath($row['session_id']);
                if ($file !== null && is_file($file)) {
                    @unlink($file);
                }
            }
            Yii::$app->db->createCommand()
                ->delete('{{%user_device_session}}', ['id' => $row['id']])
                ->execute();
        }

        if (count($rows) > 0) {
            // SPBE F.4 — audit: seluruh sesi milik user dicabut
            AuditLogger::record('session.revoked', ['target_user_id' => (int) $userId, 'mode' => 'all', 'count' => count($rows)], 'warning');
        }

        return true;
    }

    /**
     * SPBE E.3 — akhiri semua sesi user KECUALI sesi saat ini (alur ubah sandi sendiri:
     * perangkat aktif tetap masuk, perangkat lain dicabut).
     */
    public static function destroyOthersForUser($userId)
    {
        $currentId = session_id();
        $query = (new \yii\db\Query())
            ->select(['id', 'session_id'])
            ->from('{{%user_device_session}}')
            ->where(['user_id' => $userId]);
        if ($currentId !== '') {
            $query->andWhere(['<>', 'session_id', $currentId]);
        }
        $rows = $query->all();

        foreach ($rows as $row) {
            if (self::isValidSessionId($row['session_id'])) {
                $file = self::sessionPath($row['session_id']);
                if ($file !== null && is_file($file)) {
                    @unlink($file);
                }
            }
            Yii::$app->db->createCommand()
                ->delete('{{%user_device_session}}', ['id' => $row['id']])
                ->execute();
        }

        return count($rows);
    }

    /**
     * SPBE E.3 — rotasi ID sesi saat ini + cabut semua sesi lain (alur ubah sandi sendiri).
     */
    public static function rotateCurrentAndDestroyOthers($userId)
    {
        $oldSessionId = session_id();
        $destroyed = self::destroyOthersForUser($userId);

        if (Yii::$app->has('session') && Yii::$app->session->getIsActive()) {
            Yii::$app->session->regenerateID(true);
            $newSessionId = session_id();
            if ($oldSessionId !== '' && $newSessionId !== $oldSessionId) {
                Yii::$app->db->createCommand()
                    ->delete('{{%user_device_session}}', [
                        'user_id' => $userId,
                        'session_id' => $oldSessionId,
                    ])
                    ->execute();
            }
            self::register($userId);
        }

        // SPBE F.4 — audit: sesi lain dicabut + rotasi ID sesi (alur ganti sandi)
        AuditLogger::record('session.revoked', ['target_user_id' => (int) $userId, 'mode' => 'rotate', 'count' => (int) $destroyed], 'warning');

        return $destroyed;
    }

    /**
     * SPBE B.7 — token perangkat (session id) masih terdaftar untuk user?
     * Dipakai WebUser untuk memvalidasi identity cookie auto-login.
     */
    public static function deviceTokenValid($userId, $token)
    {
        if (!is_string($token) || !self::isValidSessionId($token)) {
            return false;
        }

        return (new \yii\db\Query())
            ->from('{{%user_device_session}}')
            ->where(['session_id' => $token, 'user_id' => $userId])
            ->exists();
    }

    private static function sessionPath($sessionId)
    {
        if (!self::isValidSessionId($sessionId)) {
            return null;
        }
        $p = session_save_path() ?: sys_get_temp_dir();

        return $p . '/sess_' . $sessionId;
    }

    private static function isValidSessionId($sessionId)
    {
        return is_string($sessionId)
            && preg_match('/^[A-Za-z0-9,-]{16,128}$/', $sessionId) === 1;
    }
}
