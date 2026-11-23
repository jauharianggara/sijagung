<?php

use yii\helpers\Html;
use yii\widgets\ActiveForm;
use backend\widgets\PasswordField;

/* @var $this yii\web\View */
/* @var $model backend\models\ProfilPlant */
/* @var $user backend\models\User */

$this->title = 'Reset Password';
$this->params['breadcrumbs'][] = ['label' => 'Profil Plant', 'url' => ['index']];
$this->params['breadcrumbs'][] = ['label' => $model->nama_plant, 'url' => ['view', 'id' => $model->id]];
$this->params['breadcrumbs'][] = $this->title;
?>
<div class="profil-plant-reset-password">
    <?php foreach (['error' => 'alert-danger', 'success' => 'alert-success'] as $flashKey => $flashClass): ?>
        <?php if (Yii::$app->session->hasFlash($flashKey)): ?>
            <div class="alert <?= $flashClass ?>"><?= Html::encode(Yii::$app->session->getFlash($flashKey)) ?></div>
        <?php endif; ?>
    <?php endforeach; ?>
    <div class="card card-primary">
        <div class="card-header">
            <h3 class="card-title">Reset Password: <?= Html::encode($model->nama_plant) ?></h3>
        </div>
        <div class="card-body">
            <?php $form = ActiveForm::begin(); ?>
            <div class="form-group">
                <label class="control-label">Username</label>
                <input type="text" class="form-control" value="<?= Html::encode($user->username) ?>" disabled>
            </div>
            <?= PasswordField::widget([
                'name' => 'new_password',
                'label' => 'Password Baru',
                'confirmName' => 'confirm_password',
                'confirmLabel' => 'Konfirmasi Password Baru',
            ]) ?>
            <div class="help-block" style="margin-bottom:10px">
                Minimal 8 karakter, mengandung huruf kecil, huruf kapital, angka, dan simbol.
                Tidak boleh sama dengan 3 kata sandi terakhir. Gunakan tombol Generate untuk sandi acak yang sudah memenuhi kebijakan.
            </div>
            <div class="form-group">
                <?= Html::submitButton('<i class="fa fa-save"></i> Reset Password', ['class' => 'btn btn-danger']) ?>
                <?= Html::a('Batal', ['index'], ['class' => 'btn btn-secondary']) ?>
            </div>
            <?php ActiveForm::end(); ?>
        </div>
    </div>
</div>
