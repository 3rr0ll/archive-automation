// resources/js/components/cloudflare-worker-full-alert.js

import api from '../services/api-client.js';

export function cloudflareWorkerFullAlert(initialStatus = null) {
    return {
        status: initialStatus && typeof initialStatus === 'object' ? initialStatus : { is_full: false, full_zones: [] },
        dismissedKey: null,
        pollTimer: null,

        init() {
            this.pollTimer = setInterval(() => this.fetchStatus(), 60000);
        },

        destroy() {
            if (this.pollTimer) {
                clearInterval(this.pollTimer);
            }
        },

        async fetchStatus() {
            try {
                const data = await api.get('/cloudflare/worker-routes/alert');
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

        currentAlertKey() {
            const zones = this.fullZones;
            if (!this.status?.is_full || zones.length === 0) {
                return '';
            }
            return zones.map((z) => `${z.zone_id}:${z.route_count}`).join('|');
        },

        dismiss() {
            this.dismissedKey = this.currentAlertKey();
        },

        get fullZones() {
            return Array.isArray(this.status?.full_zones) ? this.status.full_zones : [];
        },

        get isVisible() {
            if (!this.status?.is_full || this.fullZones.length === 0) {
                return false;
            }
            return this.currentAlertKey() !== this.dismissedKey;
        },

        get label() {
            return this.fullZones.length > 1
                ? `Cloudflare Worker Routes Full (${this.fullZones.length})`
                : 'Cloudflare Worker Routes Full';
        },
    };
}
