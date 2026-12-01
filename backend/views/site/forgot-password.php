<?php
use yii\helpers\Html;
use yii\bootstrap\ActiveForm;

/* @var $this yii\web\View */
/* @var $form yii\bootstrap\ActiveForm */
/* @var $model \common\models\PasswordResetRequestForm */

$this->title = 'Lupa Kata Sandi - SIJAGUNG 2.0';

$fieldOptions1 = [
    'options' => ['class' => 'sjg-field'],
    'inputTemplate' => "<span class='sjg-ic'><svg viewBox='0 0 24 24'><path d='M12 12a4 4 0 100-8 4 4 0 000 8zm0 2c-4 0-8 2-8 5v1h16v-1c0-3-4-5-8-5z'/></svg></span>{input}",
];

// SPBE A.5-fix — pola pesan & layout mengikuti spora (kotak hijau/merah berikon,
// tanpa errorSummary bawaan Yii, tanpa pesan dobel di bawah input)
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
    .sjg-card p.lead { font-size: 13px; color: #8a939b; margin: 0 0 20px; }
    .sjg-field { position: relative; margin-bottom: 16px; text-align: left; }
    .sjg-ic { position: absolute; left: 12px; top: 50%; transform: translateY(-50%); width: 16px; height: 16px; fill: #9aa3ab; }
    .sjg-field input { width: 100%; border: 1px solid #d5d9dd; border-radius: 8px; padding: 11px 12px 11px 38px; font-size: 14px; color: #333; background: #fff; }
    .sjg-field input:focus { border-color: #2f7fd1; outline: none; box-shadow: 0 0 0 3px rgba(47,127,209,.12); }
    .sjg-field .help-block { display: none; }
    .sjg-btn { width: 100%; border: 0; border-radius: 8px; padding: 12px; font-size: 14px; font-weight: 700; letter-spacing: .5px; color: #fff; background: #2f7fd1; cursor: pointer; margin-top: 6px; }
    .sjg-btn:hover { background: #2669ad; }
    .sjg-forgot { margin-top: 14px; }
    .sjg-forgot a { font-size: 13.5px; color: #2f7fd1; text-decoration: none; }
    .sjg-forgot a:hover { text-decoration: underline; }
    .sjg-ok { background: #2e9e5b; color: #fff; border-radius: 8px; padding: 11px 14px; font-size: 13.5px; text-align: left; margin: 0 0 16px; white-space: pre-line; }
    .sjg-warn { background: #d9534f; color: #fff; border-radius: 8px; padding: 11px 14px; font-size: 13.5px; text-align: left; margin: 0 0 16px; white-space: pre-line; }
");
?>

<div class="sjg-wrap">
    <div class="sjg-card">
        <a href="javascript:void(0)" class="sjg-logo"><?= Html::img('@web/logo/logo.png', ['alt' => 'SIJAGUNG 2.0']) ?><br />SIJAGUNG 2.0</a>

        <h3>Lupa Kata Sandi</h3>
        <p class="lead">Masukkan email atau username Anda. Tautan pemulihan akan dikirim ke email (berlaku 1 jam).</p>

        <?php if (Yii::$app->session->hasFlash('success')): ?>
            <div class="sjg-ok"><i class="fa fa-check"></i> <?= Html::encode(Yii::$app->session->getFlash('success')) ?></div>
        <?php endif; ?>

<?php
$this->registerJsFile('https://www.google.com/recaptcha/api.js?render=' . Yii::$app->params['recaptchaV3']['siteKey']);
$this->registerJs("window.onSubmitForgot = function () {
    var t = document.querySelector('[name=\"g-recaptcha-response\"]');
    var f = document.getElementById('forgotpasswordform');
    if (t && t.value) { f.querySelectorAll('[name=\"PasswordResetRequestForm[recaptchaToken]\"]').forEach(function (i) { i.value = t.value; }); } // api.js menaruh token di badge DI LUAR form — salin ke field form
    f.submit();
};
");
?>
        <?php $form = ActiveForm::begin(['id' => 'forgotpasswordform', 'enableClientValidation' => false]); ?>

        <?php $fpErrs = [];
        foreach ($model->getErrors() as $attrMsgs) {
            foreach ((array) $attrMsgs as $m) {
                if ($m !== null && $m !== '' && !in_array($m, $fpErrs, true)) {
                    $fpErrs[] = $m;
                }
            }
        } ?>
        <?php if ($fpErrs): ?>
            <div class="sjg-warn"><i class="fa fa-warning"></i> <?= Html::encode(implode("\n", $fpErrs)) ?></div>
        <?php endif; ?>

        <?= $form
            ->field($model, 'identity', $fieldOptions1)
            ->label(false)
            ->textInput(['placeholder' => $model->getAttributeLabel('identity'), 'autofocus' => true]) ?>

        <?= Html::hiddenInput('PasswordResetRequestForm[recaptchaToken]', '', ['id' => 'fp-recaptcha-token']) ?>

        <?= Html::submitButton('<i class="glyphicon glyphicon-send"></i> Kirim Tautan Pemulihan', [
            'class' => 'sjg-btn',
            'name' => 'forgot-password-button',
            'data-sitekey' => Yii::$app->params['recaptchaV3']['siteKey'],
            'data-callback' => 'onSubmitForgot',
            'data-action' => 'forgot-password',
        ]) ?>

        <?php ActiveForm::end(); ?>

        <div class="sjg-forgot">
            <?= Html::a('<i class="fa fa-arrow-left"></i> Kembali ke halaman masuk', ['site/login']) ?>
        </div>
    </div>
</div>
