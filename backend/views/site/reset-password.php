<?php
use yii\helpers\Html;
use yii\bootstrap\ActiveForm;

/* @var $this yii\web\View */
/* @var $form yii\bootstrap\ActiveForm */
/* @var $model \common\models\ResetPasswordForm */

$this->title = 'Kata Sandi Baru - SIJAGUNG 2.0';

$this->registerCss("
    html, body { margin: 0 !important; padding: 0 !important; height: 100%; background: #274e13; }
    body { background: url('../images/background/login-register.jpg') center/cover no-repeat fixed; }
    .sjg-wrap { position: fixed; inset: 0; display: flex; align-items: center; justify-content: center; overflow: auto; padding: 24px; }
    .sjg-card,
    .sjg-card * { box-sizing: border-box; }
    .sjg-card {width: 440px; background: #fff; border-radius: 12px; box-shadow: 0 10px 40px rgba(0,0,0,.32); padding: 34px 42px 26px; text-align: center; }
    .sjg-logo { display: inline-block; text-decoration: none; color: #2f7fd1; font-size: 13px; letter-spacing: 1px; font-weight: 600; }
    .sjg-logo img { width: 88px; margin-bottom: 4px; }
    .sjg-card p.lead { font-size: 13px; color: #8a939b; margin: 0 0 16px; }
    .sjg-card .form-group { margin-bottom: 16px; text-align: left; }
    .sjg-btn { width: 100%; border: 0; border-radius: 8px; padding: 12px; font-size: 14px; font-weight: 700; letter-spacing: .5px; color: #fff; background: #2f7fd1; cursor: pointer; margin-top: 6px; }
    .sjg-btn:hover { background: #2669ad; }
    .sjg-forgot { margin-top: 14px; }
    .sjg-forgot a { font-size: 13.5px; color: #2f7fd1; text-decoration: none; }
    .sjg-forgot a:hover { text-decoration: underline; }
");
?>

<div class="sjg-wrap">
    <div class="sjg-card">
        <?php $form = ActiveForm::begin(['id' => 'resetpasswordform', 'enableClientValidation' => false, 'options' => ['class' => 'form-horizontal']]); ?>

        <?= $form->errorSummary($model) ?>

        <a href="javascript:void(0)" class="sjg-logo"><?= Html::img('@web/logo/logo.png', ['alt' => 'SIJAGUNG 2.0']) ?><br />SIJAGUNG 2.0</a>

        <p class="lead">Buat kata sandi baru Anda. Minimal 8 karakter dengan huruf kecil, kapital, angka, dan simbol.</p>

        <?= \backend\widgets\PasswordField::widget([
            'name' => 'ResetPasswordForm[password]',
            'label' => 'Kata Sandi Baru',
            'confirmName' => 'ResetPasswordForm[password_confirm]',
            'confirmLabel' => 'Ulangi Kata Sandi Baru',
            'hint' => 'Minimal 8 karakter dengan huruf kecil, huruf kapital, angka, dan simbol.',
            'options' => [
                'id' => 'resetpasswordform-password',
                'required' => true,
                'placeholder' => 'Kata sandi baru',
                'autofocus' => true,
            ],
            'confirmOptions' => [
                'id' => 'resetpasswordform-password_confirm',
                'required' => true,
                'placeholder' => 'Ulangi kata sandi baru',
            ],
        ]) ?>

        <?= Html::submitButton('<i class="glyphicon glyphicon-ok"></i> Simpan Kata Sandi Baru', [
            'class' => 'sjg-btn',
            'name' => 'reset-password-button',
        ]) ?>

        <div class="sjg-forgot">
            <?= Html::a('<i class="fa fa-arrow-left"></i> Kembali ke halaman masuk', ['site/login']) ?>
        </div>
        <?php ActiveForm::end(); ?>
    </div>
</div>
