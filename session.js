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
        let layoutFrame = 0;
        let observer;
        let revealComposer = false;
        const viewportBottom = function() {
            const viewport = window.visualViewport;
            let bottom = viewport ? viewport.offsetTop + viewport.height : window.innerHeight;
            const footer = document.getElementById('sticky-footer');
            if (footer && getComputedStyle(footer).position === 'fixed') {
                const bounds = footer.getBoundingClientRect();
                if (bounds.height && bounds.bottom > 0 && bounds.top < bottom) {
                    bottom = Math.max(0, bounds.top);
                }
            }
            return bottom;
        };
        const fitConversation = function() {
            layoutFrame = 0;
            const chat = root.querySelector('.aicoach-chat');
            const thread = root.querySelector('[data-chat-thread]');
            const bottom = viewportBottom();
            const inset = Math.max(0, window.innerHeight - bottom);
            root.style.setProperty('--aicoach-bottom-inset', inset + 'px');
            if (!chat || !thread) {
                return;
            }
            const atBottom = thread.scrollHeight - thread.scrollTop - thread.clientHeight < 8;
            const footer = root.querySelector('.aicoach-chat-footer');
            const otherHeight = chat.getBoundingClientRect().height - thread.getBoundingClientRect().height +
                (footer ? footer.getBoundingClientRect().height : 0);
            const top = Math.max(window.visualViewport ? window.visualViewport.offsetTop : 0,
                chat.getBoundingClientRect().top);
            const available = bottom - top - otherHeight - 24;
            const height = window.visualViewport ? window.visualViewport.height : window.innerHeight;
            thread.style.maxHeight = Math.max(96, Math.min(height * 0.6, available)) + 'px';
            if (atBottom) {
                thread.scrollTop = thread.scrollHeight;
            }
            const composer = root.querySelector('.aicoach-chat-composer');
            if (revealComposer && composer && composer.contains(document.activeElement)) {
                const overlap = composer.getBoundingClientRect().bottom - bottom + 16;
                if (overlap > 0) {
                    // Moodle can scroll #page instead of window. Do not scroll the chat's hidden-overflow shell.
                    let container = root.parentElement;
                    while (container && !/auto|scroll/.test(getComputedStyle(container).overflowY)) {
                        container = container.parentElement;
                    }
                    if (container) {
                        container.scrollTop += overlap;
                    } else {
                        window.scrollBy(0, overlap);
                    }
                }
            }
            revealComposer = false;
        };
        const scheduleLayout = function(event) {
            if (event && ['resize', 'focusin', 'input'].includes(event.type)) {
                revealComposer = true;
            }
            if (!layoutFrame) {
                layoutFrame = requestAnimationFrame(fitConversation);
            }
        };
        const observeLayout = function() {
            if (window.ResizeObserver) {
                if (observer) {
                    observer.disconnect();
                }
                observer = new ResizeObserver(scheduleLayout);
                root.querySelectorAll('.aicoach-chat-header, .aicoach-chat-composer, .aicoach-chat-footer')
                    .forEach(function(element) { observer.observe(element); });
                const footer = document.getElementById('sticky-footer');
                if (footer) {
                    observer.observe(footer);
                }
            }
            fitConversation();
        };
        window.addEventListener('resize', scheduleLayout);
        root.addEventListener('focusin', scheduleLayout);
        document.addEventListener('scroll', function(event) {
            if (!event.target.matches || !event.target.matches('[data-chat-thread]')) {
                scheduleLayout();
            }
        }, true);
        document.addEventListener('transitionend', scheduleLayout);
        if (window.visualViewport) {
            window.visualViewport.addEventListener('resize', scheduleLayout);
            window.visualViewport.addEventListener('scroll', scheduleLayout);
        }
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
            scheduleLayout({type: 'input'});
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
            // The hidden field named "action" shadows HTMLFormElement.action.
            const destination = new URL(form.getAttribute('action'), window.location.href);
            if (destination.origin !== window.location.origin) {
                return;
            }
            const payload = new FormData(form);
            payload.set('chatrequest', '1');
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
            let failure = 'networkerror';
            try {
                const response = await fetch(destination.href, {
                    method: 'POST', body: payload, credentials: 'same-origin', cache: 'no-store', redirect: 'follow'
                });
                if (!response.ok) {
                    failure = response.status === 401 || response.status === 403 ? 'sessionerror' : 'servererror';
                    throw new Error('HTTP failure');
                }
                failure = 'sessionerror';
                const responseUrl = new URL(response.url);
                if (responseUrl.origin !== window.location.origin || responseUrl.pathname.includes('/login/')) {
                    throw new Error('Authentication changed');
                }
                failure = 'responseerror';
                const page = new DOMParser().parseFromString(await response.text(), 'text/html');
                const updated = page.getElementById('aicoach-chat-root');
                if (!updated) {
                    throw new Error('Missing conversation');
                }
                if (updated.dataset.chatIdentity !== root.dataset.chatIdentity) {
                    failure = 'sessionerror';
                    throw new Error('Session changed');
                }
                // Only this trusted server-rendered region is imported. Page scripts are never executed.
                root.replaceChildren(...Array.from(updated.childNodes).map(function(node) {
                    return document.importNode(node, true);
                }));
                shortcuts();
                observeLayout();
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
                notice.textContent = root.dataset[failure];
                const refresh = document.createElement('a');
                const refreshUrl = new URL(destination.href);
                refreshUrl.search = '';
                refreshUrl.searchParams.set('id', payload.get('id'));
                refreshUrl.searchParams.set('attempt', payload.get('attempt'));
                refresh.href = refreshUrl.href;
                refresh.textContent = root.dataset.refreshlabel;
                refresh.className = 'aicoach-chat-refresh';
                notice.append(' ', refresh);
                notice.focus();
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
                scheduleLayout();
            }
        });
        shortcuts();
        observeLayout();
        scrollLatest();
    };
    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', init, {once: true});
    } else {
        init();
    }
}());
