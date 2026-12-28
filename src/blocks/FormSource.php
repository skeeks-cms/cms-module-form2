<?php

namespace skeeks\modules\cms\form2\blocks;

use skeeks\modules\cms\form2\cmsWidgets\form2\FormWidget;
use skeeks\modules\cms\form2\models\Form2Form;
use skeeks\siteblocks\BlockError;
use skeeks\siteblocks\source\HtmlSourceInterface;
use skeeks\siteblocks\source\Param;
use skeeks\siteblocks\source\SourceContext;

/**
 * Форма в блоке сайта: <sx-block type="form" form="callback" button="Отправить">запасной текст</sx-block>.
 *
 * Класс загружает только пакет skeeks/cms-site-blocks (params['siteBlocks']['sources']), без него он никому не нужен. Своей отправки
 * и защиты здесь нет: форму выводит тот же FormWidget, что и окно заявки, меняется только вид (views/block.php).
 */
final class FormSource implements HtmlSourceInterface
{
    public function title(): string
    {
        return 'Форма заявки из «Конструктора форм»';
    }

    public function params(): array
    {
        return [
            'form' => Param::text('Код формы', 32)->required(),
            'button' => Param::text('Подпись кнопки; не указана — «Отправить»', 60),
        ];
    }

    public function html(array $params, SourceContext $context): string
    {
        $form = $this->find($params['form'], $context);
        $widget = new FormWidget(['form_code' => (string)$form->code, 'namespace' => 'FormWidget-block']);
        // После создания: настройки виджета, сохранённые в базе, блоку не указ.
        $widget->modelForm = $form;
        $widget->btnSubmit = $params['button'] ?? 'Submit';
        $widget->btnSubmitClass = 'btn btn-primary';

        // Вид, а не run(): тот кладёт готовый HTML в общий кеш и с выключенным кешированием, а сбой вида превращает в текст на странице.
        return $widget->beforeRun() ? (string)$widget->afterRun($widget->render('block', ['widget' => $widget])) : '';
    }

    public function check(array $params, SourceContext $context): array
    {
        $form = $this->find($params['form'], $context);

        return $form->is_add_legal_checkbox ? [] : [['form.consent', "У формы «{$form->code}» выключена галочка согласия на обработку персональных данных. Если форма спрашивает имя, телефон или почту, включите её в «Конструкторе форм»"]];
    }

    public function sample(): string
    {
        return '<form></form>';
    }

    /** Только коды и названия: кому уходят заявки, читателю шаблонов знать незачем. */
    public function offers(SourceContext $context): array
    {
        $rows = $this->query($context)->select(['code', 'name'])->andWhere(['!=', 'code', ''])->orderBy(['id' => SORT_ASC])->asArray()->all();

        return ['forms' => $rows, 'example' => '<sx-block type="form" form="'.($rows ? htmlspecialchars($rows[0]['code']) : 'КОД').'" button="Отправить">Позвоните нам, и мы ответим</sx-block>'];
    }

    private function query(SourceContext $context): \yii\db\ActiveQuery
    {
        return Form2Form::find()->andWhere([Form2Form::tableName().'.cms_site_id' => (int)$context->site->id]);
    }

    /** Форма открытого сайта; чужой будто нет. */
    private function find(string $code, SourceContext $context): Form2Form
    {
        $form = $this->query($context)->andWhere(['code' => $code])->one();
        if (!$form) {
            throw new BlockError('form.unknown', "Формы с кодом «{$code}» на этом сайте нет. Какие есть — cms_view_source_get с source=form");
        }
        if (!$form->getForm2FormProperties()->exists()) {
            throw new BlockError('form.empty', "У формы «{$form->code}» нет ни одного поля");
        }

        return $form;
    }
}
