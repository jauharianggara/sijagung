<?php

namespace backend\controllers;

use Yii;
use backend\models\User;
use common\components\PasswordPolicy;
use yii\data\ActiveDataProvider;
use yii\db\Query;
use yii\filters\VerbFilter;
use yii\web\Controller;
use yii\web\NotFoundHttpException;

/**
 * Manajemen user native (pengganti modul mimin/user):
 * daftar user, tambah user, ubah data, dan reset kata sandi.
 * Semua operasi berupa halaman penuh (anti-popup).
 */
class UserManajemenController extends Controller
{
    /**
     * @inheritdoc
     */
    public function behaviors()
    {
        return [
            'verbs' => [
                'class' => VerbFilter::className(),
            ],
        ];
    }

    /**
     * Peta role per user dari auth_assignment (nama item) —
     * difilter ke auth_item agar hanya role yang masih ada.
     */
    private function rolesByUser()
    {
        $rows = (new Query())
            ->select(['ua.user_id AS user_id', 'ua.item_name AS item_name'])
            ->from(['ua' => '{{%auth_assignment}}'])
            ->innerJoin(['ai' => '{{%auth_item}}'], 'ai.name = ua.item_name')
            ->all();
        $map = [];
        foreach ($rows as $row) {
            $map[(int) $row['user_id']][] = $row['item_name'];
        }
        return $map;
    }

    /**
     * Grid daftar user + cari (q: username/nama/email) + filter status & role.
     */
    public function actionIndex()
    {
        $q = trim((string) Yii::$app->request->get('q'));
        $status = Yii::$app->request->get('status');
        $statusOk = $status !== null && $status !== ''
            && in_array((int) $status, [User::STATUS_ACTIVE, User::STATUS_DELETED], true);
        $role = trim((string) Yii::$app->request->get('role'));
        $roleOk = $role !== '' && Yii::$app->authManager->getRole($role) !== null;

        $query = User::find();
        if ($q !== '') {
            $query->andWhere(['or',
                ['like', 'username', $q],
                ['like', 'nama', $q],
                ['like', 'email', $q],
            ]);
        }
        if ($statusOk) {
            $query->andWhere(['status' => (int) $status]);
        }
        if ($roleOk) {
            $query->andWhere(['in', 'id',
                (new Query())->select('user_id')->from('{{%auth_assignment}}')->where(['item_name' => $role]),
            ]);
        }

        $dataProvider = new ActiveDataProvider([
            'query' => $query,
            'pagination' => ['pageSize' => 20],
            'sort' => ['defaultOrder' => ['username' => SORT_ASC]],
        ]);

        return $this->render('index', [
            'dataProvider' => $dataProvider,
            'rolesByUser' => $this->rolesByUser(),
            'q' => $q,
            'status' => $statusOk ? (string) (int) $status : '',
            'role' => $roleOk ? $role : '',
        ]);
    }

    /**
     * Tambah user baru (username, email, nama, status, sandi awal).
     */
    public function actionEntry()
    {
        $model = new User();
        $post = Yii::$app->request->post();
        $password = (string) (isset($post['password']) ? $post['password'] : '');
        $konfirmasi = (string) (isset($post['password_confirm']) ? $post['password_confirm'] : '');
        $model->status = User::STATUS_ACTIVE;

        if ($post) {
            $data = isset($post['User']) && is_array($post['User']) ? $post['User'] : [];
            $model->username = trim((string) (isset($data['username']) ? $data['username'] : ''));
            $model->email = trim((string) (isset($data['email']) ? $data['email'] : ''));
            $model->nama = trim((string) (isset($data['nama']) ? $data['nama'] : ''));
            $model->status = (int) (isset($data['status']) ? $data['status'] : User::STATUS_ACTIVE);

            // Validasi inline — tidak mengubah rules global model User
            if ($model->username === '') {
                $model->addError('username', 'Username wajib diisi.');
            } elseif (!preg_match('/^[a-zA-Z0-9_.-]+$/', $model->username)) {
                $model->addError('username', 'Username hanya boleh huruf, angka, titik, garis bawah, dan tanda hubung.');
            } elseif (User::find()->where(['username' => $model->username])->exists()) {
                $model->addError('username', 'Username sudah dipakai.');
            }
            if ($model->email === '') {
                $model->addError('email', 'Email wajib diisi.');
            } elseif (!filter_var($model->email, FILTER_VALIDATE_EMAIL)) {
                $model->addError('email', 'Format email tidak valid.');
            } elseif (User::find()->where(['email' => $model->email])->exists()) {
                $model->addError('email', 'Email sudah dipakai.');
            }
            if ($model->nama === '') {
                $model->addError('nama', 'Nama wajib diisi.');
            }
            if (!in_array($model->status, [User::STATUS_ACTIVE, User::STATUS_DELETED], true)) {
                $model->addError('status', 'Status tidak valid.');
            }

            // SPBE A.3 — sandi awal dari widget PasswordField
            $errorSandi = PasswordPolicy::validateSandi($password);
            if ($errorSandi === null && $password !== $konfirmasi) {
                $errorSandi = 'Konfirmasi password tidak sama dengan password.';
            }
            if ($errorSandi !== null) {
                $model->addError('new_password', $errorSandi);
            }

            if (!$model->hasErrors()) {
                $model->setPassword($password);
                $model->generateAuthKey();
                if ($model->save(false)) {
                    PasswordPolicy::catatGanti($model->id, null);
                    Yii::$app->session->setFlash('success', 'User "' . $model->username . '" berhasil dibuat.');
                    return $this->redirect(['index']);
                }
                $model->addError('username', 'User gagal disimpan.');
            }
        }

        return $this->render('entry', ['model' => $model]);
    }

    /**
     * Ubah data user (email, nama, status) — username tidak bisa diubah.
     */
    public function actionUbah($id)
    {
        $model = $this->findModel($id);
        $post = Yii::$app->request->post();

        if ($post) {
            $data = isset($post['User']) && is_array($post['User']) ? $post['User'] : [];
            $email = trim((string) (isset($data['email']) ? $data['email'] : ''));
            $nama = trim((string) (isset($data['nama']) ? $data['nama'] : ''));
            $status = (int) (isset($data['status']) ? $data['status'] : $model->status);

            if ($email === '') {
                $model->addError('email', 'Email wajib diisi.');
            } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
                $model->addError('email', 'Format email tidak valid.');
            } elseif (User::find()->where(['email' => $email])->andWhere(['!=', 'id', $model->id])->exists()) {
                $model->addError('email', 'Email sudah dipakai user lain.');
            }
            if ($nama === '') {
                $model->addError('nama', 'Nama wajib diisi.');
            }
            if (!in_array($status, [User::STATUS_ACTIVE, User::STATUS_DELETED], true)) {
                $model->addError('status', 'Status tidak valid.');
            }

            if (!$model->hasErrors()) {
                $model->email = $email;
                $model->nama = $nama;
                $model->status = $status;
                if ($model->save(false)) {
                    Yii::$app->session->setFlash('success', 'Data user "' . $model->username . '" berhasil diubah.');
                    return $this->redirect(['index']);
                }
                $model->addError('email', 'Data user gagal disimpan.');
            }
        }

        return $this->render('ubah', ['model' => $model]);
    }

    /**
     * Reset kata sandi user (halaman form 2 field, kebijakan A.3 + riwayat).
     */
    public function actionResetPassword($id)
    {
        $model = $this->findModel($id);
        $post = Yii::$app->request->post();
        $password = (string) (isset($post['password']) ? $post['password'] : '');
        $konfirmasi = (string) (isset($post['password_confirm']) ? $post['password_confirm'] : '');
        $error = null;

        if ($post) {
            // SPBE A.3 — kompleksitas sandi
            $error = PasswordPolicy::validateSandi($password);
            if ($error === null && $password !== $konfirmasi) {
                $error = 'Konfirmasi password tidak sama dengan password.';
            }
            // SPBE A.3 — larang sama dengan 3 sandi terakhir user ini
            if ($error === null && PasswordPolicy::cocokRiwayat($model->id, $password, $model->password_hash)) {
                $error = 'Kata sandi baru tidak boleh sama dengan 3 kata sandi terakhir user ini.';
            }
            if ($error === null) {
                $oldHash = $model->password_hash;
                $model->setPassword($password);
                $model->generateAuthKey(); // SPBE E.3 — re-keying auth_key saat admin reset sandi
                if ($model->save(false)) {
                    PasswordPolicy::catatGanti($model->id, $oldHash);
                    // Paksa logout semua sesi user terkait
                    if (class_exists('common\components\SessionRegistry')) {
                        \common\components\SessionRegistry::destroyAllForUser($model->id);
                    }
                    Yii::$app->session->setFlash('success', 'Kata sandi user "' . $model->username . '" berhasil direset.');
                    return $this->redirect(['index']);
                }
                $error = 'Kata sandi gagal disimpan.';
            }
        }

        return $this->render('reset-password', ['model' => $model, 'error' => $error]);
    }

    /**
     * @param integer $id
     * @return User
     */
    protected function findModel($id)
    {
        if (($model = User::findOne($id)) !== null) {
            return $model;
        }
        throw new NotFoundHttpException('User tidak ditemukan.');
    }
}
