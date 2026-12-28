<?php
/**
 * Виды формы: отметки после отправки снимаются, а значения флажков и переключателей целы; вид блока сайта — без Bootstrap Alert, с сообщениями
 * внутри формы. База не нужна. Показ, отправка и поломки — в tests/stand пакета skeeks/cms-site-blocks: form.php, forms.php, browser-form.py.
 *   php tests/form-block-contract.php
 */
$root = dirname(__DIR__).'/src';
$check = static function (bool $ok, string $what): void {
    if (!$ok) {
        throw new RuntimeException('Form block: '.$what);
    }
};
foreach (['default', 'with-messages', 'fancybox'] as $view) {
    $text = file_get_contents("$root/cmsWidgets/form2/views/$view.php");
    $guard = strpos($text, "if (boxes.length || this.type == 'checkbox' || this.type == 'radio')");
    $check($guard !== false && $guard < strpos($text, "\$(this).val('')"), "$view: val('') стирает значение флажка");
    $check(strpos($text, 'this.checked = this.defaultChecked;') !== false, "$view: отметка не снимается");
}
$block = file_get_contents("$root/cmsWidgets/form2/views/block.php");
$check(strpos($block, 'Alert') === strpos($block, 'Alert,') && strpos($block, 'role="status"') && strpos($block, 'role="alert"'), 'сообщения вида block');
$check(strpos($block, 'Html::encode(\Yii::t(') !== false && strpos($block, 'BlockFormField::class') !== false, 'подпись и id вида block');
$check(strpos(file_get_contents("$root/assets/block/form-block.js"), "val('')") === false && strpos(file_get_contents("$root/assets/block/form-block.js"), 'form.reset()') !== false, 'очистка вида block');
$composer = json_decode(file_get_contents(dirname(__DIR__).'/composer.json'), true);
$check(!isset($composer['require']['skeeks/cms-site-blocks']), 'модуль форм от блоков не зависит');
echo "Form block: OK\n";
