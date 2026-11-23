<?php

use yii\helpers\Html;
use yii\widgets\ActiveForm;
use backend\widgets\PasswordField;

/* @var $this yii\web\View */
/* @var $model backend\models\User */
$this->title = 'Reset Sandi: ' . $model->username;
$this->params['breadcrumbs'][] = ['label' => 'Manajemen User', 'url' => ['index']];
$this->params['breadcrumbs'][] = 'Reset Sandi';
?>
<div class="user-manajemen-reset-password">

<div class="row">
    <div class="col-md-6">
        <div class="card">
            <div class="card-header"><h3 class="card-title"><i class="fa fa-key"></i> <?= Html::encode($this->title) ?></h3></div>
            <div class="card-body">
                <p>User: <strong><?= Html::encode($model->username) ?></strong> (<?= Html::encode($model->nama) ?>)</p>
                <p class="text-muted">Semua sesi aktif user ini akan dipaksa logout setelah sandi disimpan.</p>

                <?php if ($error !== null): ?>
                    <div class="alert alert-danger"><?= Html::encode($error) ?></div>
                <?php endif; ?>

                <?php $form = ActiveForm::begin(); ?>

                <?php // SPBE A.3 — sandi baru via widget PasswordField (generate/salin/meter) ?>
                <?= PasswordField::widget([
                    'name' => 'password',
                    'confirmName' => 'password_confirm',
                ]) ?>

            </div><!-- card-body -->
            <div class="card-footer">
                <?= Html::submitButton('<i class=\'fa fa-save\'></i> Simpan Sandi Baru', ['class' => 'btn waves-effect waves-light btn-primary']) ?>
                <?= Html::a('<i class=\'fa fa-arrow-left\'></i> Kembali', ['index'], ['class' => 'btn btn-default']) ?>
            </div><!-- card-footer -->
            <?php ActiveForm::end(); ?>
        </div><!-- card -->
    </div><!-- col -->
</div><!-- row -->

</div>
