// resources/js/components/gsc-property-full-alert.js

import api from '../services/api-client.js';

export function gscPropertyFullAlert(initialStatus = null) {
    return {
        status: initialStatus && typeof initialStatus === 'object' ? initialStatus : { is_full: false },
        dismissedKey: null,
        isChecking: false,
        pollTimer: null,
        onResize: null,
        onStatusUpdated: null,

        init() {
            this.$nextTick(() => this.syncHeight());
            this.$watch('status', () => this.$nextTick(() => this.syncHeight()));
            this.$watch('dismissedKey', () => this.$nextTick(() => this.syncHeight()));

            this.onResize = () => this.syncHeight();
            window.addEventListener('resize', this.onResize);

            this.onStatusUpdated = () => this.fetchStatus();
            window.addEventListener('gsc-property-status-updated', this.onStatusUpdated);

            if (!this.status?.checked_at) {
                this.fetchStatus();
            }

            this.pollTimer = setInterval(() => this.fetchStatus(), 60000);
        },

        destroy() {
            if (this.pollTimer) {
                clearInterval(this.pollTimer);
            }
            if (this.onResize) {
                window.removeEventListener('resize', this.onResize);
            }
            if (this.onStatusUpdated) {
                window.removeEventListener('gsc-property-status-updated', this.onStatusUpdated);
            }
            this.syncHeight();
        },

        syncHeight() {
            document.documentElement.style.setProperty('--server-alert-height', '0px');
        },

        async fetchStatus() {
            try {
                const data = await api.get('/google-search-console/property-alert');
                if (data && typeof data === 'object') {
                    this.status = data;

                    const currentKey = this.currentAlertKey();
                    if (currentKey && currentKey !== this.dismissedKey) {
                        this.dismissedKey = null;
                    }
                }
            } catch (e) {
                // Silent fail on network hiccup
            }
        },

        async recheck() {
            if (this.isChecking) {
                return;
            }
            this.isChecking = true;
            try {
                const data = await api.post('/google-search-console/property-alert/refresh');
                if (data && typeof data === 'object') {
                    this.status = data;
                    if (!data.is_full) {
                        this.dismissedKey = null;
                        window.toast?.success('GSC property count refreshed — account has available space.');
                    } else {
                        window.toast?.warning(`GSC account is still full (${data.property_count}/${data.property_limit}).`);
                    }
                }
            } catch (e) {
                window.toast?.error('Failed to refresh GSC property count.');
            } finally {
                this.isChecking = false;
            }
        },

        currentAlertKey() {
            if (!this.status?.is_full) {
                return '';
            }
            return `${this.status.account_id ?? 'active'}:${this.status.property_count ?? 0}`;
        },

        dismiss() {
            this.dismissedKey = this.currentAlertKey();
        },

        get isVisible() {
            if (!this.status?.is_full) {
                return false;
            }
            return this.currentAlertKey() !== this.dismissedKey;
        },

        get accountLabel() {
            return this.status?.account_email || this.status?.account_name || 'Active GSC Account';
        },
    };
}
