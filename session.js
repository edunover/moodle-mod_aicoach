/**
 * Progressive enhancement of the ordinary, authenticated coaching POST forms.
 * No dialogue is stored in the browser and no failed POST is retried automatically.
 *
 * @copyright 2026 Christophe Coussement, EDUNOVER
 * @license http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
(function() {
    'use strict';
    const init = function() {
        const root = document.getElementById('aicoach-chat-root');
        if (!root || !window.fetch || !window.FormData || !window.DOMParser) {
            return;
        }
        let busy = false;
        const shortcuts = function() {
            const hint = root.querySelector('[data-chat-shortcuts]');
            if (hint) {
                hint.hidden = false;
            }
        };
        const scrollLatest = function() {
            const thread = root.querySelector('[data-chat-thread]');
            if (thread) {
                thread.scrollTop = thread.scrollHeight;
            }
        };
        const resize = function(field) {
            field.style.height = 'auto';
            field.style.height = Math.min(field.scrollHeight, 180) + 'px';
        };
        root.addEventListener('input', function(event) {
            if (event.target.id === 'aicoach-answer') {
                resize(event.target);
            }
        });
        root.addEventListener('keydown', function(event) {
            if (event.target.id === 'aicoach-answer' && event.key === 'Enter' && !event.shiftKey &&
                    !event.ctrlKey && !event.altKey && !event.metaKey && !event.isComposing && event.keyCode !== 229) {
                event.preventDefault();
                if (!busy) {
                    event.target.form.querySelector('button[type="submit"]').click();
                }
            }
        });
        root.addEventListener('submit', async function(event) {
            const form = event.target;
            if (!form.matches('form[data-chat-action]')) {
                return;
            }
            event.preventDefault();
            if (busy) {
                return;
            }
            const destination = new URL(form.action, window.location.href);
            if (destination.origin !== window.location.origin) {
                return;
            }
            const payload = new FormData(form);
            const controls = Array.from(root.querySelectorAll('input, textarea, button'));
            const previouslyDisabled = controls.map(function(control) { return control.disabled; });
            const action = form.dataset.chatAction;
            busy = true;
            root.setAttribute('aria-busy', 'true');
            controls.forEach(function(control) { control.disabled = true; });
            const pending = root.querySelector('[data-chat-pending]');
            const waiting = action === 'finish' ? root.dataset.saving :
                (action === 'next' ? root.dataset.preparing : root.dataset.thinking);
            if (pending) {
                pending.textContent = waiting;
                pending.hidden = false;
            }
            const announcement = root.querySelector('[data-chat-announcement]');
            if (announcement) {
                announcement.textContent = waiting;
            }
            try {
                const response = await fetch(destination.href, {
                    method: 'POST', body: payload, credentials: 'same-origin', cache: 'no-store', redirect: 'follow'
                });
                if (!response.ok || new URL(response.url).origin !== window.location.origin) {
                    throw new Error('Unusable response');
                }
                const page = new DOMParser().parseFromString(await response.text(), 'text/html');
                const updated = page.getElementById('aicoach-chat-root');
                if (!updated || updated.dataset.chatIdentity !== root.dataset.chatIdentity) {
                    throw new Error('Session or page changed');
                }
                // Only this trusted server-rendered region is imported. Page scripts are never executed.
                root.replaceChildren(...Array.from(updated.childNodes).map(function(node) {
                    return document.importNode(node, true);
                }));
                shortcuts();
                scrollLatest();
                const error = root.querySelector('[data-chat-error]');
                const focus = error || root.querySelector('#aicoach-answer, [data-chat-action="retry"] button, ' +
                    '[data-chat-action="next"] button, #aicoach-summary-title');
                if (focus) {
                    focus.focus({preventScroll: true});
                }
                const live = root.querySelector('[data-chat-announcement]');
                const replies = root.querySelectorAll('.aicoach-message-coach .aicoach-message-text');
                const last = replies[replies.length - 1];
                const summary = root.querySelector('#aicoach-summary-title');
                if (live && !error) {
                    requestAnimationFrame(function() {
                        live.textContent = summary ? summary.textContent : (last ? last.textContent : '');
                    });
                }
            } catch (error) {
                // The server may already have accepted the answer. Keep the draft and old revision;
                // its replay protection prevents a second paid analysis on a subsequent submission.
                let notice = root.querySelector('[data-chat-network-error]');
                if (!notice) {
                    notice = document.createElement('p');
                    notice.className = 'alert alert-danger';
                    notice.dataset.chatNetworkError = '';
                    notice.setAttribute('role', 'alert');
                    notice.tabIndex = -1;
                    root.prepend(notice);
                }
                notice.textContent = root.dataset.networkerror;
                notice.focus({preventScroll: true});
            } finally {
                busy = false;
                root.removeAttribute('aria-busy');
                controls.forEach(function(control, index) {
                    if (control.isConnected) {
                        control.disabled = previouslyDisabled[index];
                    }
                });
                if (pending && pending.isConnected) {
                    pending.hidden = true;
                }
            }
        });
        shortcuts();
        scrollLatest();
    };
    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', init, {once: true});
    } else {
        init();
    }
}());
