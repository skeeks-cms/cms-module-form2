<?php

namespace skeeks\modules\cms\form2\assets\block;

use skeeks\modules\cms\form2\assets\protection\Form2ProtectionAsset;
use yii\web\AssetBundle;

/** Вид формы в блоке сайта: сообщения внутри формы и очистка после отправки. */
class FormBlockAsset extends AssetBundle
{
    public $sourcePath = '@skeeks/modules/cms/form2/assets/block';

    public $js = [
        'form-block.js',
    ];

    public $css = [
        'form-block.css',
    ];

    public $publishOptions = [
        'only' => ['*.js', '*.css'],
    ];

    public $depends = [
        Form2ProtectionAsset::class,
    ];
}
