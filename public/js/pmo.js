(function ($) {
    'use strict';

    $('#sidebarToggle').on('click', function () {
        $('.pmo-sidebar').toggleClass('collapsed open');
    });

    window.confirmSubmit = function (form, message) {
        Swal.fire({
            title: 'Confirm',
            text: message || 'Are you sure?',
            icon: 'question',
            showCancelButton: true,
            confirmButtonColor: '#2563EB',
        }).then((result) => {
            if (result.isConfirmed) {
                form.submit();
            }
        });
        return false;
    };

    $('[data-confirm]').on('click', function (e) {
        e.preventDefault();
        const form = $(this).closest('form')[0];
        if (form) {
            confirmSubmit(form, $(this).data('confirm'));
        }
    });

    const flashSuccess = document.querySelector('[data-flash-success]');
    if (flashSuccess) {
        Swal.fire({ toast: true, position: 'top-end', icon: 'success', title: flashSuccess.textContent, showConfirmButton: false, timer: 2800 });
    }
    const flashError = document.querySelector('[data-flash-error]');
    if (flashError) {
        Swal.fire({ toast: true, position: 'top-end', icon: 'error', title: flashError.textContent, showConfirmButton: false, timer: 3500 });
    }

    const quickStart = document.getElementById('pmoQuickStart');
    const quickDismiss = document.getElementById('pmoQuickStartDismiss');
    const storageKey = 'pmo_quick_start_hidden';
    if (quickStart) {
        if (localStorage.getItem(storageKey) !== '1') {
            quickStart.hidden = false;
        }
        if (quickDismiss) {
            quickDismiss.addEventListener('click', function () {
                quickStart.hidden = true;
                localStorage.setItem(storageKey, '1');
            });
        }
    }

    document.querySelectorAll('[data-bs-toggle="tooltip"]').forEach(function (el) {
        new bootstrap.Tooltip(el);
    });

    $('#pmoResetQuickStart').on('click', function () {
        localStorage.removeItem(storageKey);
        Swal.fire({
            toast: true,
            position: 'top-end',
            icon: 'success',
            title: 'Quick start will appear on Home',
            showConfirmButton: false,
            timer: 2800,
        });
    });

    /** PMO assistant chat (bundled here — InfinityFree often 403s pmo-assistant-chat.js) */
    function initPmoAssistantChat() {
        const $chat = $('#pmoAssistantChat');
        if (!$chat.length) {
            return;
        }

        const url = $chat.data('chat-url');
        const $messages = $('#pmoAssistantChatMessages');
        const $form = $('#pmoAssistantChatForm');
        const $input = $('#pmoAssistantChatInput');
        const $send = $('#pmoAssistantChatSend');
        const $fab = $('#pmoAssistantChatFab');
        const $thinking = $('#pmoAssistantChatThinking');
        let history = [];
        let open = false;

        if (typeof marked !== 'undefined' && marked.setOptions) {
            marked.setOptions({
                breaks: true,
                gfm: true,
                headerIds: false,
                mangle: false,
            });
        }

        function esc(text) {
            return $('<div>').text(text).html();
        }

        function formatAssistantHtml(text) {
            const source = String(text || '').trim();
            if (!source) {
                return '';
            }

            if (typeof marked === 'undefined' || typeof DOMPurify === 'undefined') {
                return esc(source);
            }

            const html = marked.parse(source);
            return DOMPurify.sanitize(html, {
                ALLOWED_TAGS: [
                    'p', 'br', 'strong', 'em', 'b', 'i',
                    'ul', 'ol', 'li',
                    'h3', 'h4', 'h5',
                    'blockquote', 'code', 'pre', 'hr',
                ],
                ALLOWED_ATTR: [],
            });
        }

        function scrollMessagesToBottom() {
            const el = $messages[0];
            if (!el) {
                return;
            }
            window.requestAnimationFrame(function () {
                el.scrollTop = el.scrollHeight;
            });
        }

        function appendBubble(role, text, extraClass) {
            const cls = role === 'user' ? 'pmo-project-chat__bubble--user' : 'pmo-project-chat__bubble--ai';
            const rich = role === 'assistant' ? ' pmo-project-chat__bubble--rich' : '';
            const inner = role === 'user' ? esc(text) : formatAssistantHtml(text);
            $messages.append(
                '<div class="pmo-project-chat__bubble ' + cls + rich + (extraClass ? ' ' + extraClass : '') + '">' + inner + '</div>'
            );
            scrollMessagesToBottom();
        }

        function setThinking(on) {
            $thinking.toggleClass('is-hidden', !on);
            if (on) {
                scrollMessagesToBottom();
            }
        }

        function setChatOpen(shouldOpen) {
            open = shouldOpen;
            $chat.toggleClass('is-closed', !open);
            $fab.toggleClass('is-hidden', open);
            if (open) {
                setTimeout(function () {
                    $input.trigger('focus');
                    scrollMessagesToBottom();
                }, 200);
            }
        }

        $fab.on('click', function () {
            setChatOpen(true);
        });
        $chat.find('.pmo-project-chat-close').on('click', function () {
            setChatOpen(false);
        });
        $(document).on('click', '.pmo-assistant-chat-open', function () {
            setChatOpen(true);
        });

        $form.on('submit', function (e) {
            e.preventDefault();
            const msg = ($input.val() || '').trim();
            if (!msg) {
                return;
            }
            $input.val('');
            appendBubble('user', msg);
            $send.prop('disabled', true);
            setThinking(true);

            $.ajax({
                url: url,
                method: 'POST',
                contentType: 'application/json',
                data: JSON.stringify({
                    message: msg,
                    history: history,
                }),
                headers: {
                    'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content'),
                    Accept: 'application/json',
                },
            })
                .done(function (res) {
                    const reply = res.reply || 'No response.';
                    appendBubble('assistant', reply);
                    history.push({ role: 'user', content: msg });
                    history.push({ role: 'assistant', content: reply });
                    if (history.length > 16) {
                        history = history.slice(-16);
                    }
                })
                .fail(function (xhr) {
                    const r = xhr.responseJSON;
                    appendBubble(
                        'assistant',
                        r && r.reply ? r.reply : (r && r.error ? r.error : 'Could not reach AI. Check the API key in .env or try again.')
                    );
                })
                .always(function () {
                    setThinking(false);
                    $send.prop('disabled', false);
                    scrollMessagesToBottom();
                    $input.focus();
                });
        });
    }

    if (document.getElementById('pmoAssistantChat')) {
        window.addEventListener('load', initPmoAssistantChat);
    }

    function isPercentField(el) {
        if (!el || el.type === 'hidden' || el.type !== 'number') {
            return false;
        }
        if (el.hasAttribute('data-pmo-percent')) {
            return true;
        }
        const name = el.getAttribute('name') || '';
        return name === 'progress' || name === 'progress_percent';
    }

    /** Keep percentage fields within 0–100 */
    function clampPercentInput(el) {
        if (!el || el.value === '') {
            return;
        }
        let v = parseFloat(el.value);
        if (Number.isNaN(v)) {
            el.value = 0;
            return;
        }
        if (v > 100) {
            el.value = 100;
        } else if (v < 0) {
            el.value = 0;
        }
    }

    function preparePercentFields(root) {
        (root || document).querySelectorAll('input[type="number"]').forEach(function (el) {
            if (isPercentField(el)) {
                el.setAttribute('min', '0');
                el.setAttribute('max', '100');
                if (!el.hasAttribute('data-pmo-percent')) {
                    el.setAttribute('data-pmo-percent', '');
                }
                clampPercentInput(el);
            }
        });
    }

    document.addEventListener('input', function (e) {
        if (isPercentField(e.target)) {
            clampPercentInput(e.target);
        }
    });
    document.addEventListener('change', function (e) {
        if (isPercentField(e.target)) {
            clampPercentInput(e.target);
        }
    });
    document.addEventListener('submit', function (e) {
        const form = e.target;
        if (!form || !form.querySelectorAll) {
            return;
        }
        form.querySelectorAll('input[type="number"]').forEach(function (el) {
            if (isPercentField(el)) {
                clampPercentInput(el);
            }
        });
    }, true);

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', function () {
            preparePercentFields(document);
        });
    } else {
        preparePercentFields(document);
    }

    document.addEventListener('shown.bs.modal', function () {
        preparePercentFields(document);
    });
})(jQuery);