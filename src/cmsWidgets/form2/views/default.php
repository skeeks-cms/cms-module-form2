<?php
/**
 * @author Semenov Alexander <semenov@skeeks.com>
 * @link http://skeeks.com/
 * @copyright 2010 SkeekS (СкикС)
 * @date 17.03.2015
 *
 * @var $widget \skeeks\modules\cms\form2\cmsWidgets\form2\FormWidget
 */
use skeeks\modules\cms\form2\widgets\ActiveFormConstructForm as ActiveForm;

$modelHasRelatedProperties = $widget->modelForm->createModelFormSend();

?>
    <?php $form = ActiveForm::begin([
        'id'                                        => $widget->id . "-active-form",
        'modelForm'                                 => $widget->modelForm,
        'options'                                 => [
            'data' => [
                'form_code' => $widget->form_code,
                'form_namespace' => $widget->namespace,
            ]
        ],
        'clientCallback'                     => new \yii\web\JsExpression(<<<JS
            function(ActiveFormAjaxSubmit)
            {
                ActiveFormAjaxSubmit.on('success', function(e, response)
                {
                    $('input, textarea', ActiveFormAjaxSubmit.jForm).each(function(value, key)
                    {
                        var name = $(this).attr('name');
                        var boxes = name ? $(this.form.elements[name]).filter('[type=checkbox], [type=radio]') : $();
                        if (boxes.length || this.type == 'checkbox' || this.type == 'radio')
                        {
                            // У них value — сам ответ, а не то, что ввёл посетитель: стереть его нельзя, снимается только отметка.
                            if (name && this.type != 'hidden')
                            {
                                this.checked = this.defaultChecked;
                            }
                            return;
                        }
                        if (name != '_csrf' && name != 'sx-model-value' && name != 'sx-model')
                        {
                            $(this).val('');
                        }
                    });
                });
            }

JS
),
    ]);
?>

<? if ($properties = $modelHasRelatedProperties->relatedProperties) : ?>
    <? foreach ($properties as $property) : ?>
        <?= $property->renderActiveForm($form, $modelHasRelatedProperties); ?>
    <? endforeach; ?>
<? endif; ?>
<?php if ($widget->modelForm->is_add_legal_checkbox) : ?>
<div class="form-group field-rules required has-error">
    <?php $rulesId = $widget->id . "-rules"; /* у каждой формы свой id: на странице может быть несколько форм и корзина */ ?>
    <input type="checkbox" required id="<?php echo $rulesId; ?>" class="sx-rules">
    <label for="<?php echo $rulesId; ?>"><?php echo $widget->modelForm->legalCheckboxText; ?></label>
</div>
<? endif; ?>

<?= \yii\helpers\Html::submitButton("" . \Yii::t('skeeks/form2/app', $widget->btnSubmit), [
    'class' => $widget->btnSubmitClass,
]); ?>

<?php ActiveForm::end(); ?>