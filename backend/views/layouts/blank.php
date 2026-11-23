<?php
use yii\helpers\Html;

/* Layout kosong — halaman mandiri (lupa/reset kata sandi, SPBE A.5). */
$this->registerCss("body { margin: 0; font-family: 'Segoe UI', Arial, Helvetica, sans-serif; }");
$this->beginPage();
?><!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= Html::encode($this->title) ?></title>
    <?php $this->head() ?>
</head>
<body>
    <?= $content ?>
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
