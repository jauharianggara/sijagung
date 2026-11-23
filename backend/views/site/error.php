<?php

/* @var $this yii\web\View */
/* @var $name string */
/* @var $message string */
/* @var $exception Exception */

use yii\helpers\Html;
use yii\web\HttpException;

$this->title = $name;

$statusCode = $exception instanceof HttpException ? $exception->statusCode : 500;
?>
<div class="site-error">

    <?php if ($statusCode === 403): ?>
        <h1><?= Html::encode($name) ?></h1>

        <div class="alert alert-danger">
            Anda tidak memiliki izin untuk mengakses halaman ini.
        </div>

        <p>
            <?= Html::a('Kembali ke Dashboard', ['/site/index'], ['class' => 'btn btn-primary']) ?>
        </p>
    <?php else: ?>
        <h1><?= Html::encode($this->title) ?></h1>

        <div class="alert alert-danger">
            <?= nl2br(Html::encode($message)) ?>
        </div>

        <p>
            The above error occurred while the Web server was processing your request.
        </p>
        <p>
            Please contact us if you think this is a server error. Thank you.
        </p>
    <?php endif; ?>

</div>
