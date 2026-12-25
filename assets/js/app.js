/**
 * House Rules - Core Application Client Scripts
 * Guardrail Enforcement: All web storage keys are strictly prefixed with 'house_rules_'
 */

const HouseRulesApp = {
    storagePrefix: 'house_rules_',

    getStorage(key, defaultVal = null) {
        try {
            const val = localStorage.getItem(this.storagePrefix + key);
            return val !== null ? JSON.parse(val) : defaultVal;
        } catch (e) {
            return defaultVal;
        }
    },

    setStorage(key, value) {
        try {
            localStorage.setItem(this.storagePrefix + key, JSON.stringify(value));
        } catch (e) {
            console.warn('LocalStorage write failed:', e);
        }
    },

    removeStorage(key) {
        try {
            localStorage.removeItem(this.storagePrefix + key);
        } catch (e) {}
    },

    copyToClipboard(text, triggerBtn = null) {
        navigator.clipboard.writeText(text).then(() => {
            if (triggerBtn) {
                const originalText = triggerBtn.innerHTML;
                triggerBtn.innerHTML = `
                    <svg class="w-4 h-4 text-emerald-400 inline mr-1" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7" />
                    </svg> Copied!
                `;
                triggerBtn.classList.add('copied-pop');
                setTimeout(() => {
                    triggerBtn.innerHTML = originalText;
                    triggerBtn.classList.remove('copied-pop');
                }, 2000);
            }
        }).catch(err => {
            console.error('Failed to copy text:', err);
        });
    },

    initModal(modalId) {
        const modal = document.getElementById(modalId);
        if (!modal) return null;

        return {
            open() {
                modal.classList.remove('hidden');
                modal.classList.add('flex');
            },
            close() {
                modal.classList.add('hidden');
                modal.classList.remove('flex');
            }
        };
    },

    init() {
        const flash = document.getElementById('house-rules-flash-alert');
        if (flash) {
            setTimeout(() => {
                flash.style.opacity = '0';
                setTimeout(() => flash.remove(), 400);
            }, 5000);
        }
    }
};

// Backwards-compatible alias
const BrandyApp = HouseRulesApp;

document.addEventListener('DOMContentLoaded', () => {
    HouseRulesApp.init();
});
