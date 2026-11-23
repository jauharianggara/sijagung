<?php

/* @var $this \yii\web\View */
/* @var $content string */

use yii\helpers\Html;
use yii\bootstrap\Nav;
use yii\bootstrap\NavBar;
use yii\bootstrap\Carousel;
use yii\widgets\Breadcrumbs;
use frontend\assets\AppAsset;
use backend\assets\AppLandingAsset;
use common\widgets\Alert;
use yii\helpers\Url;


AppLandingAsset::register($this);
?>
<?php $this->beginPage() ?>
<!DOCTYPE html>
<html lang="<?= Yii::$app->language ?>">
<head>
    <meta charset="<?= Yii::$app->charset ?>">
    <meta http-equiv="X-UA-Compatible" content="IE=edge">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <?= Html::csrfMetaTags() ?>
    <title><?= Html::encode($this->title) ?></title>
    <?php $this->head() ?>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/Chart.js/2.7.3/Chart.js"></script>

</head>
<body>
    <div id="background"></div>
<?php $this->beginBody() ?>

<div class="wrap">
    <?php
    NavBar::begin([
        'brandLabel' => 'SIJAGUNG 2.0',
        'brandUrl' => Url::toRoute('site/landing'),
        'options' => [
            'class' => 'navbar navbar-neraca navbar-fixed-top',
        ],
    ]);
    $menuItems = [
        ['label' => 'Home', 'url' => ['/site/landing']],
        ['label' => 'Data Pembelian', 'url' => ['/site/data-pembelian']],
        ['label' => 'Data Stok', 'url' => ['/site/data-stok']],
        ['label' => 'Data Proyeksi', 'url' => ['/site/data-proyeksi']],
        ['label' => 'Login', 'url' => ['/site/login']],
    ];
    echo Nav::widget([
        'options' => ['class' => 'navbar-nav navbar-right'],
        'items' => $menuItems,
    ]);
    NavBar::end();
    ?>

        <?= Breadcrumbs::widget([
            'links' => isset($this->params['breadcrumbs']) ? $this->params['breadcrumbs'] : [],
        ]) ?>
        <?= Alert::widget() ?>
        <?= $content ?>

</div>

<footer class="footer">
    <div class="container">
        <p class="pull-left">&copy; <?= date('Y') ?></p>

        <p class="pull-right"></p>
    </div>
</footer>

    <?php if (!Yii::$app->user->getIsGuest() && Yii::$app->session->has('password_warn')):
        $sisaHari = (int) Yii::$app->session->remove('password_warn');
        $tglKedaluwarsa = date('d-m-Y', strtotime('+' . max(1, $sisaHari) . ' days')); ?>
    <div id="warnPasswordModal" style="position:fixed; inset:0; background:rgba(0,0,0,.55); z-index:99999; display:flex; align-items:center; justify-content:center">
        <div style="background:#fff; border-radius:10px; width:430px; max-width:92vw; padding:22px 26px; box-shadow:0 10px 40px rgba(0,0,0,.35)">
            <h4 style="margin:0 0 10px">&#9888; Kata sandi Anda akan kedaluwarsa</h4>
            <p style="font-size:13.5px; margin:0 0 16px">Sisa <b><?= $sisaHari ?> hari</b> (sampai <?= $tglKedaluwarsa ?>). Segera ganti kata sandi Anda agar akses tidak terputus.</p>
            <div style="text-align:right">
                <a class="btn btn-primary" href="<?= Yii::$app->urlManager->createUrl('/site/ubah-password') ?>">Ganti Sekarang</a>
                <button type="button" class="btn btn-default" onclick="var w=document.getElementById('warnPasswordModal'); w.parentNode.removeChild(w);">Nanti</button>
            </div>
        </div>
    </div>
    <?php endif; ?><?php $this->endBody() ?>
</body>
</html>
<?php $this->endPage() ?>
