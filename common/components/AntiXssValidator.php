<?php

namespace common\components;

use backend\helpers\XssSanitizer;
use yii\validators\Validator;

/**
 * Validator Yii2 sisi server untuk menolak masukan teks polos yang mengandung
 * tag HTML, event handler, atau protokol skrip XSS (SPBE D.5 & D.6).
 */
class AntiXssValidator extends Validator
{
    public $message = '{attribute} tidak boleh mengandung tag HTML atau kode skrip.';

    public function validateAttribute($model, $attribute)
    {
        $value = $model->$attribute;
        if (XssSanitizer::mengandungSkrip($value)) {
            $this->addError($model, $attribute, $this->message);
            // SPBE F.4 — audit: payload XSS ditolak validator (nama model & field saja)
            \Yii::warning('SPBE-SEC: payload XSS ditolak validator (' . get_class($model) . '::' . $attribute . ')', __METHOD__);
        }
    }
}
