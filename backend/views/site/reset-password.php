<?php
use yii\helpers\Html;
use yii\bootstrap\ActiveForm;

/* @var $this yii\web\View */
/* @var $form yii\bootstrap\ActiveForm */
/* @var $model \common\models\ResetPasswordForm */

$this->title = 'Kata Sandi Baru - SIJAGUNG 2.0';

$fieldOptions1 = [
    'options' => ['class' => 'sjg-field'],
    'inputTemplate' => "<div class='sjg-inputwrap'><span class='sjg-ic'><svg viewBox='0 0 24 24'><path d='M12 17a2 2 0 100-4 2 2 0 000 4zm6-7h-1V8a5 5 0 00-10 0v2H6a2 2 0 00-2 2v7a2 2 0 002 2h12a2 2 0 002-2v-7a2 2 0 00-2-2zM9 8a3 3 0 016 0v2H9z'/></svg></span>{input}<a class='sjg-eye' href='javascript:void(0)' title='Lihat kata sandi'></a></div>",
];
$fieldOptions2 = [
    'options' => ['class' => 'sjg-field'],
    'inputTemplate' => "<div class='sjg-inputwrap'><span class='sjg-ic'><svg viewBox='0 0 24 24'><path d='M9 16.2L4.8 12l-1.4 1.4L9 19 21 7l-1.4-1.4z'/></svg></span>{input}<a class='sjg-eye' href='javascript:void(0)' title='Lihat kata sandi'></a></div>",
];

$js = <<<JS
function simpakUpdateMeter() {
    var v = document.getElementById('resetpasswordform-password').value;
    var score = 0;
    if (v.length >= 8) score++;
    if (/[a-z]/.test(v)) score++;
    if (/[A-Z]/.test(v)) score++;
    if (/[0-9]/.test(v)) score++;
    if (/[^a-zA-Z0-9]/.test(v)) score++;
    var pct = score * 20;
    var label = 'Sangat lemah';
    var color = '#d9534f';
    if (score === 5) { label = 'Sangat kuat'; color = '#5cb85c'; }
    else if (score === 4) { label = 'Kuat'; color = '#5cb85c'; }
    else if (score === 3) { label = 'Sedang'; color = '#f0ad4e'; }
    else if (score === 2) { label = 'Lemah'; color = '#d9534f'; }
    var bar = document.getElementById('password-meter-bar');
    var txt = document.getElementById('password-meter-text');
    if (bar) { bar.style.width = pct + '%'; bar.style.backgroundColor = color; }
    if (txt) { txt.textContent = 'Kekuatan sandi: ' + label; }
}
if (document.getElementById('resetpasswordform-password')) {
    document.getElementById('resetpasswordform-password').addEventListener('input', simpakUpdateMeter);
}
JS;
$this->registerJs($js);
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
    .sjg-field { position: relative; margin-bottom: 16px; text-align: left; }
    .sjg-ic { position: absolute; left: 12px; top: 50%; transform: translateY(-50%); width: 16px; height: 16px; fill: #9aa3ab; }
    .sjg-field input { width: 100%; border: 1px solid #d5d9dd; border-radius: 8px; padding: 11px 38px 11px 38px; font-size: 14px; color: #333; background: #fff; }
    .sjg-field input:focus { border-color: #2f7fd1; outline: none; box-shadow: 0 0 0 3px rgba(47,127,209,.12); }
    .sjg-inputwrap { position: relative; display: block; }
    .sjg-eye { position: absolute; right: 12px; top: 50%; transform: translateY(-50%); width: 18px; height: 18px; cursor: pointer; color: #9aa3ab; z-index: 5; }
    .sjg-eye:hover { color: #2f7fd1; }
    .sjg-eye svg { display: block; }
    .sjg-btn { width: 100%; border: 0; border-radius: 8px; padding: 12px; font-size: 14px; font-weight: 700; letter-spacing: .5px; color: #fff; background: #2f7fd1; cursor: pointer; margin-top: 6px; }
    .sjg-btn:hover { background: #2669ad; }
    .sjg-meter { margin: -6px 0 16px; text-align: left; }
    .sjg-meter .progress { height: 6px; margin-bottom: 4px; background: #e9ecef; border-radius: 4px; overflow: hidden; }
    .sjg-forgot { margin-top: 14px; }
    .sjg-forgot a { font-size: 13.5px; color: #2f7fd1; text-decoration: none; }
    .sjg-forgot a:hover { text-decoration: underline; }
");
?>

<div class="sjg-wrap">
    <div class="sjg-card">
        <?php $form = ActiveForm::begin(['id' => 'resetpasswordform', 'enableClientValidation' => false, 'options' => ['class' => 'form-horizontal']]); ?>

        <?= $form->errorSummary($model) ?>

        <a href="javascript:void(0)" class="sjg-logo"><img src="../logo/logo.png" alt="SIJAGUNG 2.0" /><br />SIJAGUNG 2.0</a>

        <p class="lead">Buat kata sandi baru Anda. Minimal 8 karakter dengan huruf kecil, kapital, angka, dan simbol.</p>

        <?= $form
            ->field($model, 'password', $fieldOptions1)
            ->label(false)
            ->passwordInput(['placeholder' => $model->getAttributeLabel('password'), 'autofocus' => true]) ?>

        <div class="sjg-meter">
            <div class="progress">
                <div id="password-meter-bar" class="progress-bar" role="progressbar" style="width:0%;"></div>
            </div>
            <small id="password-meter-text" class="text-muted">Kekuatan sandi: -</small>
        </div>

        <?= $form
            ->field($model, 'password_confirm', $fieldOptions2)
            ->label(false)
            ->passwordInput(['placeholder' => $model->getAttributeLabel('password_confirm')]) ?>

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

<script>
(function () {
    var eyeOpen = '<svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="1.6"><path d="M2 12s3.5-6 10-6 10 6 10 6-3.5 6-10 6-10-6-10-6z"/><circle cx="12" cy="12" r="3"/></svg>';
    var eyeOff = '<svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="1.6"><path d="M2 12s3.5-6 10-6 10 6 10 6-3.5 6-10 6-10-6-10-6z"/><circle cx="12" cy="12" r="3"/><path d="M4 4l16 16"/></svg>';
    document.querySelectorAll('.sjg-eye').forEach(function (eye) {
        eye.innerHTML = eyeOff;
        eye.addEventListener('click', function () {
            var input = eye.closest('.sjg-inputwrap').querySelector('input');
            var show = input.type === 'password';
            input.type = show ? 'text' : 'password';
            eye.innerHTML = show ? eyeOpen : eyeOff;
        });
    });
})();
</script>
