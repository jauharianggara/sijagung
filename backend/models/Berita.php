<?php

namespace backend\models;

use yii\behaviors\BlameableBehavior;
use yii\behaviors\TimestampBehavior;
use yii\db\Expression;
use Yii;

/**
 * This is the model class for table "berita".
 *
 * @property int $id
 * @property string $judul
 * @property string $isi
 * @property string $fileUpload
 * @property string $dateAdd
 * @property int $userAdd
 * @property string $dateEdit
 * @property int $userEdit
 */
class Berita extends \yii\db\ActiveRecord
{
    public $file_upload;
    public $image_upload;
    /**
     * @inheritdoc
     */
    public static function tableName()
    {
        return 'berita';
    }

    public function behaviors()
    {
        return [
            [
                'class' => BlameableBehavior::className(),
                'createdByAttribute' => 'userAdd',
                'updatedByAttribute' => 'userEdit',
            ],
            [
                'class' => TimestampBehavior::className(),
                'createdAtAttribute' => 'dateAdd',
                'updatedAtAttribute' => 'dateEdit',
                'value' => new Expression('NOW()'),
            ],
        ];
    }


    /**
     * @inheritdoc
     */
    public function rules()
    {
        return [
            [['judul', 'isi', 'url_download'], 'required'],
            [['dateAdd', 'dateEdit', 'isi'], 'safe'],
            [['userAdd', 'userEdit'], 'integer'],
            [['judul', 'fileUpload','url_download'], 'string', 'max' => 255],
            // SPBE D.5/D.6 — tolak tag HTML / skrip pada judul; url_download hanya http(s)
            [['judul'], \common\components\AntiXssValidator::class],
            ['url_download', 'url', 'validSchemes' => ['http', 'https'], 'defaultScheme' => null, 'message' => 'Tautan unduhan harus diawali http:// atau https://.'],
            // SPBE D.1/D.5 — whitelist unggahan (commit spora 6b506d4): hanya gambar + pdf, maks 2 MB
            [['file_upload'], 'file', 'extensions' => 'jpg, jpeg, png, webp, pdf', 'checkExtensionByMimeType' => true,
                'mimeTypes' => 'image/jpeg, image/png, image/webp, application/pdf', 'maxSize' => 2097152,
                'wrongExtension' => 'Jenis berkas tidak diizinkan. Hanya jpg, jpeg, png, webp, dan pdf.',
                'wrongMimeType' => 'Tipe berkas tidak diizinkan.', 'tooBig' => 'Ukuran berkas maksimal 2 MB.'],
            [['image_upload'], 'file', 'extensions' => 'jpg, jpeg, png, webp', 'checkExtensionByMimeType' => true,
                'mimeTypes' => 'image/jpeg, image/png, image/webp', 'maxSize' => 2097152,
                'wrongExtension' => 'Jenis gambar tidak diizinkan. Hanya jpg, jpeg, png, dan webp.',
                'wrongMimeType' => 'Tipe gambar tidak diizinkan.', 'tooBig' => 'Ukuran gambar maksimal 2 MB.'],
        ];
    }

    /**
     * @inheritdoc
     */
    public function attributeLabels()
    {
        return [
            'id' => 'ID',
            'judul' => 'Judul',
            'isi' => 'Isi',
            'fileUpload' => 'File Upload',
            'dateAdd' => 'Date Add',
            'userAdd' => 'User Add',
            'dateEdit' => 'Date Edit',
            'userEdit' => 'User Edit',
        ];
    }
}
