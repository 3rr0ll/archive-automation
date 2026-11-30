// resources/js/components/server-down-alert.js

import api from '../services/api-client.js';

export function serverDownAlert(initialDownServers = []) {
    return {
        downServers: Array.isArray(initialDownServers) ? initialDownServers : [],
        dismissedKey: null,
        pollTimer: null,
        onResize: null,

        init() {
            this.$nextTick(() => this.syncHeight());
            this.$watch('downServers', () => this.$nextTick(() => this.syncHeight()));
            this.$watch('dismissedKey', () => this.$nextTick(() => this.syncHeight()));

            this.onResize = () => this.syncHeight();
            window.addEventListener('resize', this.onResize);

            this.pollTimer = setInterval(() => this.fetchAlerts(), 300000);
        },

        destroy() {
            if (this.pollTimer) {
                clearInterval(this.pollTimer);
            }
            if (this.onResize) {
                window.removeEventListener('resize', this.onResize);
            }
            document.documentElement.style.setProperty('--server-alert-height', '0px');
        },

        syncHeight() {
            const height = this.isVisible ? this.$el.offsetHeight : 0;
            document.documentElement.style.setProperty('--server-alert-height', `${height}px`);
        },

        async fetchAlerts() {
            try {
                const data = await api.get('/servers/health-alerts');
                this.downServers = Array.isArray(data?.down_servers) ? data.down_servers : [];

                const currentKey = this.currentAlertKey();
                if (currentKey && currentKey !== this.dismissedKey) {
                    this.dismissedKey = null;
                }
            } catch (e) {
                // Silent fail on network hiccup
            }
        },

        currentAlertKey() {
            return this.downServers.map((s) => `${s.server_id}:${s.down_status}`).join('|');
        },

        dismiss() {
            this.dismissedKey = this.currentAlertKey();
        },

        get isVisible() {
            if (this.downServers.length === 0) {
                return false;
            }
            return this.currentAlertKey() !== this.dismissedKey;
        },

        get label() {
            return this.downServers.length > 1
                ? `Servers Down (${this.downServers.length}):`
                : 'Server Down:';
        },
    };
}
