/**
 * House Rules - Interactive Prompt Builder
 */

class PromptBuilder {
    constructor(config) {
        this.brandUuid = config.brandUuid;
        this.brandId = config.brandId;
        this.apiBase = config.apiBase || '/house-rules/api/v1';
        this.apiKey = config.apiKey || '';
        this.workspaceId = config.workspaceId || '';

        this.taskSelector = document.getElementById('prompt-task-select');
        this.customInstructions = document.getElementById('prompt-instructions');
        this.outputArea = document.getElementById('prompt-output-preview');
        this.copyBtn = document.getElementById('prompt-copy-btn');
        this.charCount = document.getElementById('prompt-char-count');
        this.tokenEstimate = document.getElementById('prompt-token-estimate');

        this.init();
    }

    init() {
        if (!this.taskSelector || !this.outputArea) return;

        this.taskSelector.addEventListener('change', () => this.generate());
        if (this.customInstructions) {
            this.customInstructions.addEventListener('input', () => this.debounceGenerate());
        }

        if (this.copyBtn) {
            this.copyBtn.addEventListener('click', () => {
                const text = this.outputArea.value || this.outputArea.innerText;
                HouseRulesApp.copyToClipboard(text, this.copyBtn);
            });
        }

        this.generate();
    }

    debounceGenerate() {
        clearTimeout(this.debounceTimer);
        this.debounceTimer = setTimeout(() => this.generate(), 300);
    }

    async generate() {
        if (!this.brandUuid) return;
        const task = this.taskSelector ? this.taskSelector.value : 'copywriting';
        const instructions = this.customInstructions ? this.customInstructions.value : '';

        try {
            const url = `${this.apiBase}/brand/${this.brandUuid}/context?task=${encodeURIComponent(task)}&instructions=${encodeURIComponent(instructions)}`;
            const headers = {};
            if (this.apiKey) headers['Authorization'] = `Bearer ${this.apiKey}`;
            if (this.workspaceId) headers['X-Workspace-Id'] = String(this.workspaceId);

            const response = await fetch(url, { headers });
            const data = await response.json();

            if (data.status === 'success' && data.context) {
                const markdown = data.context.markdown;
                if (this.outputArea.tagName === 'TEXTAREA') {
                    this.outputArea.value = markdown;
                } else {
                    this.outputArea.innerText = markdown;
                }

                const length = markdown.length;
                if (this.charCount) this.charCount.innerText = `${length.toLocaleString()} chars`;
                if (this.tokenEstimate) this.tokenEstimate.innerText = `~${Math.round(length / 4).toLocaleString()} tokens`;
            }
        } catch (e) {
            console.error('Failed to generate prompt context:', e);
        }
    }
}
