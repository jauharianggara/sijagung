<?php

use yii\helpers\Html;
use hscstudio\mimin\components\Mimin;
use yii\helpers\Url;
use backend\components\GridView;

/* @var $this yii\web\View */
/* @var $dataProvider yii\data\ActiveDataProvider */
/* @var $rolesByUser array */
/* @var $q string */
/* @var $status string */
/* @var $role string */
$this->title = 'Manajemen User';
$this->params['breadcrumbs'][] = $this->title;
?>
<div class="user-manajemen-index">

<div class="row">
    <div class="col-12">
        <div class="card">
            <div class="card-header">
                <?php
                    if (Mimin::checkRoute('user-manajemen/entry')) {
                        echo Html::a(
                            '<i class=\'fa fa-plus\'></i> Tambah User',
                            ['entry'],
                            ['class' => 'btn waves-effect waves-light btn-primary']
                        ) . ' ';
                    }
                ?>
            </div><!-- card-header -->
            <div class="card-body">
                <?php if (Yii::$app->session->hasFlash('success')): ?>
                    <div class="alert alert-success"><?= Html::encode(Yii::$app->session->getFlash('success')) ?></div>
                <?php endif; ?>
                <?php /* Search + filter — paritas spora2026 user-manajemen */ ?>
                <form class="form-inline mb-3" method="get">
                    <div class="form-group mx-sm-2">
                        <input type="text" class="form-control" name="q" placeholder="Cari username / nama / email" value="<?= Html::encode($q) ?>">
                    </div>
                    <div class="form-group mx-sm-2">
                        <select class="form-control" name="status">
                            <option value="">Semua Status</option>
                            <option value="<?= backend\models\User::STATUS_ACTIVE ?>" <?= $status !== '' && (int) $status === backend\models\User::STATUS_ACTIVE ? 'selected' : '' ?>>Aktif</option>
                            <option value="<?= backend\models\User::STATUS_DELETED ?>" <?= $status !== '' && (int) $status === backend\models\User::STATUS_DELETED ? 'selected' : '' ?>>Nonaktif</option>
                        </select>
                    </div>
                    <div class="form-group mx-sm-2">
                        <select class="form-control" name="role">
                            <option value="">Semua Role</option>
                            <?php $daftarRole = Yii::$app->authManager->getRoles(); ksort($daftarRole); ?>
                            <?php foreach ($daftarRole as $nama => $item): ?>
                                <option value="<?= Html::encode($nama) ?>" <?= $role === $nama ? 'selected' : '' ?>><?= Html::encode($nama) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <button type="submit" class="btn btn-primary"><span class="fa fa-search"></span> Cari</button>
                    <?php if ($q !== '' || $status !== '' || $role !== ''): ?>
                        <a class="btn btn-outline-secondary ml-1" href="<?= Url::to(['index']) ?>">Reset</a>
                    <?php endif; ?>
                </form>
                <div class="table-responsive">
                    <?= GridView::widget([
                        'dataProvider' => $dataProvider,
                        'columns' => [
                            [
                                'class' => 'yii\grid\SerialColumn',
                                'header' => 'No.',
                            ],
                            'username',
                            'email:email',
                            'nama',
                            [
                                'header' => 'Status',
                                'value' => function ($model) {
                                    return (int) $model->status === backend\models\User::STATUS_ACTIVE
                                        ? '<span class="badge badge-success">Aktif</span>'
                                        : '<span class="badge badge-danger">Nonaktif</span>';
                                },
                                'format' => 'raw',
                            ],
                            [
                                'header' => 'Role',
                                'value' => function ($model, $key) use ($rolesByUser) {
                                    $roles = isset($rolesByUser[$key]) ? $rolesByUser[$key] : [];
                                    return $roles !== [] ? Html::encode(implode(', ', $roles)) : '<span class="text-muted">-</span>';
                                },
                                'format' => 'raw',
                            ],
                            [
                                'options' => ['width' => '200px'],
                                'contentOptions' => ['style' => 'white-space: nowrap;'],
                                'header' => 'Action',
                                'class' => 'yii\grid\ActionColumn',
                                'template' => '{ubah} {reset-password}',
                                'buttons' => [
                                    'ubah' => function ($url, $model) {
                                        return Html::a(
                                            '<span class="fa fa-edit"></span> Ubah',
                                            ['ubah', 'id' => $model->id],
                                            [
                                                'title' => 'Ubah data user',
                                                'class' => 'btn btn-sm btn-outline-primary',
                                            ]
                                        );
                                    },
                                    'reset-password' => function ($url, $model) {
                                        return Html::a(
                                            '<span class="fa fa-key"></span> Reset Sandi',
                                            ['reset-password', 'id' => $model->id],
                                            [
                                                'title' => 'Reset kata sandi',
                                                'class' => 'btn btn-sm btn-outline-warning',
                                            ]
                                        );
                                    },
                                ],
                            ],
                        ],
                    ]); ?>
                </div><!-- table-responsive -->
            </div><!-- card-body -->
            <div class="card-footer">

            </div><!-- card-footer -->
        </div><!-- card -->
    </div><!-- col -->
</div><!-- row -->

</div>
