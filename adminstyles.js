// Keep preset CSS visible and submitted; switching to Custom retains the last selected palette.
(function() {
    'use strict';
    window.M = window.M || {};
    window.M.mod_aicoach = window.M.mod_aicoach || {};
    window.M.mod_aicoach.init_chat_styles = function(presets) {
        const initialise = function() {
            const choice = document.querySelector('[name="s_mod_aicoach_chatstyle"]');
            const editor = document.querySelector('[name="s_mod_aicoach_chatcss"]');
            if (!choice || !editor || choice.dataset.aicoachReady) {
                return;
            }
            choice.dataset.aicoachReady = '1';
            const update = function() {
                const custom = choice.value === 'custom';
                if (!custom && Object.prototype.hasOwnProperty.call(presets, choice.value)) {
                    editor.value = presets[choice.value];
                }
                editor.readOnly = !custom;
                editor.setAttribute('aria-readonly', String(!custom));
            };
            choice.addEventListener('change', update);
            update();
        };
        if (document.readyState === 'loading') {
            document.addEventListener('DOMContentLoaded', initialise, {once: true});
        } else {
            initialise();
        }
    };
})();
