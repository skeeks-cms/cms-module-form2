<?php
/**
 * Вид формы для блока сайта <sx-block type="form">: без Bootstrap Alert, сообщения внутри формы, у каждой формы свои id.
 *
 * @var $this yii\web\View
 * @var $widget \skeeks\modules\cms\form2\cmsWidgets\form2\FormWidget
 */
use skeeks\modules\cms\form2\assets\block\FormBlockAsset;
use skeeks\modules\cms\form2\widgets\ActiveFormConstructForm;
use skeeks\modules\cms\form2\widgets\BlockFormField;
use yii\helpers\Html;
use yii\web\JsExpression;

FormBlockAsset::register($this);
$send = $widget->modelForm->createModelFormSend();

$form = ActiveFormConstructForm::begin([
    'id' => $widget->id.'-active-form',
    'modelForm' => $widget->modelForm,
    'fieldConfig' => ['class' => BlockFormField::class],
    'options' => [
        'class' => 'sx-form2-block',
        'data' => [
            'form_code' => $widget->form_code,
            'form_namespace' => $widget->namespace,
        ],
    ],
    'clientCallback' => new JsExpression('sx.Form2Block.attach'),
]);
foreach ($send->relatedProperties as $property) {
    echo $property->renderActiveForm($form, $send);
}
?>
<?php if ($widget->modelForm->is_add_legal_checkbox) : ?>
<div class="form-group field-rules required">
    <input type="checkbox" required id="<?= $widget->id; ?>-rules" class="sx-rules">
    <label for="<?= $widget->id; ?>-rules"><?= $widget->modelForm->legalCheckboxText; ?></label>
</div>
<?php endif; ?>
<?php // «[» — чтобы подпись не стала прежней вставкой [sx]…[/sx]: ядро ищет её в готовом HTML. ?>
<?= Html::submitButton(str_replace('[', '&#91;', Html::encode(\Yii::t('skeeks/form2/app', $widget->btnSubmit))), ['class' => $widget->btnSubmitClass, 'disabled' => !ActiveFormConstructForm::offReason(), 'data-form2-wait' => '']); ?>

<noscript><p><?= \Yii::t('skeeks/form2/app', 'The form is sent only with JavaScript enabled.'); ?></p></noscript>
<div class="sx-form2-sent" role="status"></div>
<div class="sx-form2-error" role="alert" data-offline="<?= Html::encode(\Yii::t('skeeks/form2/app', 'The form was not sent. Check the connection and try again.')); ?>"></div>
<?php ActiveFormConstructForm::end(); ?>
