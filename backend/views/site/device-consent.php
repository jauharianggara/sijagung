<?php

use yii\helpers\Html;

/* @var $this yii\web\View */
/* @var $devices array */
/* @var $error string|null */

$this->title = 'Batas Perangkat Tercapai';

$this->registerCss("
    html, body { margin: 0 !important; padding: 0 !important; height: 100%; background: #274e13; }
    body { background: url('../images/background/login-register.jpg') center/cover no-repeat fixed; font-family: 'Segoe UI', Arial, Helvetica, sans-serif; }
    .sjg-wrap { position: fixed; inset: 0; display: flex; align-items: center; justify-content: center; overflow: auto; padding: 24px; }
    .sjg-card,
    .sjg-card * { box-sizing: border-box; }
    .sjg-card { width: 440px; background: #fff; border-radius: 12px; box-shadow: 0 10px 40px rgba(0,0,0,.32); padding: 34px 42px 26px; text-align: center; }
    .sjg-logo { display: inline-block; text-decoration: none; color: #2f7fd1; font-size: 13px; letter-spacing: 1px; font-weight: 600; }
    .sjg-logo img { width: 88px; margin-bottom: 4px; }
    .sjg-title { margin: 14px 0 10px; font-size: 17px; font-weight: 700; color: #333; }
    .sjg-title svg { color: #f39c12; margin-right: 6px; vertical-align: -3px; }
    .sjg-desc { font-size: 13.5px; color: #6b747c; text-align: left; margin: 0 0 16px; }
    .sjg-device { text-align: left; border: 1px solid #e3e7ea; border-radius: 8px; background: #fafbfc; padding: 10px 12px; margin-bottom: 10px; }
    .sjg-device label { display: block; margin: 0; cursor: pointer; }
    .sjg-device input[type=radio] { accent-color: #2f7fd1; width: 16px; height: 16px; margin: 0 8px 0 0; vertical-align: -3px; }
    .sjg-device strong { font-size: 13.5px; color: #333; }
    .sjg-device .meta { display: block; margin-left: 24px; font-size: 12px; color: #78909c; margin-top: 2px; }
    .sjg-err { background: #fff6f6; border: 1px solid #f3c1c1; color: #a94442; border-radius: 8px; padding: 10px 12px; font-size: 13px; text-align: left; margin: 0 0 12px; }
    .sjg-btn { width: 100%; border: 0; border-radius: 8px; padding: 12px; font-size: 14px; font-weight: 700; letter-spacing: .5px; text-transform: uppercase; color: #fff; background: #2f7fd1; cursor: pointer; margin-top: 14px; }
    .sjg-btn:hover { background: #2669ad; }
    .sjg-forgot { margin-top: 14px; }
    .sjg-forgot a { font-size: 13.5px; color: #2f7fd1; text-decoration: none; }
");
?>
<div class="sjg-wrap">
    <div class="sjg-card">
        <a href="javascript:void(0)" class="sjg-logo"><?= Html::img('@web/logo/logo.png', ['alt' => 'SIJAGUNG 2.0']) ?><br />SIJAGUNG 2.0</a>

        <div class="sjg-title"><svg width="16" height="16" viewBox="0 0 24 24" fill="#f39c12"><path d="M12 2L1 21h22L12 2zm1 14h-2v2h2v-2zm0-6h-2v4h2v-4z"/></svg> Batas Perangkat Tercapai</div>
        <p class="sjg-desc">Akun ini sedang aktif di <?= count($devices) ?> perangkat. Pilih perangkat yang akan dikeluarkan untuk melanjutkan masuk:</p>

        <?php if (!empty($error)): ?>
            <div class="sjg-err"><?= Html::encode($error) ?></div>
        <?php endif; ?>

        <?= Html::beginForm(['site/device-consent'], 'post') ?>
            <?php foreach ($devices as $i => $device): ?>
                <div class="sjg-device">
                    <label for="end-session-<?= (int) $device['id'] ?>">
                        <?= Html::radio('end_session', $i === 0, ['id' => 'end-session-' . (int) $device['id'], 'value' => $device['id']]) ?>
                        <strong><?= Html::encode($device['device_info'] ?: 'Perangkat tidak diketahui') ?></strong>
                        <span class="meta">
                            IP: <?= Html::encode($device['ip_address'] ?: '-') ?> &middot; masuk: <?= Html::encode($device['created_at']) ?>
                        </span>
                    </label>
                </div>
            <?php endforeach; ?>

            <?= Html::submitButton('Keluarkan &amp; Lanjutkan', [
                'class' => 'sjg-btn',
                'name' => 'consent-button',
                'encode' => false,
            ]) ?>
        <?= Html::endForm() ?>

        <div class="sjg-forgot">
            <?= Html::a('Batalkan', ['site/consent-cancel']) ?>
        </div>
    </div>
</div>
