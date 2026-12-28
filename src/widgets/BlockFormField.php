<?php

namespace skeeks\modules\cms\form2\widgets;

use yii\helpers\Html;
use yii\widgets\ActiveField;

/**
 * Поле формы со своим id. Обычно id считается от имени модели, а она у всех форм конструктора одна: на странице с двумя формами подпись
 * поля вела бы в чужую. Имя поля остаётся прежним, поэтому отправка и проверка те же.
 */
class BlockFormField extends ActiveField
{
    public function init()
    {
        parent::init();
        $this->inputOptions['id'] = $this->ownId();
    }

    private function ownId(): string
    {
        return $this->form->id.'-'.preg_replace('~[^\w-]~u', '-', Html::getAttributeName($this->attribute));
    }

    public function checkbox($options = [], $enclosedByLabel = true)
    {
        return parent::checkbox($options + ['id' => $this->ownId()], $enclosedByLabel);
    }

    public function radio($options = [], $enclosedByLabel = true)
    {
        return parent::radio($options + ['id' => $this->ownId()], $enclosedByLabel);
    }

    public function checkboxList($items, $options = [])
    {
        return parent::checkboxList($items, $options + ['id' => $this->ownId()]);
    }

    public function radioList($items, $options = [])
    {
        return parent::radioList($items, $options + ['id' => $this->ownId()]);
    }

    /** Сервер называет поле в ответе прежним id: по нему сообщение об ошибке находит своё место. */
    protected function getClientOptions()
    {
        $options = parent::getClientOptions();

        return $options ? ['id' => Html::getInputId($this->model, $this->attribute)] + $options : $options;
    }
}
