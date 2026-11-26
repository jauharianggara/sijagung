<?php
use yii\helpers\Html;
use yii\bootstrap\ActiveForm;

/* @var $this yii\web\View */
/* @var $form yii\bootstrap\ActiveForm */
/* @var $model \common\models\LoginForm */

$this->title = 'SIJAGUNG 2.0';

$fieldOptions1 = [
    'options' => ['class' => 'sjg-field'],
    'inputTemplate' => "<div class='sjg-inputwrap'><span class='sjg-ic'><svg viewBox='0 0 24 24'><path d='M12 12a4 4 0 100-8 4 4 0 000 8zm0 2c-4 0-8 2-8 5v1h16v-1c0-3-4-5-8-5z'/></svg></span>{input}</div>",
];

$fieldOptions2 = [
    'options' => ['class' => 'sjg-field'],
    'inputTemplate' => "<div class='sjg-inputwrap'><span class='sjg-ic'><svg viewBox='0 0 24 24'><path d='M12 17a2 2 0 100-4 2 2 0 000 4zm6-7h-1V8a5 5 0 00-10 0v2H6a2 2 0 00-2 2v7a2 2 0 002 2h12a2 2 0 002-2v-7a2 2 0 00-2-2zM9 8a3 3 0 016 0v2H9z'/></svg></span>{input}<button type='button' class='sjg-eye' data-pw-action='toggle' data-pw-input='loginform-password' title='Lihat sandi' aria-label='Lihat sandi' tabindex='-1'><svg viewBox='0 0 24 24' width='16' height='16' fill='none' stroke='currentColor' stroke-width='2' stroke-linecap='round' stroke-linejoin='round' aria-hidden='true'><path d='M1 12s4-7 11-7 11 7 11 7-4 7-11 7-11-7-11-7z'/><circle cx='12' cy='12' r='3'/></svg></button></div>",
];

$this->registerCss("
    body { background: url('../images/background/login-register.jpg') center/cover no-repeat fixed; } html, body { margin: 0 !important; padding: 0 !important; height: 100%; }
    .sjg-wrap { position: fixed; inset: 0; display: flex; align-items: center; justify-content: center; overflow: auto; padding: 24px; }
    .sjg-card { width: 440px; background: #fff; border-radius: 12px; box-shadow: 0 10px 35px rgba(0,0,0,.3); padding: 34px 42px 26px; text-align: center; }
    .sjg-logo { display: inline-block; text-decoration: none; color: #2f7fd1; font-size: 13px; letter-spacing: 1px; font-weight: 600; }
    .sjg-logo img { width: 88px; margin-bottom: 4px; }
    .sjg-card h3 { display: none; }
    .sjg-field { position: relative; margin-bottom: 16px; text-align: left; }
    .sjg-inputwrap { position: relative; display: block; }
    .sjg-ic { position: absolute; left: 12px; top: 50%; transform: translateY(-50%); width: 16px; height: 16px; fill: #9aa3ab; }
    .sjg-warn { background: #d9534f; color: #fff; border-radius: 8px; padding: 11px 14px; font-size: 13.5px; text-align: left; margin: 0 0 16px; white-space: pre-line; }
    .sjg-field .help-block { display: none; }
    .sjg-field input { width: 100%; border: 1px solid #d5d9dd; border-radius: 8px; padding: 11px 12px 11px 38px; font-size: 14px; color: #333; background: #fff; }
    .sjg-field .sjg-eye { position: absolute; right: 4px; top: 50%; transform: translateY(-50%); border: 0; background: none; color: #9aa3ab; cursor: pointer; padding: 9px 11px; }
    .sjg-field .sjg-eye:hover { color: #2f7fd1; }
    .sjg-field input#loginform-password { padding-right: 44px; }
    .sjg-field input:focus { border-color: #2f7fd1; outline: none; }
    .sjg-btn { width: 100%; border: 0; border-radius: 8px; padding: 12px; font-size: 14px; font-weight: 700; letter-spacing: .5px; color: #fff; background: #2f7fd1; cursor: pointer; margin-top: 6px; }
    .sjg-btn:hover { background: #2669ad; }
    .sjg-forgot { margin-top: 14px; }
    .sjg-forgot a { font-size: 13.5px; color: #2f7fd1; text-decoration: none; }
    .sjg-forgot a:hover { text-decoration: underline; }
    .sjg-remember { text-align: left; margin: -4px 0 12px; font-size: 13.5px; color: #555; }
    .sjg-remember label { display: inline-flex; align-items: center; gap: 7px; cursor: pointer; font-weight: 400; margin: 0; }
    .sjg-remember input[type=checkbox] { width: 15px; height: 15px; accent-color: #2f7fd1; margin: 0; cursor: pointer; }
");
$this->registerJsFile('@web/js/password-field.js?v=' . filemtime(Yii::getAlias('@app/web/js/password-field.js')), ['position' => \yii\web\View::POS_END]);
$this->registerJsFile('https://www.google.com/recaptcha/api.js?render=' . Yii::$app->params['recaptchaV3']['siteKey']);
$this->registerJs("window.onSubmitLogin = function () { document.getElementById('loginform').submit(); };");
$this->registerJs("(function () { var init = setInterval(function () { var f = document.getElementById('loginform'); if (!f) return; clearInterval(init); f.addEventListener('submit', function (e) { if (this.dataset.rcSent === '1') { e.preventDefault(); return; } this.dataset.rcSent = '1'; }); }, 50); })();");
?>

<div class="sjg-wrap">
    <div class="sjg-card">
        <?php if (Yii::$app->session->hasFlash('success')): ?>
            <div class="alert alert-success"><?= Html::encode(Yii::$app->session->getFlash('success')) ?></div>
        <?php endif; ?>
        <?php $form = ActiveForm::begin(['id' => 'loginform', 'enableClientValidation' => false, 'options' => ['class' => 'form-horizontal']]); ?>

        <a href="javascript:void(0)" class="sjg-logo"><?= Html::img('@web/logo/logo.png', ['alt' => 'SIJAGUNG 2.0']) ?><br />SIJAGUNG 2.0</a>

        <?php $loginErrs = [];
        foreach ($model->getErrors() as $attrMsgs) {
            foreach ((array) $attrMsgs as $m) {
                if ($m !== null && $m !== '' && !in_array($m, $loginErrs, true)) {
                    $loginErrs[] = $m;
                }
            }
        } ?>
        <?php if ($loginErrs): ?>
            <div class="sjg-warn"><i class="fa fa-warning"></i> <?= Html::encode(implode("\n", $loginErrs)) ?></div>
        <?php endif; ?>

        <?= $form
            ->field($model, 'username', $fieldOptions1)
            ->label(false)
            ->textInput(['placeholder' => $model->getAttributeLabel('username')]) ?>

        <?= $form
            ->field($model, 'password', $fieldOptions2)
            ->label(false)
            ->passwordInput(['placeholder' => $model->getAttributeLabel('password')]) ?>

        <div class="sjg-remember">
            <?= Html::activeCheckbox($model, 'rememberMe', ['label' => 'Ingat saya di perangkat ini', 'value' => '1', 'uncheck' => '0']) ?>
        </div>

        <?= Html::button('<i class="glyphicon glyphicon-log-in"></i> Masuk Aplikasi', [
            'class' => 'sjg-btn g-recaptcha',
            'name' => 'login-button',
            'data-sitekey' => Yii::$app->params['recaptchaV3']['siteKey'],
            'data-callback' => 'onSubmitLogin',
            'data-action' => 'login',
        ]) ?>

        <div class="sjg-forgot">
            <?= Html::a('Lupa Kata Sandi?', ['site/forgot-password']) ?>
        </div>

        <?php ActiveForm::end(); ?>
    </div>
</div>
