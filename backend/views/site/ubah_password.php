<?php

use yii\helpers\Html;
use yii\widgets\ActiveForm;

/* @var $this yii\web\View */
/* @var $model backend\models\User */

$this->title = 'Ubah Password';
$this->params['breadcrumbs'][] = $this->title;
?>
<?php $form = ActiveForm::begin(); ?>

<div class="card">
    <div class="card-header with-border">
        <h3 class="card-title">Ubah <strong>Password</strong></h3>
        <div class="card-tools pull-right"></div>
    </div>

    <div class="card-body">
        <div class="alert alert-info" style="border-radius:10px; margin:0 0 14px;">
            <h5 style="margin:0 0 8px; font-weight:600;"><i class="fa fa-info-circle"></i> Petunjuk</h5>
            <ul style="margin:0; padding-left:18px;">
                <li>Password Lama harus sesuai dengan password yang Anda gunakan saat ini.</li>
                <li>Password Baru minimal <strong>8 karakter</strong> dengan kombinasi huruf kecil, huruf kapital, angka, dan simbol.</li>
                <li>Pastikan Password Baru dan Konfirmasi Password Baru sama.</li>
                <li>Setelah password diubah, Anda harus login ulang dengan password baru.</li>
            </ul>
        </div>

        <div class="row">
            <div class="col-md-6">
                <?= \backend\widgets\PasswordField::widget([
                    'name' => 'User[old_password]',
                    'label' => 'Password Lama',
                    'showGenerate' => false,
                    'showCopy' => false,
                    'meter' => false,
                    'options' => ['id' => 'user-old_password', 'required' => true, 'placeholder' => 'Masukkan password lama', 'autocomplete' => 'current-password'],
                ]) ?>

                <?= \backend\widgets\PasswordField::widget([
                    'name' => 'User[new_password]',
                    'label' => 'Password Baru',
                    'syncId' => 'user-repeat_password',
                    'hint' => 'Minimal 8 karakter dengan huruf kecil, huruf kapital, angka, dan simbol.',
                    'options' => ['id' => 'user-new_password', 'required' => true, 'placeholder' => 'Minimal 8 karakter'],
                ]) ?>

                <?= \backend\widgets\PasswordField::widget([
                    'name' => 'User[repeat_password]',
                    'label' => 'Konfirmasi Password Baru',
                    'showGenerate' => false,
                    'meter' => false,
                    'options' => ['id' => 'user-repeat_password', 'required' => true, 'placeholder' => 'Ulangi password baru'],
                ]) ?>
            </div>
        </div>
    </div>

    <div class="card-footer pwf-footer">
        <?= Html::a('<svg viewBox="0 0 24 24" width="14" height="14" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" style="vertical-align:-2px"><line x1="19" y1="12" x2="5" y2="12"/><polyline points="12 19 5 12 12 5"/></svg> Kembali', ['index'], ['class' => 'pwf-btn-action']) ?>
        <?= Html::submitButton('<svg viewBox="0 0 24 24" width="14" height="14" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" style="vertical-align:-2px"><path d="M21 2l-2 2m-7.61 7.61a5.5 5.5 0 1 1-7.778 7.778 5.5 5.5 0 0 1 7.777-7.777zm0 0L15.5 7.5m0 0l3 3L22 7l-3-3m-3.5 3.5L19 4"/></svg> Ubah Password', ['class' => 'pwf-btn-action pwf-primary']) ?>
    </div>
</div>

<?php ActiveForm::end(); ?>

<script>
document.addEventListener('DOMContentLoaded', function() {
    var newPassword = document.getElementById('user-new_password');
    var confirmPassword = document.getElementById('user-repeat_password');

    function validatePassword() {
        if (newPassword.value !== confirmPassword.value) {
            confirmPassword.setCustomValidity('Password baru dan konfirmasi password tidak sama');
        } else {
            confirmPassword.setCustomValidity('');
        }
    }

    if (newPassword && confirmPassword) {
        newPassword.addEventListener('input', validatePassword);
        confirmPassword.addEventListener('input', validatePassword);
    }
});
</script>
