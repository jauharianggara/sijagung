<?php

/* @var $this yii\web\View */
/* @var $alerts array */

use yii\helpers\Html;

$this->title = 'Aktivitas Mencurigakan';
$this->params['breadcrumbs'][] = $this->title;
?>
<div class="site-security-alerts">
    <h1><?= Html::encode($this->title) ?></h1>
    <p class="text-muted">100 aktivitas keamanan terakhir yang tercatat sistem (SPBE C.2).</p>

    <?php if (empty($alerts)): ?>
        <div class="alert alert-info">Belum ada aktivitas mencurigakan yang tercatat.</div>
    <?php else: ?>
        <div class="table-responsive">
            <table class="table table-striped table-bordered">
                <thead>
                    <tr>
                        <th>Waktu</th>
                        <th>Jenis</th>
                        <th>Username</th>
                        <th>IP</th>
                        <th>Detail</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($alerts as $alert): ?>
                        <tr>
                            <td><?= Html::encode(Yii::$app->formatter->asDatetime($alert['created_at'])) ?></td>
                            <td><?= Html::encode($alert['jenis']) ?></td>
                            <td><?= Html::encode($alert['username']) ?></td>
                            <td><?= Html::encode($alert['ip_address']) ?></td>
                            <td><?= Html::encode($alert['detail']) ?></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</div>
