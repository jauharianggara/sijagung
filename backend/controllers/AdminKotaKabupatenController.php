<?php

namespace backend\controllers;

use Yii;
use backend\models\User;
use hscstudio\mimin\models\AuthAssignment;

use backend\models\AdminKotaKabupaten;
use backend\models\AdminKotaKabupatenSearch;
use yii\web\Controller;
use yii\web\NotFoundHttpException;
use yii\filters\VerbFilter;

/**
 * AdminKotaKabupatenController implements the CRUD actions for AdminKotaKabupaten model.
 */
class AdminKotaKabupatenController extends Controller
{
    /**
     * @inheritdoc
     */
    public function behaviors()
    {
        return [
            'verbs' => [
                'class' => VerbFilter::className(),
                'actions' => [
                    'delete' => ['POST'],
                ],
            ],
        ];
    }

    /**
     * Lists all AdminKotaKabupaten models.
     * @return mixed
     */
    public function actionIndex()
    {
        $searchModel = new AdminKotaKabupatenSearch();
        $dataProvider = $searchModel->search(Yii::$app->request->queryParams);

        return $this->render('index', [
            'searchModel' => $searchModel,
            'dataProvider' => $dataProvider,
        ]);
    }

    /**
     * Displays a single AdminKotaKabupaten model.
     * @param integer $id
     * @return mixed
     */
    public function actionView($id)
    {
        return $this->render('view', [
            'model' => $this->findModel($id),
        ]);
    }

    /**
     * Creates a new AdminKotaKabupaten model.
     * If creation is successful, the browser will be redirected to the 'view' page.
     * @return mixed
     */
    public function actionCreate()
    {
        $model = new AdminKotaKabupaten();

        $post = Yii::$app->request->post();
        $password = (string) (isset($post['password']) ? $post['password'] : '');
        $konfirmasi = (string) (isset($post['password_confirm']) ? $post['password_confirm'] : '');

        if ($model->load($post)) {
            // SPBE A.3 — sandi awal dari form (widget PasswordField), divalidasi sebelum create
            $errorSandi = \common\components\PasswordPolicy::validateSandi($password);
            if ($errorSandi === null && $password !== $konfirmasi) {
                $errorSandi = 'Konfirmasi password tidak sama dengan password.';
            }
            if ($errorSandi !== null) {
                $model->addError('password', $errorSandi);
                return $this->render('create', [
                    'model' => $model,
                ]);
            }
            // UAT N5 — User wajib dibuat SEBELUM admin_kota_kabupaten (FK id_user), bukan sesudah,
            // agar INSERT admin_kota_kabupaten tidak gagal 1452 dengan id_user kosong.
            $user = User::find()->where(['email' => $model->email])->one();
            if ($user == null) {
                $user = new User();
                $user->username = $model->username;
                $user->nama = $model->nama;
                $user->setPassword($password);
                $user->generateAuthKey(); // SPBE E.3 — kunci auth_key selalu diisi saat pembuatan akun
                $user->email = $model->email;
                $user->status = 10;
                if (!$user->save()) {
                    $model->addError('username', 'Gagal membuat akun user terkait.');
                    return $this->render('create', ['model' => $model]);
                }
            }
            $model->id_user = $user->id;
            if ($model->save()) {
                $authAssignment = new AuthAssignment();
                $authAssignment->item_name = 'adminkotakabupaten';
                $authAssignment->user_id = (string) $user->id;
                $authAssignment->created_at = time();
                // SPBE D.2 — simpan dengan pemeriksaan
                if (!$authAssignment->save()) {
                    Yii::$app->session->setFlash('danger', 'Gagal menyimpan peran admin kota/kabupaten.');
                }
                return $this->redirect(['index']);
            }
        }
        return $this->render('create', [
            'model' => $model,
        ]);
    }

    /**
     * Updates an existing AdminKotaKabupaten model.
     * If update is successful, the browser will be redirected to the 'view' page.
     * @param integer $id
     * @return mixed
     */
    public function actionUpdate($id)
    {
        $model = $this->findModel($id);

        if ($model->load(Yii::$app->request->post()) && $model->save()) {
            return $this->redirect(['view', 'id' => $model->id]);
        } else {
            return $this->render('update', [
                'model' => $model,
            ]);
        }
    }

    /**
     * Deletes an existing AdminKotaKabupaten model.
     * If deletion is successful, the browser will be redirected to the 'index' page.
     * @param integer $id
     * @return mixed
     */
    public function actionDelete($id)
    {
        $this->findModel($id)->delete();

        return $this->redirect(['index']);
    }

    /**
     * Finds the AdminKotaKabupaten model based on its primary key value.
     * If the model is not found, a 404 HTTP exception will be thrown.
     * @param integer $id
     * @return AdminKotaKabupaten the loaded model
     * @throws NotFoundHttpException if the model cannot be found
     */
    protected function findModel($id)
    {
        if (($model = AdminKotaKabupaten::findOne($id)) !== null) {
            // SPBE C.4 — hanya pemilik akun admin kota/kabupaten (atau admin pusat) yang boleh mengakses
            \common\components\AksesData::pastikanMilik($model->id_user);
            return $model;
        } else {
            throw new NotFoundHttpException('The requested page does not exist.');
        }
    }
}
