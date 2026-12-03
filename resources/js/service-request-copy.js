import { copyText } from './clipboard.js';

export function formatSelectedRows(rows, selectedRows) {
    const selected = new Set(selectedRows.map(String));

    return rows
        .filter(({ id }) => selected.has(String(id)))
        .map(({ inputs }) => inputs
            .filter((value) => value !== '')
            .join('\n'))
        .filter(Boolean)
        .join('\n\n');
}

export function serviceRequestCopy() {
    return {
        selectedRows: [],
        copyStatus: '',
        copySucceeded: false,
        copyToastTimeout: null,
        copyQueue: Promise.resolve(),
        selectAll() {
            this.selectedRows = Array.from(this.$root.querySelectorAll('[data-copy-row]')).map((row) => row.dataset.copyRow);
            return this.copySelected();
        },
        clearSelection() {
            this.selectedRows = [];
            this.copyStatus = '';
        },
        async copySelected() {
            const rows = Array.from(this.$root.querySelectorAll('[data-copy-row]')).map((row) => ({
                id: row.dataset.copyRow,
                inputs: Array.from(row.querySelectorAll('[data-copy-value]'), (field) => field.dataset.copyValue),
            }));
            const text = formatSelectedRows(rows, this.selectedRows);
            this.copyStatus = '';
            if (text === '') {
                return;
            }
            this.copyQueue = this.copyQueue.catch(() => {}).then(async () => {
                const copied = await copyText(text, this.$root);
                if (copied) {
                    this.copySucceeded = true;
                    clearTimeout(this.copyToastTimeout);
                    this.copyToastTimeout = setTimeout(() => {
                        this.copySucceeded = false;
                    }, 4000);
                } else if (this.selectedRows.length > 0) {
                    this.copyStatus = 'Copy failed. Use Copy selected inputs to try again.';
                }
            });
            return this.copyQueue;
        },
    };
}
