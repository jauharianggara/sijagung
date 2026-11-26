<?php
use yii\helpers\Html;

/* @var $this yii\web\View */

$this->title = 'Tautan Kedaluwarsa - SIJAGUNG 2.0';

$this->registerCss("
    html, body { margin: 0 !important; padding: 0 !important; height: 100%; background: #274e13; }
    body { background: url('../images/background/login-register.jpg') center/cover no-repeat fixed; }
    .sjg-wrap { position: fixed; inset: 0; display: flex; align-items: center; justify-content: center; overflow: auto; padding: 24px; }
    .sjg-card,
    .sjg-card * { box-sizing: border-box; }
    .sjg-card {width: 440px; background: #fff; border-radius: 12px; box-shadow: 0 10px 40px rgba(0,0,0,.32); padding: 34px 42px 26px; text-align: center; }
    .sjg-logo { display: inline-block; text-decoration: none; color: #2f7fd1; font-size: 13px; letter-spacing: 1px; font-weight: 600; }
    .sjg-logo img { width: 88px; margin-bottom: 4px; }
    .sjg-card h4 { font-size: 16px; color: #333; font-weight: 700; margin: 14px 0 8px; }
    .sjg-card p.lead { font-size: 13px; color: #8a939b; margin: 0 0 20px; }
    .sjg-btn { display: block; border: 0; border-radius: 8px; padding: 12px; font-size: 14px; font-weight: 700; letter-spacing: .5px; color: #fff; background: #2f7fd1; cursor: pointer; text-decoration: none; margin-top: 6px; }
    .sjg-btn:hover { background: #2669ad; }
    .sjg-forgot { margin-top: 14px; }
    .sjg-forgot a { font-size: 13.5px; color: #2f7fd1; text-decoration: none; }
    .sjg-forgot a:hover { text-decoration: underline; }
");
?>

<div class="sjg-wrap">
    <div class="sjg-card">
        <a href="javascript:void(0)" class="sjg-logo"><?= Html::img('@web/logo/logo.png', ['alt' => 'SIJAGUNG 2.0']) ?><br />SIJAGUNG 2.0</a>

        <h4><i class="glyphicon glyphicon-time"></i> Tautan Kedaluwarsa</h4>
        <p class="lead">Tautan pemulihan kata sandi tidak valid atau sudah kedaluwarsa. Silakan minta tautan baru.</p>

        <?= Html::a('Minta Tautan Baru', ['site/forgot-password'], ['class' => 'sjg-btn']) ?>
        <div class="sjg-forgot">
            <?= Html::a('<i class="fa fa-arrow-left"></i> Kembali ke halaman masuk', ['site/login']) ?>
        </div>
    </div>
</div>
