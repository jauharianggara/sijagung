<?php

use yii\helpers\Html;
use yii\widgets\ActiveForm;
use backend\models\User;
use backend\widgets\PasswordField;

/* @var $this yii\web\View */
/* @var $model backend\models\User */
$this->title = 'Tambah User';
$this->params['breadcrumbs'][] = ['label' => 'Manajemen User', 'url' => ['index']];
$this->params['breadcrumbs'][] = $this->title;
?>
<div class="user-manajemen-entry">

<div class="row">
    <div class="col-md-8">
        <div class="card">
            <div class="card-header"><h3 class="card-title"><i class="fa fa-user-plus"></i> <?= Html::encode($this->title) ?></h3></div>
            <div class="card-body">
                <?php if ($model->hasErrors()): ?>
                    <div class="alert alert-danger"><?= Html::errorSummary($model) ?></div>
                <?php endif; ?>

                <?php $form = ActiveForm::begin(); ?>

                <?= $form->field($model, 'username')->textInput(['maxlength' => true]) ?>

                <?= $form->field($model, 'email')->textInput(['maxlength' => true]) ?>

                <?= $form->field($model, 'nama')->textInput(['maxlength' => true]) ?>

                <?= $form->field($model, 'status')->dropDownList([
                    User::STATUS_ACTIVE => 'Aktif',
                    User::STATUS_DELETED => 'Nonaktif',
                ]) ?>

                <?php // SPBE A.3 — sandi awal via widget PasswordField (generate/salin/meter) ?>
                <?= PasswordField::widget([
                    'name' => 'password',
                    'confirmName' => 'password_confirm',
                ]) ?>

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
