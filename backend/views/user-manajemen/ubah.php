<?php

use yii\helpers\Html;
use yii\widgets\ActiveForm;
use backend\models\User;

/* @var $this yii\web\View */
/* @var $model backend\models\User */
$this->title = 'Ubah User: ' . $model->username;
$this->params['breadcrumbs'][] = ['label' => 'Manajemen User', 'url' => ['index']];
$this->params['breadcrumbs'][] = 'Ubah';
?>
<div class="user-manajemen-ubah">

<div class="row">
    <div class="col-md-8">
        <div class="card">
            <div class="card-header"><h3 class="card-title"><i class="fa fa-user-edit"></i> <?= Html::encode($this->title) ?></h3></div>
            <div class="card-body">
                <?php if ($model->hasErrors()): ?>
                    <div class="alert alert-danger"><?= Html::errorSummary($model) ?></div>
                <?php endif; ?>

                <?php $form = ActiveForm::begin(); ?>

                <?= $form->field($model, 'username')->textInput(['maxlength' => true, 'readonly' => true]) ?>

                <?= $form->field($model, 'email')->textInput(['maxlength' => true]) ?>

                <?= $form->field($model, 'nama')->textInput(['maxlength' => true]) ?>

                <?= $form->field($model, 'status')->dropDownList([
                    User::STATUS_ACTIVE => 'Aktif',
                    User::STATUS_DELETED => 'Nonaktif',
                ]) ?>

                <p class="text-muted">
                    Username tidak dapat diubah.
                    Untuk mengganti kata sandi, gunakan <?= Html::a('<i class=\'fa fa-key\'></i> Reset Sandi', ['reset-password', 'id' => $model->id]) ?>.
                </p>

            </div><!-- card-body -->
            <div class="card-footer">
                <?= Html::submitButton('<i class=\'fa fa-save\'></i> Simpan', ['class' => 'btn waves-effect waves-light btn-primary']) ?>
                <?= Html::a('<i class=\'fa fa-arrow-left\'></i> Kembali', ['index'], ['class' => 'btn btn-default']) ?>
            </div><!-- card-footer -->
            <?php ActiveForm::end(); ?>
        </div><!-- card -->
    </div><!-- col -->
</div><!-- row -->

</div>
