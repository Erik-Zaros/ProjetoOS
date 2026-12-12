(function (global, $) {
    'use strict';

    let pendingRequests = 0;
    let initialLoaded   = false;
    let safetyTimer     = null;

    function getLoaderEl() {
        return document.getElementById('appGlobalLoader');
    }

    function updateLoaderVisibility() {
        const el = getLoaderEl();
        if (!el) return;

        if (!initialLoaded || pendingRequests > 0) {
            el.classList.remove('is-hidden');
        } else {
            el.classList.add('is-hidden');
        }
    }

    const AppLoading = {
        show: function () {
            pendingRequests++;
            updateLoaderVisibility();
        },
        hide: function () {
            pendingRequests = Math.max(0, pendingRequests - 1);
            updateLoaderVisibility();
        },
        forceHide: function () {
            initialLoaded   = true;
            pendingRequests = 0;
            updateLoaderVisibility();
        }
    };

    function isSilentRequest(settings) {
        if (settings && settings.silent === true) {
            return true;
        }
        const url = String((settings && settings.url) || '');
        if (url.includes('action=autocomplete') || url.includes('action=lupa')) {
            return true;
        }
        return false;
    }

    $(document).ajaxSend(function (event, jqXHR, settings) {
        if (!isSilentRequest(settings)) {
            jqXHR.__appTracked = true;
            AppLoading.show();
        }
    });

    $(document).ajaxComplete(function (event, jqXHR) {
        if (jqXHR && jqXHR.__appTracked) {
            jqXHR.__appTracked = false;
            AppLoading.hide();
        }
    });

    $(document).ajaxStop(function () {
        if (initialLoaded && pendingRequests > 0) {
            pendingRequests = 0;
            updateLoaderVisibility();
        }
    });

    function finishInitialLoad() {
        initialLoaded = true;
        updateLoaderVisibility();
        if (safetyTimer) {
            clearTimeout(safetyTimer);
            safetyTimer = null;
        }
    }

    if (document.readyState === 'complete') {
        setTimeout(finishInitialLoad, 60);
    } else {
        window.addEventListener('load', function () {
            setTimeout(finishInitialLoad, 80);
        });
    }

    safetyTimer = setTimeout(function () {
        AppLoading.forceHide();
    }, 6000);

    document.addEventListener('click', function (e) {
        const link = e.target.closest('a[href]');
        if (!link) return;

        const href = link.getAttribute('href') || '';
        if (
            !href ||
            href === '#' ||
            href.startsWith('#') ||
            href.startsWith('javascript:') ||
            link.hasAttribute('download') ||
            link.getAttribute('target') === '_blank' ||
            href.includes('action=relatorio') ||
            href.includes('action=csv') ||
            href.includes('action=download') ||
            e.ctrlKey || e.metaKey || e.shiftKey || e.altKey
        ) {
            return;
        }

        const el = getLoaderEl();
        if (el) {
            el.classList.remove('is-hidden');
        }
    });

    window.addEventListener('pageshow', function (e) {
        if (e.persisted) {
            AppLoading.forceHide();
        }
    });

    const AppAjax = {
        request: function (opts) {
            opts = opts || {};
            const method = (opts.method || 'GET').toUpperCase();
            const action = opts.action || '';
            let url      = opts.url || '';
            let payload  = opts.data;

            const isFormData = (typeof FormData !== 'undefined') && (payload instanceof FormData);

            if (method === 'GET') {
                const sep = url.includes('?') ? '&' : '?';
                if (action) {
                    url += sep + 'action=' + encodeURIComponent(action);
                }
            } else if (isFormData) {
                if (action && !payload.has('action')) {
                    payload.append('action', action);
                }
            } else if (typeof payload === 'string') {
                if (action) {
                    payload = (payload ? payload + '&' : '') + 'action=' + encodeURIComponent(action);
                }
            } else {
                payload = Object.assign({}, payload || {});
                if (action) {
                    payload.action = action;
                }
            }

            const ajaxConfig = {
                url: url,
                method: method,
                data: payload,
                dataType: 'json',
                cache: false,
                silent: !!opts.silent
            };

            if (isFormData) {
                ajaxConfig.processData = false;
                ajaxConfig.contentType = false;
            }

            const deferred = $.Deferred();

            $.ajax(ajaxConfig)
                .done(function (res) {
                    if (res && res.status === 'unauthorized') {
                        window.location.href = '../login.php';
                        return;
                    }
                    if (opts.formSelector && res && res.errors && global.FormValidator) {
                        global.FormValidator.applyServerErrors(opts.formSelector, res.errors);
                    }
                    deferred.resolve(res);
                })
                .fail(function (xhr) {
                    if (xhr && xhr.status === 401) {
                        window.location.href = '../login.php';
                        return;
                    }

                    let res = xhr && xhr.responseJSON ? xhr.responseJSON : null;
                    if (!res && xhr && xhr.responseText) {
                        try {
                            res = JSON.parse(xhr.responseText);
                        } catch (e) {}
                    }

                    if (res && typeof res === 'object' && 'status' in res) {
                        if (opts.formSelector && res.errors && global.FormValidator) {
                            global.FormValidator.applyServerErrors(opts.formSelector, res.errors);
                        }
                        deferred.resolve(res);
                        return;
                    }

                    deferred.reject(xhr);
                });

            return deferred.promise();
        },

        get: function (url, action, data, opts) {
            return this.request(Object.assign({}, opts || {}, {
                url: url,
                action: action,
                method: 'GET',
                data: data
            }));
        },

        post: function (url, action, data, opts) {
            return this.request(Object.assign({}, opts || {}, {
                url: url,
                action: action,
                method: 'POST',
                data: data
            }));
        }
    };

    global.AppLoading = AppLoading;
    global.AppAjax    = AppAjax;
})(window, jQuery);
