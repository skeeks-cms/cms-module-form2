<?php
/**
 * @author Semenov Alexander <semenov@skeeks.com>
 * @link http://skeeks.com/
 * @copyright 2010 SkeekS (СкикС)
 * @date 18.03.2015
 */

namespace skeeks\modules\cms\form2\widgets;

use skeeks\cms\modules\admin\traits\AdminActiveFormTrait;
use skeeks\cms\traits\ActiveFormAjaxSubmitTrait;
use skeeks\modules\cms\form2\assets\protection\Form2ProtectionAsset;
use skeeks\modules\cms\form2\models\Form2Form;
use skeeks\modules\cms\form2\Module;
use yii\helpers\Html;
use yii\helpers\Json;
use yii\helpers\Url;

/**
 * The public form of the form constructor: sends by ajax and carries the protection fields (the trap field and the
 * hidden field of the stamp, filled by form2-protection.js). Every template of a form gets them from here.
 */
class ActiveFormConstructForm extends \skeeks\cms\base\widgets\ActiveForm
{
    use AdminActiveFormTrait;
    use ActiveFormAjaxSubmitTrait;

    public $afterValidateCallback = "";

    public $validateOnChange = true;
    public $validateOnBlur = true;

    /**
     * @var Form2Form
     */
    public $modelForm;

    public function __construct($config = [])
    {
        //$this->validationUrl = \skeeks\cms\helpers\UrlHelper::construct('form2/backend/validate')->toString();
        $this->action = \skeeks\cms\helpers\UrlHelper::construct('/form2/backend/submit')->toString();

        /*$this->enableAjaxValidation = true;
        $this->validateOnChange = false;
        $this->validateOnBlur = false;*/

        parent::__construct($config);
    }

    public function init()
    {
        parent::init();

        echo \yii\helpers\Html::hiddenInput("sx-model-value", $this->modelForm->id);
        echo \yii\helpers\Html::hiddenInput("sx-model", $this->modelForm->className());

        $protection = Module::protection();
        // The trap: invisible and unreachable for people, autofill and screen readers.
        echo Html::tag('div',
            Html::textInput($protection->honeypotField, '', [
                'tabindex' => '-1',
                'autocomplete' => 'off',
                'aria-hidden' => 'true',
                'data-form2-trap' => '1',
            ]),
            [
                'aria-hidden' => 'true',
                'style' => 'position:absolute;left:-10000px;top:auto;width:1px;height:1px;overflow:hidden;',
            ]
        );
        echo Html::hiddenInput($protection->tokenField, '', ['data-form2-token' => '1']);
    }

    /**
     * Why nothing may be sent from this page: skeeks/cms-site-blocks shows a page with drafts and puts the reason into
     * params['siteBlocks']['preview']. Empty on every ordinary page.
     */
    public static function offReason(): string
    {
        return (string)(\Yii::$app->params['siteBlocks']['preview'] ?? '');
    }

    /**
     * The form of a preview: every submit button is off with the reason next to it, the address of the submission is
     * not in the page, neither the ajax submit nor the protection is attached. The same for any template of a form.
     */
    protected function turnOff(string $reason): void
    {
        $content = ob_get_clean();
        ob_start();
        ob_implicit_flush(false);

        $noteId = $this->id.'-off';
        $content = preg_replace('~<button(?=[\s>])(?![^>]*\stype\s*=\s*["\']?(?:button|reset)\b)|<input(?=\s[^>]*\btype\s*=\s*["\']?(?:submit|image)\b)~i',
            '$0 disabled aria-describedby="'.$noteId.'"', $content);
        $note = Html::tag('p', Html::encode($reason), ['id' => $noteId, 'class' => 'sx-form2-off']);
        // Right after the last of these buttons; a template without them gets the reason at the end of the form.
        $at = strrpos($content, ' disabled aria-describedby="'.$noteId.'"');
        $tag = $at === false ? '' : strtolower(substr($content, strrpos(substr($content, 0, $at), '<'), 7));
        $end = $at === false ? false : ($tag === '<button' ? stripos($content, '</button>', $at) : strpos($content, '>', $at));
        $end = $end === false ? strlen($content) : $end + ($tag === '<button' ? 9 : 1);
        echo substr($content, 0, $end).$note.substr($content, $end);

        $this->action = '';
        $this->options['onsubmit'] = 'return false';
        $this->enableClientScript = false;
    }

    public function run()
    {
        if ($reason = self::offReason()) {
            $this->turnOff($reason);

            return parent::run();
        }
        $this->registerJs();

        // The protection belongs to this instance: its DOM id makes the registration unique, so two instances of one
        // form on a page (a block and a popup) each get their own stamp, waiting and reset.
        Form2ProtectionAsset::register($this->view);
        $protection = Module::protection();
        $options = Json::htmlEncode([
            'url' => Url::to(['/form2/backend/challenge']),
            'formDomId' => (string)$this->id,
            'formId' => (int)$this->modelForm->id,
            'model' => get_class($this->modelForm),
            'field' => $protection->tokenField,
            'trapField' => $protection->honeypotField,
        ]);
        $this->view->registerJs("sx.Form2Protection.attach(sx.ActiveForm, {$options});");

        return parent::run();
    }
}
