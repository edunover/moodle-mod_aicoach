// This file is part of Moodle - http://moodle.org/
//
// Moodle is free software: you can redistribute it and/or modify
// it under the terms of the GNU General Public License as published by
// the Free Software Foundation, either version 3 of the License, or
// (at your option) any later version.
//
// Moodle is distributed in the hope that it will be useful,
// but WITHOUT ANY WARRANTY; without even the implied warranty of
// MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE.  See the
// GNU General Public License for more details.
//
// You should have received a copy of the GNU General Public License
// along with Moodle.  If not, see <http://www.gnu.org/licenses/>.

/**
 * Preserve the teacher's view across preparation form submissions.
 *
 * Only layout metadata is kept, once, in this tab's session storage.
 * Forms, redirects, CSRF checks and native Moodle validation remain unchanged.
 *
 * @copyright 2026 Christophe Coussement, EDUNOVER
 * @license http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
(() => {
    /** Initialise after the preparation markup exists. */
    const init = () => {
        const root = document.getElementById('aicoach-preparation');
        if (!root) {
            return;
        }
        const groupSelector = '[data-aicoach-selection-group]';
        const toggleSelector = '[data-aicoach-select-all]';
        const fieldSelector = 'input[type="checkbox"][name^="sources["]:enabled';
        const groups = Array.from(root.querySelectorAll(groupSelector), element => ({
            element,
            toggle: element.querySelector(':scope > .aicoach-selection-heading ' + toggleSelector),
            fields: Array.from(element.querySelectorAll(fieldSelector))
        }));
        const sync = ({toggle, fields}) => {
            const checked = fields.filter(field => field.checked).length;
            toggle.checked = checked > 0 && checked === fields.length;
            toggle.indeterminate = checked > 0 && checked < fields.length;
        };
        groups.forEach(group => {
            const panel = group.element.querySelector(':scope > details');
            const summary = panel.querySelector(':scope > summary');
            const heading = group.element.querySelector(':scope > .aicoach-selection-heading');
            const button = heading.querySelector('button');
            const title = heading.querySelector('.aicoach-disclosure-title');
            // Without JavaScript the native summary displays this same title and opens the group.
            title.id = summary.id;
            summary.removeAttribute('id');
            title.append(...summary.childNodes);
            summary.hidden = true;
            group.toggle.disabled = group.fields.length === 0;
            heading.hidden = false;
            const syncDisclosure = () => button.setAttribute('aria-expanded', String(panel.open));
            button.addEventListener('click', () => {
                panel.open = !panel.open;
                syncDisclosure();
            });
            panel.addEventListener('toggle', syncDisclosure);
            syncDisclosure();
            sync(group);
        });
        root.addEventListener('change', event => {
            const owner = event.target.closest(groupSelector);
            if (!owner) {
                return;
            }
            const bulk = event.target.matches(toggleSelector);
            if (bulk) {
                const group = groups.find(item => item.element === owner);
                group.fields.forEach(field => { field.checked = group.toggle.checked; });
            }
            groups.forEach(group => {
                if (group.element.contains(owner) || (bulk && owner.contains(group.element))) {
                    sync(group);
                }
            });
        });
        window.addEventListener('pageshow', () => groups.forEach(sync));
        const key = location.pathname + ':' + root.dataset.stateKey;
        const main = document.getElementById('id_objectivesheadercontainer');
        const header = root.querySelector('#id_objectivesheader .fheader');
        const ancestors = [];
        for (let node = root.parentElement; node; node = node.parentElement) {
            if (node.id && node !== document.scrollingElement) {
                ancestors.push(node);
            }
        }
        let pending = null;
        let saved = null;
        try {
            saved = JSON.parse(sessionStorage.getItem(key));
            sessionStorage.removeItem(key);
        } catch (error) {
            // A browser blocking session storage still uses the normal Moodle forms.
        }

        root.addEventListener('submit', event => {
            // Wait for Moodle's synchronous client validation before remembering the view.
            queueMicrotask(() => {
                pending = null;
                if (event.defaultPrevented || event.submitter?.name === 'cancel') {
                    return;
                }
                pending = {
                    version: 1,
                    time: Date.now(),
                    x: window.scrollX,
                    y: window.scrollY,
                    main: main ? main.classList.contains('show') : true,
                    panels: Array.from(root.querySelectorAll('details[id]'), panel => [panel.id, panel.open]),
                    scrolls: ancestors.map(node => [node.id, node.scrollLeft, node.scrollTop])
                };
            });
        }, true);
        document.addEventListener('click', event => {
            if (event.target.closest('a[href], [name="cancel"]')) {
                pending = null;
            }
        }, true);
        window.addEventListener('pagehide', () => {
            if (pending) {
                try {
                    sessionStorage.setItem(key, JSON.stringify(pending));
                } catch (error) {
                    // Storage is optional; never prevent a submission or navigation.
                }
            }
            pending = null;
        });
        window.addEventListener('pageshow', event => {
            if (event.persisted) {
                // Back/forward cache already restores the view; do not keep a stale submission.
                pending = null;
                try {
                    sessionStorage.removeItem(key);
                } catch (error) {
                    // No storage access is needed to use the restored page.
                }
            }
        });

        if (!saved || saved.version !== 1 || !Number.isFinite(saved.time)
                || Date.now() - saved.time < 0 || Date.now() - saved.time > 600000
                || !Array.isArray(saved.panels) || !Array.isArray(saved.scrolls)) {
            return;
        }

        /** Update the native form header consistently with Bootstrap 4 and 5 markup. */
        const expandMain = expanded => {
            if (main && header) {
                main.classList.toggle('show', expanded);
                header.classList.toggle('collapsed', !expanded);
                header.setAttribute('aria-expanded', String(expanded));
                const all = root.querySelector('.collapseexpand');
                if (all) {
                    all.classList.toggle('collapsed', !expanded);
                    all.setAttribute('aria-expanded', String(expanded));
                }
            }
        };
        expandMain(saved.main !== false);
        root.querySelectorAll('details[id]').forEach(panel => {
            const state = saved.panels.find(item => Array.isArray(item) && item[0] === panel.id);
            if (state && typeof state[1] === 'boolean') {
                panel.open = state[1];
            }
        });

        let interrupted = false;
        const stop = () => {
            interrupted = true;
        };
        const inputs = ['wheel', 'touchmove', 'keydown', 'pointerdown'];
        inputs.forEach(type => window.addEventListener(type, stop, {passive: true, capture: true}));
        const restore = () => requestAnimationFrame(() => requestAnimationFrame(() => {
            inputs.forEach(type => window.removeEventListener(type, stop, true));
            if (interrupted) {
                return;
            }
            const error = root.querySelector('#aicoach-prepare-error, [aria-invalid="true"], .is-invalid');
            if (error) {
                // A new error must stay visible, even if the previous viewport was lower down.
                if (main?.contains(error)) {
                    expandMain(true);
                }
                for (let node = error.parentElement; node && node !== root; node = node.parentElement) {
                    if (node.tagName === 'DETAILS') {
                        node.open = true;
                    }
                }
                if (!error.matches('input, select, textarea, button, a[href], [tabindex]')) {
                    error.setAttribute('tabindex', '-1');
                }
                error.focus({preventScroll: true});
                error.scrollIntoView({block: 'center', behavior: 'instant'});
                return;
            }
            ancestors.forEach(node => {
                const position = saved.scrolls.find(item => Array.isArray(item) && item[0] === node.id);
                if (position && Number.isFinite(position[1]) && Number.isFinite(position[2])) {
                    node.scrollTo({left: position[1], top: position[2], behavior: 'instant'});
                }
            });
            if (Number.isFinite(saved.x) && Number.isFinite(saved.y)) {
                window.scrollTo({left: saved.x, top: saved.y, behavior: 'instant'});
            }
        }));
        if (document.readyState === 'complete') {
            restore();
        } else {
            window.addEventListener('load', restore, {once: true});
        }
    };
    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', init, {once: true});
    } else {
        init();
    }
})();
