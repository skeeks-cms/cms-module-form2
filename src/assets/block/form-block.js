/**
 * Форма в блоке сайта (views/block.php). Отправка и защита — те же, что у всех форм конструктора; здесь только сообщения внутри формы
 * и возврат полей к исходному виду.
 */
(function (sx, $) {
    'use strict';

    var Block = sx.Form2Block = sx.Form2Block || {};

    /** Поля, значение которых form.reset() не возвращает: для браузера у скрытого поля исходное значение — то, что в нём сейчас. */
    function hiddenFields(form) {
        return Array.prototype.filter.call(form.elements, function (input) {
            return input.type === 'hidden' && input.name && input.name !== '_csrf' && !input.hasAttribute('data-form2-token');
        });
    }

    /** @param submit sx.classes.activeForm.AjaxSubmit этой формы */
    Block.attach = function (submit) {
        var form = document.getElementById(submit.id);
        if (!form) {
            return;
        }
        var sent = form.querySelector('.sx-form2-sent'),
            failed = form.querySelector('.sx-form2-error'),
            initial = hiddenFields(form).map(function (input) {
                return [input, input.value];
            });

        function say(good, bad) {
            sent.textContent = good;
            failed.textContent = bad;
        }

        /** Ошибки полей, у которых нет своей проверки в браузере (файл): рядом с полем их никто не покажет. Путь к файлу на сервере посетителю не нужен. */
        function unplaced(data) {
            var known = ($(form).data('yiiActiveForm') || {}).attributes || [], errors = data && data.validation || {};
            return Object.keys(errors).filter(function (id) {
                return !known.some(function (attribute) {
                    return attribute.id === id;
                });
            }).map(function (id) {
                return String(errors[id][0]).replace(/«[^»]*[\\/]/g, '«').replace(/\.$/, '');
            });
        }

        function clear() {
            form.reset();
            initial.forEach(function (pair) {
                pair[0].value = pair[1];
            });
            // Список и загруженные файлы показывает не само поле, а виджет.
            $('select', form).trigger('change.select2');
            $('.sx-ajax-file-uploader-wrapper', form).each(function () {
                var uploader = sx[this.id];
                if (uploader && uploader.Files) {
                    uploader.Files.slice().forEach(function (file) {
                        file.remove(false);
                    });
                    uploader.JElement.filter('select').empty();
                    uploader.isProcess = false;
                }
            });
        }

        // Ответа ещё нет. Повторную отправку общий скрипт обрывает сам, но сообщает об этом как о сбое связи, поэтому сюда она доходить не должна.
        var busy = false;
        form.addEventListener('submit', function (e) {
            if (busy) {
                e.preventDefault();
                e.stopImmediatePropagation();
            }
        }, true);
        // Именно эта отправка уходит на сервер: защита к этому времени уже дождалась метки. Событие start здесь не годится: сразу после ответа его не бывает.
        $(form).on('submit', function () {
            busy = true;
            say('', '');
            // Обычные всплывающие сообщения здесь лишние: ответ стоит в самой форме.
            submit.AjaxQueryHandler.set('allowResponseSuccessMessage', false);
            submit.AjaxQueryHandler.set('allowResponseErrorMessage', false);
            submit.AjaxQueryHandler.set('ajaxExecuteErrorAllowMessage', false);
        });
        submit.on('success', function (e, response) {
            busy = false;
            clear();
            say(response.message, '');
        });
        submit.on('error', function (e, response) {
            busy = false;
            // Без data — не ответ сервера, а сбой связи: его текст написан для разработчика.
            say('', response.data === undefined ? failed.getAttribute('data-offline') : [response.message].concat(unplaced(response.data)).join('. '));
            var wrong = form.querySelector('[aria-invalid="true"]');
            if (wrong) {
                wrong.focus();
            }
        });

        // Без скрипта форма не отправляется вовсе, поэтому кнопка ждёт его выключенной.
        Array.prototype.forEach.call(form.querySelectorAll('[data-form2-wait]'), function (button) {
            button.disabled = false;
        });
    };
})(sx, sx.$);
