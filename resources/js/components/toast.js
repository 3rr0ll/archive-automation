// resources/js/components/toast.js

export function toastManager(initialToasts = []) {
    return {
        toasts: [],

        init() {
            window.toast = {
                show: (message, type = 'success', duration = 3000) => this.add(message, type, duration),
                success: (message, duration = 3000) => this.add(message, 'success', duration),
                error: (message, duration = 4000) => this.add(message, 'error', duration),
                info: (message, duration = 3000) => this.add(message, 'info', duration),
                warning: (message, duration = 3500) => this.add(message, 'warning', duration),
            };

            window.addEventListener('toast', (e) => {
                const detail = e.detail || {};
                this.add(
                    detail.message || (typeof detail === 'string' ? detail : ''),
                    detail.type || 'success',
                    detail.duration || 3000
                );
            });

            if (Array.isArray(initialToasts)) {
                initialToasts.forEach((item) => {
                    if (item?.message) {
                        this.add(item.message, item.type || 'success', item.duration || 3000);
                    }
                });
            }
        },

        add(message, type = 'success', duration = 3000) {
            if (!message) return;
            const id = Date.now() + Math.random().toString(36).substring(2, 9);
            const toast = { id, message, type };
            this.toasts.push(toast);

            if (duration > 0) {
                setTimeout(() => {
                    this.remove(id);
                }, duration);
            }
        },

        remove(id) {
            this.toasts = this.toasts.filter((t) => t.id !== id);
        },
    };
}
