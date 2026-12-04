jQuery(function($) {
    let LogtivityLogIndex = {
        init: function() {
            this.container = $('#logtivity-log-index');

            if (this.container.length) {
                this.form = $('#logtivity-log-index-search-form');
                this.listenForPagination();
                this.listenForChange();
                this.filter();
                this.listenForViewLog();
                this.listenForCloseModal();
            }
        },

        listenForCloseModal: function() {
            let listenForCloseModal = this;

            $('body').on('click', '.js-logtivity-notice-dismiss', function(e) {
                e.preventDefault();

                listenForCloseModal.hideModal();
            });

            $(document).on('keyup', function(e) {
                if (e.key === 'Escape' && listenForCloseModal.modalOpen) {
                    listenForCloseModal.hideModal();
                }

            });

            $(document).on('keydown', function(e) {
                if (e.key !== 'Tab' || !listenForCloseModal.modalOpen) {
                    return;
                }

                let $focusable = $('#logtivity-log-modal')
                    .find('button, [href], input, select, textarea, [tabindex]:not([tabindex="-1"])')
                    .filter(':visible');

                if (!$focusable.length) {
                    return;
                }

                let firstFocusable = $focusable[0],
                    lastFocusable  = $focusable[$focusable.length - 1];

                if (e.shiftKey && document.activeElement === firstFocusable) {
                    e.preventDefault();
                    lastFocusable.focus();
                } else if (!e.shiftKey && document.activeElement === lastFocusable) {
                    e.preventDefault();
                    firstFocusable.focus();
                }
            });

            $(document).mouseup(function(e) {
                if (!listenForCloseModal.modalOpen) {
                    return;
                }

                let $container = $('.logtivity-modal-dialog');

                if (!$container.is(e.target) && $container.has(e.target).length === 0) {
                    listenForCloseModal.hideModal();
                }
            });
        },

        listenForViewLog: function() {
            let listenForViewLog = this;

            $('body').on('click', '.js-logtivity-view-log', function(e) {
                e.preventDefault();

                listenForViewLog.lastFocusedElement = this;
                $(this).closest('tr').addClass('is-open');
                listenForViewLog.showLogModal($(this).next().html());
            });
        },

        showLogModal: function(modalContent) {
            $('.logtivity-modal').attr('aria-hidden', 'false').addClass('active');

            this.modalOpen = true;

            $('.logtivity-modal-content').html(modalContent)
                .find('.js-logtivity-modal-title').attr('id', 'logtivity-log-modal-title');
            $('.js-logtivity-notice-dismiss').trigger('focus');
        },

        hideModal: function() {
            $('.logtivity-modal').attr('aria-hidden', 'true').removeClass('active');

            this.modalOpen = false;
            $('.lgtvy-table tr').removeClass('is-open');
            $('.logtivity-modal-content').empty();

            if (this.lastFocusedElement) {
                this.lastFocusedElement.focus();
            }
        },

        listenForChange: function() {
            let listenForChange = this,
                timeout         = null;

            $('body').on('input', '#logtivity-log-index-search-form input', function(e) {
                e.preventDefault();

                $('#logtivity_page').val('');

                clearTimeout(timeout);
                timeout = setTimeout(function() {
                    listenForChange.filter();
                }, 1000);
            });
            this.form.on('submit', function(e) {
                e.preventDefault();
                clearTimeout(timeout);
                $('#logtivity_page').val('');
                listenForChange.filter();
            });
        },

        loading: function() {
            let $loading = $('<div role="status" class="lgtvy-loading">');

            $loading.append(
                '<div class="spinner is-active"></div>'
            );
            $loading.append(
                $('<span class="screen-reader-text">').text(logtivityAdminA11y.loadingLogs)
            );

            this.container.attr('aria-busy', 'true').empty().append($loading);
        },

        listenForPagination: function() {
            let listenForPagination = this;

            $('body').on('click', '.js-logtivity-pagination', function(e) {
                e.preventDefault();

                $('#logtivity_page').val($(this).attr('data-page'));

                listenForPagination.filter();
            });
        },

        filter: function() {
            let filter = this;

            if (this.request) {
                this.request.abort();
            }
            this.hideModal();
            this.loading();

            this.request = $.ajax({
                url    : filter.form.attr('action'),
                type   : 'GET',
                data   : filter.form.serialize(),
                success: function(result) {
                    filter.container.attr('aria-busy', 'false').html(result.view);
                },
                error  : function(error, status) {
                    if (status === 'abort') {
                        return;
                    }
                    let $error = $('<div class="lgtvy-notice lgtvy-notice--danger" role="alert"><p></p></div>');

                    $error.find('p').text(logtivityAdminA11y.loadLogsError);
                    filter.container.attr('aria-busy', 'false').empty().append($error);
                }
            });
        }
    };

    let DismissUrlHasChanged = {
        init: function() {
            $(document).on('click', '.notice-dismiss', function() {
                let type         = $(this).closest('.is-dismissible').attr('notice'),
                    dismissUntil = $(this).closest('.is-dismissible').attr('dismiss-until');

                if (type) {
                    $.ajax(ajaxurl, {
                        type: 'POST',
                        data: {
                            action      : 'logtivity_dismiss_notice',
                            _ajax_nonce : logtivityAdmin.dismissNonce,
                            postType    : type,
                            dismissUntil: dismissUntil,
                        }
                    });
                }
            });
        }
    };

    LogtivityLogIndex.init();
    DismissUrlHasChanged.init();

    $('#logtivity_enable_debug_mode').on('change', function() {
        $('#logtivity-debug-log').prop('hidden', !this.checked);
    });

    $('#logtivity-clear-debug-log-form').on('submit', function(e) {
        if (!window.confirm(logtivityAdmin.clearDebugLog)) {
            e.preventDefault();
        }
    });

    function registerMessage(message, failed) {
        $('#logtivity-register-response')
            .attr('class', 'lgtvy-notice ' + (failed ? 'lgtvy-notice--danger' : 'lgtvy-notice--info'))
            .prop('hidden', !message)
            .text(message || '');
    }

    $('#logtivity-register-site').on('submit', function(e) {
        e.preventDefault();
        registerMessage('');
        var $form = $(this);
        var $submit = $form.find('[type="submit"]').prop('disabled', true);
        var redirecting = false;
        // The form has a field named "action", so this.action is that field, not the URL.
        $.post($(this).attr('action'), $(this).serialize()).done(function(response) {
            var data = response.data || {};
            var message = typeof data === 'string' ? data : data.message;
            if (Array.isArray(data)) {
                message = data.map(function(error) { return error.message; }).join(' ');
            }
            // The success message from the server holds a link. Show its text only.
            message = new DOMParser().parseFromString(message || '', 'text/html').body.textContent;
            var failed = !response.success || data.error || data.code >= 400;
            registerMessage(message || logtivityAdmin.unknownError, failed);

            // After a successful registration this page no longer exists, so move on to the logs.
            if (!failed && data.code === 200 && $form.data('logs-url')) {
                redirecting = true;
                registerMessage(message + ' ' + $form.data('redirect-text'));
                window.setTimeout(function() {
                    window.location.assign($form.data('logs-url'));
                }, 2500);
                return;
            }
        }).fail(function() {
            registerMessage(logtivityAdmin.unknownError, true);
        }).always(function() {
            $submit.prop('disabled', redirecting);
        });
    });
});
