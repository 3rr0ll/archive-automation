// resources/js/components/confirmation-modal.js

export function confirmationModal() {
    return {
        open: false,
        title: '',
        message: '',
        key: '',
        fields: [],
        confirmText: 'Delete',
        cancelText: 'Cancel',
        type: 'danger', // 'danger' | 'primary'
        isProcessing: false,
        progress: null, // { done, total, failed, label } while a long-running confirm reports progress
        onConfirm: null,
        onCancel: null,

        init() {
            window.confirmModal = this;
            window.addEventListener('open-confirm-modal', (e) => {
                this.show(e.detail);
            });
        },

        show(options = {}) {
            this.title = options.title || 'Delete Confirmation';
            this.message = options.message || 'Are you sure you want to proceed? You cannot undo this action.';
            this.key = options.key || '';

            // Handle dynamic fields: [{ label: 'Server Name', value: '...' }, ...]
            if (Array.isArray(options.fields) && options.fields.length > 0) {
                this.fields = options.fields;
            } else if (options.key) {
                this.fields = [{ label: options.metaLabel || 'Key', value: options.key }];
            } else {
                this.fields = [];
            }

            this.confirmText = options.confirmText || 'Delete';
            this.cancelText = options.cancelText || 'Cancel';
            this.type = options.type || 'danger';
            this.onConfirm = typeof options.onConfirm === 'function' ? options.onConfirm : null;
            this.onCancel = typeof options.onCancel === 'function' ? options.onCancel : null;
            this.isProcessing = false;
            this.progress = null;
            this.open = true;
        },

        setProgress(progress) {
            this.progress = progress ? { done: 0, total: 0, failed: 0, label: 'processed', ...progress } : null;
        },

        get progressPercent() {
            if (!this.progress || !this.progress.total) return 0;
            return Math.round(((this.progress.done + this.progress.failed) / this.progress.total) * 100);
        },

        close() {
            if (this.isProcessing) return;
            this.open = false;
            if (this.onCancel) {
                this.onCancel();
            }
        },

        async confirm() {
            if (this.onConfirm) {
                try {
                    this.isProcessing = true;
                    await this.onConfirm();
                    this.open = false;
                } catch (err) {
                    console.error(err);
                } finally {
                    this.isProcessing = false;
                }
            } else {
                this.open = false;
            }
        },
    };
}
