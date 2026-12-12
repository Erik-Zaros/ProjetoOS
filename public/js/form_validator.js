(function (global, $) {
    'use strict';

    function getVisualTargets($field) {
        const targetsSelector = $field.attr('data-feedback-targets');
        if (targetsSelector) {
            return $(targetsSelector);
        }

        const el = $field[0];
        if (el && el._flatpickr && el._flatpickr.altInput) {
            return $(el._flatpickr.altInput);
        }

        return $field;
    }

    function clearFieldError($field) {
        const $targets = getVisualTargets($field);
        $targets.removeClass('is-invalid');
        $field.removeClass('is-invalid');

        $targets.each(function () {
            const $t = $(this);
            const $group = $t.closest('.input-group');
            if ($group.length) {
                $group.next('.invalid-feedback.fv-feedback').remove();
                $group.find('.invalid-feedback.fv-feedback').remove();
            } else {
                $t.siblings('.invalid-feedback.fv-feedback').remove();
            }
        });

        const containerSelector = $field.attr('data-feedback-container');
        if (containerSelector) {
            $(containerSelector).find('.invalid-feedback.fv-feedback').remove();
        }
    }

    function setFieldError($field, message) {
        clearFieldError($field);

        const $targets = getVisualTargets($field);
        $targets.addClass('is-invalid');

        const msgText = message || 'Este campo é obrigatório.';
        const $feedback = $('<div class="invalid-feedback fv-feedback d-block"></div>').text(msgText);

        const containerSelector = $field.attr('data-feedback-container');
        if (containerSelector && $(containerSelector).length) {
            $(containerSelector).append($feedback);
            return;
        }

        const $first = $targets.first();
        const $group = $first.closest('.input-group');
        if ($group.length) {
            $group.after($feedback);
        } else {
            $first.after($feedback);
        }
    }

    const FormValidator = {
        clear: function (formSelector) {
            const $form = $(formSelector);
            if (!$form.length) return;

            $form.find('.is-invalid').removeClass('is-invalid');
            $form.find('.invalid-feedback.fv-feedback').remove();
            $form.find('[data-feedback-targets]').each(function () {
                const sel = $(this).attr('data-feedback-targets');
                if (sel) $(sel).removeClass('is-invalid');
            });
            $form.find('[data-feedback-container]').each(function () {
                const sel = $(this).attr('data-feedback-container');
                if (sel) $(sel).find('.invalid-feedback.fv-feedback').remove();
            });
        },

        validate: function (formSelector, opts) {
            opts = opts || {};
            const $form = $(formSelector);
            if (!$form.length) return true;

            this.clear($form);

            let firstInvalid = null;
            const exclude = Array.isArray(opts.exclude) ? opts.exclude : [];

            $form.find('[data-required="true"]').each(function () {
                const $field = $(this);
                const name = $field.attr('name') || $field.attr('id') || '';

                if (exclude.includes(name) || $field.is(':disabled')) {
                    return;
                }

                let isEmpty = false;
                if ($field.is(':checkbox') || $field.is(':radio')) {
                    const groupName = $field.attr('name');
                    isEmpty = groupName
                        ? $form.find(`input[name="${groupName}"]:checked`).length === 0
                        : !$field.is(':checked');
                } else {
                    const val = ($field.val() == null ? '' : String($field.val())).trim();
                    isEmpty = val === '';
                }

                if (isEmpty) {
                    const label = $field.attr('data-label') || 'Este campo';
                    setFieldError($field, `O campo "${label}" é obrigatório.`);
                    if (!firstInvalid) {
                        firstInvalid = getVisualTargets($field).first()[0];
                    }
                }
            });

            if (firstInvalid) {
                try {
                    firstInvalid.scrollIntoView({ behavior: 'smooth', block: 'center' });
                    if (typeof firstInvalid.focus === 'function') {
                        firstInvalid.focus({ preventScroll: true });
                    }
                } catch (e) {}
                return false;
            }

            return true;
        },

        applyServerErrors: function (formSelector, errors) {
            const $form = $(formSelector);
            if (!$form.length || !errors || typeof errors !== 'object') return;

            let firstInvalid = null;

            Object.keys(errors).forEach(function (campo) {
                const msg = errors[campo];
                if (!msg) return;

                let $field = $form.find(`[name="${campo}"]`).first();
                if (!$field.length) {
                    $field = $form.find(`#${campo}`).first();
                }

                if ($field.length) {
                    setFieldError($field, msg);
                    if (!firstInvalid) {
                        firstInvalid = getVisualTargets($field).first()[0];
                    }
                }
            });

            if (firstInvalid) {
                try {
                    firstInvalid.scrollIntoView({ behavior: 'smooth', block: 'center' });
                } catch (e) {}
            }
        },

        setError: function (fieldSelector, message) {
            const $field = $(fieldSelector);
            if ($field.length) {
                setFieldError($field, message);
            }
        },

        clearField: function (fieldSelector) {
            const $field = $(fieldSelector);
            if ($field.length) {
                clearFieldError($field);
            }
        }
    };

    $(document).on('input change', 'form input, form select, form textarea', function () {
        const $el = $(this);
        if ($el.hasClass('is-invalid')) {
            clearFieldError($el);
        }

        const id = $el.attr('id');
        if (id) {
            $(`[data-feedback-targets*="#${id}"]`).each(function () {
                clearFieldError($(this));
            });
        }
    });

    global.FormValidator = FormValidator;
})(window, jQuery);
