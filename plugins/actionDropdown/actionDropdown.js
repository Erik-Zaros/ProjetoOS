(function (global) {
    'use strict';

    function escapeAttr(val) {
        return String(val == null ? '' : val)
            .replace(/&/g, '&amp;')
            .replace(/"/g, '&quot;')
            .replace(/</g, '&lt;')
            .replace(/>/g, '&gt;');
    }

    const ActionDropdown = {
        render: function (items, options) {
            options = options || {};
            const list = Array.isArray(items) ? items.filter(Boolean) : [];
            if (list.length === 0) {
                return '';
            }

            const title     = options.title || 'Ações';
            const btnClass  = options.buttonClass || 'btn btn-sm btn-action-dropdown dropdown-toggle';
            const iconClass = options.icon || 'bi bi-list';
            const labelHtml = options.label ? `<span class="ms-1">${escapeAttr(options.label)}</span>` : '';

            let itemsHtml = '';
            list.forEach(function (item) {
                if (item.divider) {
                    itemsHtml += '<li><hr class="dropdown-divider my-1"></li>';
                    return;
                }

                const href      = item.href ? escapeAttr(item.href) : 'javascript:void(0)';
                const target    = item.target ? ` target="${escapeAttr(item.target)}"` : '';
                const extraCls  = item.className ? ` ${escapeAttr(item.className)}` : '';
                const textCls   = item.textClass ? ` ${escapeAttr(item.textClass)}` : '';
                const icon      = item.icon ? `<i class="${escapeAttr(item.icon)}"></i>` : '';

                let dataAttrs = '';
                if (item.data && typeof item.data === 'object') {
                    Object.keys(item.data).forEach(function (k) {
                        dataAttrs += ` data-${escapeAttr(k)}="${escapeAttr(item.data[k])}"`;
                    });
                }

                itemsHtml += `
                    <li>
                        <a href="${href}"${target} class="dropdown-item${extraCls}${textCls}"${dataAttrs}>
                            ${icon}
                            <span>${escapeAttr(item.label || '')}</span>
                        </a>
                    </li>
                `;
            });

            return `
                <div class="btn-group action-dropdown-wrap">
                    <button type="button"
                            class="${escapeAttr(btnClass)}"
                            data-bs-toggle="dropdown"
                            data-bs-popper-config='{"strategy":"fixed"}'
                            aria-expanded="false"
                            title="${escapeAttr(title)}">
                        <i class="${escapeAttr(iconClass)}"></i>${labelHtml}
                    </button>
                    <ul class="dropdown-menu dropdown-menu-end action-dropdown-menu">
                        ${itemsHtml}
                    </ul>
                </div>
            `;
        }
    };

    global.ActionDropdown = ActionDropdown;
})(window);
