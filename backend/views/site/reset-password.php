<?php
use yii\helpers\Html;
use yii\bootstrap\ActiveForm;

/* @var $this yii\web\View */
/* @var $form yii\bootstrap\ActiveForm */
/* @var $model \common\models\ResetPasswordForm */

$this->title = 'Atur Kata Sandi Baru - SIJAGUNG 2.0';

// SPBE A.5-fix — pola pesan & layout mengikuti spora (h3 judul, kotak galat berikon,
// tanpa errorSummary bawaan Yii)
$this->registerCss("
    html, body { margin: 0 !important; padding: 0 !important; height: 100%; background: #274e13; }
    body { background: url('../images/background/login-register.jpg') center/cover no-repeat fixed; }
    .sjg-wrap { position: fixed; inset: 0; display: flex; align-items: center; justify-content: center; overflow: auto; padding: 24px; }
    .sjg-card,
    .sjg-card * { box-sizing: border-box; }
    .sjg-card {width: 440px; background: #fff; border-radius: 12px; box-shadow: 0 10px 40px rgba(0,0,0,.32); padding: 34px 42px 26px; text-align: center; }
    .sjg-logo { display: inline-block; text-decoration: none; color: #2f7fd1; font-size: 13px; letter-spacing: 1px; font-weight: 600; }
    .sjg-logo img { width: 88px; margin-bottom: 4px; }
    .sjg-card h3 { font-size: 16px; color: #333; font-weight: 700; margin: 0 0 8px; }
    .sjg-card p.lead { font-size: 13px; color: #8a939b; margin: 0 0 16px; }
    .sjg-card .form-group { margin-bottom: 16px; text-align: left; }
    .sjg-btn { width: 100%; border: 0; border-radius: 8px; padding: 12px; font-size: 14px; font-weight: 700; letter-spacing: .5px; color: #fff; background: #2f7fd1; cursor: pointer; margin-top: 6px; }
    .sjg-btn:hover { background: #2669ad; }
    .sjg-forgot { margin-top: 14px; }
    .sjg-forgot a { font-size: 13.5px; color: #2f7fd1; text-decoration: none; }
    .sjg-forgot a:hover { text-decoration: underline; }
    .sjg-warn { background: #d9534f; color: #fff; border-radius: 8px; padding: 11px 14px; font-size: 13.5px; text-align: left; margin: 0 0 16px; white-space: pre-line; }
    /* SPBE A.5-fix — blank layout sijagung tidak memuat CSS Bootstrap; gayakan input
       widget PasswordField agar setara gaya halaman lain (sebelumnya default browser) */
    .sjg-card .pwf-group { margin-bottom: 16px; }
    .sjg-card .pwf-group .form-control,
    .sjg-card .pwf-group input[type='password'],
    .sjg-card .pwf-group input[type='text'] {
        display: block;
        width: 100%;
        height: auto;
        padding: 11px 12px;
        font-size: 14px;
        line-height: 1.4;
        color: #333;
        background: #fff;
        border: 1px solid #d5d9dd;
        border-right: 0;
        border-radius: 8px 0 0 8px;
        box-shadow: none;
    }
    .sjg-card .pwf-group .form-control:focus,
    .sjg-card .pwf-group input[type='password']:focus,
    .sjg-card .pwf-group input[type='text']:focus {
        border-color: #2f7fd1;
        outline: none;
        box-shadow: 0 0 0 3px rgba(47,127,209,.12);
    }
    .sjg-card .pw-checklist { font-size: 13px; color: #555; }
");
?>

<div class="sjg-wrap">
    <div class="sjg-card">
        <a href="javascript:void(0)" class="sjg-logo"><?= Html::img('@web/logo/logo.png', ['alt' => 'SIJAGUNG 2.0']) ?><br />SIJAGUNG 2.0</a>

        <h3>Atur Kata Sandi Baru</h3>
        <p class="lead">Buat kata sandi baru Anda. Minimal 8 karakter dengan huruf kecil, kapital, angka, dan simbol.</p>

        <?php $form = ActiveForm::begin(['id' => 'resetpasswordform', 'enableClientValidation' => false]); ?>

        <?php $rpErrs = [];
        foreach ($model->getErrors() as $attrMsgs) {
            foreach ((array) $attrMsgs as $m) {
                if ($m !== null && $m !== '' && !in_array($m, $rpErrs, true)) {
                    $rpErrs[] = $m;
                }
            }
        } ?>
        <?php if ($rpErrs): ?>
            <div class="sjg-warn"><i class="fa fa-warning"></i> <?= Html::encode(implode("\n", $rpErrs)) ?></div>
        <?php endif; ?>

        <?= \backend\widgets\PasswordField::widget([
            'name' => 'ResetPasswordForm[password]',
            'label' => 'Kata Sandi Baru',
            'confirmName' => 'ResetPasswordForm[password_confirm]',
            'confirmLabel' => 'Ulangi Kata Sandi Baru',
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

        <?php ActiveForm::end(); ?>

        <div class="sjg-forgot">
            <?= Html::a('<i class="fa fa-arrow-left"></i> Kembali ke halaman masuk', ['site/login']) ?>
        </div>
    </div>
</div>
