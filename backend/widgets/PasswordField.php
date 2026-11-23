<?php

namespace backend\widgets;

use yii\base\Widget;
use yii\helpers\Html;
use yii\web\View;

/**
 * Widget kolom sandi standar (SPBE A.1/A.3) — tombol mata/reload/salin
 * NEMPEL di kanan input (satu baris, gaya input-group), meter kekuatan
 * otomatis, kolom konfirmasi opsional dengan mata+salin.
 *
 * FILE STANDAR — identik di 3 repo (sihijap / sijagung / spora);
 * sisnas memakai varian model-based dengan API sendiri.
 * API lama (name/confirmName/dll) dipertahankan agar pemakaian di view
 * lain tidak rusak. Perubahan wajib disalin ke semua repo.
 *
 * Logika JS: backend/web/js/password-field.js (auto-attach data-pw-action).
 * Gaya: backend/web/css/password-field.css.
 *
 * Pemakaian:
 *   PasswordField::widget(['name' => 'password', 'confirmName' => 'password_confirm'])
 */
class PasswordField extends Widget
{
    /** @var string nama input utama */
    public $name = 'password';
    /** @var array atribut HTML tambahan untuk input utama (id, placeholder, dll.) */
    public $options = [];
    public $value = '';
    public $label = 'Password';
    /** @var string|null nama input konfirmasi; null = tanpa konfirmasi */
    public $confirmName;
    /** @var array atribut HTML tambahan untuk input konfirmasi */
    public $confirmOptions = [];
    public $confirmValue = '';
    public $confirmLabel = 'Konfirmasi Password';
    public $minLength = 8;
    public $maxLength = 72;
    public $generateLength = 14;
    public $required = true;
    /** @var bool tampilkan tombol ↻ reload (generate sandi acak) */
    public $showGenerate = true;
    /** @var bool tampilkan tombol ⧉ salin */
    public $showCopy = true;
    /** @var bool tampilkan meter kekuatan sandi */
    public $meter = true;
    /** @var string|null id input lain yang ikut diisi saat ↻ (default: id konfirmasi) */
    public $syncId;
    /** @var string teks bantuan di bawah meter */
    public $hint;

    /** @var bool */
    private static $assetsRegistered = false;

    /** Ikon inline SVG standar (tidak tergantung FontAwesome versi app). */
    private static $svgPaths = [
        'eye' => '<path d="M1 12s4-7 11-7 11 7 11 7-4 7-11 7-11-7-11-7z"/><circle cx="12" cy="12" r="3"/>',
        'refresh' => '<polyline points="23 4 23 10 17 10"/><path d="M20.49 15a9 9 0 1 1-2.12-9.36L23 10"/>',
        'copy' => '<rect x="9" y="9" width="13" height="13" rx="2"/><path d="M5 15H4a2 2 0 0 1-2-2V4a2 2 0 0 1 2-2h9a2 2 0 0 1 2 2v1"/>',
    ];

    private static function svgIcon($key)
    {
        $inner = isset(self::$svgPaths[$key]) ? self::$svgPaths[$key] : '';
        return '<svg viewBox="0 0 24 24" width="16" height="16" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">' . $inner . '</svg>';
    }

    public function run()
    {
        if (!self::$assetsRegistered) {
            self::$assetsRegistered = true;
            $this->view->registerCssFile('@web/css/password-field.css?v=' . filemtime(\Yii::getAlias('@app/web/css/password-field.css')));
            $this->view->registerJsFile('@web/js/password-field.js?v=' . filemtime(\Yii::getAlias('@app/web/js/password-field.js')), ['position' => View::POS_END]);
        }

        $id = isset($this->options['id']) ? $this->options['id'] : $this->getId() . '-pw';
        $this->options['id'] = $id;

        $confirmId = null;
        if ($this->confirmName !== null) {
            $confirmId = isset($this->confirmOptions['id']) ? $this->confirmOptions['id'] : $id . '-confirm';
            $this->confirmOptions['id'] = $confirmId;
        }
        if ($this->syncId === null && $confirmId !== null) {
            $this->syncId = $confirmId;
        }

        $options = array_merge([
            'class' => 'form-control pw-field-input',
            'autocomplete' => 'new-password',
            'minlength' => (int) $this->minLength,
            'maxlength' => (int) $this->maxLength,
            'required' => (bool) $this->required,
        ], $this->options);
        Html::addCssClass($options, 'pw-field-input');
        if ($this->meter) {
            $options['data-pw-meter'] = '1';
        }
        if ($this->hint !== null) {
            $options['data-pw-hint'] = $this->hint;
        }

        $btn = function ($iconKey, $title, $inputId, $extra = []) {
            return Html::button(self::svgIcon($iconKey), array_merge([
                'type' => 'button',
                'class' => 'pwf-btn',
                'title' => $title,
                'aria-label' => $title,
                'tabindex' => '-1',
                'data-pw-input' => $inputId,
            ], $extra));
        };

        // Urutan standar: 👁 mata · ↻ reload · ⧉ salin (nempel di kanan input)
        $buttons = $btn('eye', 'Lihat sandi', $id, ['data-pw-action' => 'toggle']);
        if ($this->showGenerate) {
            $gen = ['data-pw-action' => 'generate'];
            if ($this->syncId !== null) {
                $gen['data-pw-sync'] = $this->syncId;
                $gen['title'] = 'Buat sandi acak (mengisi juga kolom konfirmasi)';
                $gen['aria-label'] = 'Buat sandi acak';
            }
            $buttons .= $btn('refresh', isset($gen['title']) ? $gen['title'] : 'Buat sandi acak', $id, $gen);
        }
        if ($this->showCopy) {
            $buttons .= $btn('copy', 'Salin sandi', $id, ['data-pw-action' => 'copy']);
        }

        $html = '<div class="form-group field-' . $id . '">';
        $html .= Html::label($this->label . ($this->required ? ' <span class="text-danger">*</span>' : ''), $id, ['class' => 'pwf-label control-label']);
        $html .= '<div class="pwf-group">' . Html::input('password', $this->name, $this->value, $options) . $buttons . '</div>';
        $html .= '</div>';

        if ($this->confirmName !== null) {
            $confirmOptions = array_merge([
                'class' => 'form-control pw-field-input',
                'autocomplete' => 'new-password',
                'minlength' => (int) $this->minLength,
                'maxlength' => (int) $this->maxLength,
                'required' => (bool) $this->required,
            ], $this->confirmOptions);
            Html::addCssClass($confirmOptions, 'pw-field-input');
            $cButtons = $btn('eye', 'Lihat sandi', $confirmId, ['data-pw-action' => 'toggle'])
                . $btn('copy', 'Salin sandi', $confirmId, ['data-pw-action' => 'copy']);
            $html .= '<div class="form-group field-' . $confirmId . '">';
            $html .= Html::label($this->confirmLabel . ($this->required ? ' <span class="text-danger">*</span>' : ''), $confirmId, ['class' => 'pwf-label control-label']);
            $html .= '<div class="pwf-group">' . Html::input('password', $this->confirmName, $this->confirmValue, $confirmOptions) . $cButtons . '</div>';
            $html .= '</div>';
        }

        return $html;
    }
}
