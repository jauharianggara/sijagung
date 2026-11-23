<?php

use yii\helpers\Html;
use hscstudio\mimin\components\Mimin;
use backend\components\GridView;

/* @var $this yii\web\View */
/* @var $dataProvider yii\data\ActiveDataProvider */
/* @var $rolesByUser array */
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
                                'options' => ['width' => '260px'],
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
                                                'class' => 'btn btn-outline-primary',
                                            ]
                                        );
                                    },
                                    'reset-password' => function ($url, $model) {
                                        return Html::a(
                                            '<span class="fa fa-key"></span> Reset Sandi',
                                            ['reset-password', 'id' => $model->id],
                                            [
                                                'title' => 'Reset kata sandi',
                                                'class' => 'btn btn-outline-warning',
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
