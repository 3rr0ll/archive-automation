// resources/js/components/dashboard-overview.js

import { fetchCurrentUser } from '../services/auth-service.js';
import {
    fetchDeployments,
    createDeployment,
    deleteDeployment,
    bulkDeleteDeployments,
    uploadArchiveInChunks,
} from '../services/deployment-service.js';
import { getServers } from '../services/server-service.js';

export function dashboardOverview(
    initialDeployments = [],
    initialServers = [],
    maxArchiveUploadBytes = 3 * 1024 * 1024 * 1024,
    archiveChunkBytes = 1024 * 1024,
    initialTotal = 0,
    initialQueue = [],
    initialFailed = []
) {
    const hasInitialData = (Array.isArray(initialDeployments) && initialDeployments.length > 0) || 
                           (Array.isArray(initialServers) && initialServers.length > 0) ||
                           initialTotal > 0;

    return {
        userName: '',
        isLoading: false,
        isSearching: false,
        isFetchingDeployments: false,
        isSubmitting: false,
        uploadProgress: 0,
        maxArchiveUploadBytes,
        archiveChunkBytes,
        showModal: false,
        searchQuery: '',
        selectedDeploymentIds: [],

        // Data arrays initialized with server-provided cached data
        deployments: Array.isArray(initialDeployments) ? initialDeployments : [],
        queueItems: Array.isArray(initialQueue) ? initialQueue : [],
        failedDeployments: Array.isArray(initialFailed) ? initialFailed : [],
        totalDeploymentsCount: Number(initialTotal) || (Array.isArray(initialDeployments) ? initialDeployments.length : 0),
        servers: Array.isArray(initialServers) ? initialServers.filter(s => Boolean(s.is_active)) : [],

        // Pagination state (server-driven)
        deploymentTypeFilter: '',
        hasSubfoldersFilter: false,
        sortBy: 'newest',
        currentPage: 1,
        perPage: 20,
        totalPages: Math.max(1, Math.ceil((Number(initialTotal) || 0) / 20)),

        // Drawer Form state
        form: {
            domain: '',
            server_id: '',
            version: 'non-www',
            source_type: 'url',
            archive_url: '',
            archiveFile: null,
            historical_ips: '',
        },
        serverDropdownOpen: false,
        get selectedServer() {
            if (!this.form.server_id && this.servers.length > 0) {
                this.form.server_id = this.servers[0].server_id;
            }
            return this.servers.find(s => String(s.server_id) === String(this.form.server_id)) || null;
        },
        errors: {},

        // Polling timer
        pollInterval: null,

        async init() {
            if (this.servers.length > 0 && !this.form.server_id) {
                this.form.server_id = this.servers[0].server_id;
            }
            try {
                fetchCurrentUser()
                    .then(user => {
                        if (user) {
                            this.userName = user.name || 'User';
                        }
                    })
                    .catch(() => { });

                // If no initial data was passed, load asynchronously and show loader
                if (!hasInitialData) {
                    await Promise.allSettled([
                        this.loadServers(),
                        this.fetchPageDeployments(1),
                        this.pollActiveQueue(),
                    ]);
                } else {
                    // Refresh servers in the background to ensure fresh state
                    this.loadServers().catch(() => { });
                }

                if (!this.form.server_id && this.servers.length > 0) {
                    this.form.server_id = this.servers[0].server_id;
                }
            } catch (error) {
                console.error('Failed to initialize dashboard:', error);
            }

            // Watch search query and deployment type filter to fetch from server
            this.$watch('searchQuery', () => {
                this.currentPage = 1;
                this.fetchPageDeployments(1, true);
            });
            this.$watch('deploymentTypeFilter', () => {
                this.currentPage = 1;
                this.fetchPageDeployments(1, true);
            });
            this.$watch('hasSubfoldersFilter', () => {
                this.currentPage = 1;
                this.fetchPageDeployments(1, true);
            });
            this.$watch('sortBy', () => {
                this.currentPage = 1;
                this.fetchPageDeployments(1, true);
            });

            // Periodically refresh active queue from /api every 5 seconds
            this.pollInterval = setInterval(() => {
                this.pollActiveQueue().catch(() => { });
            }, 5000);
        },

        destroy() {
            if (this.pollInterval) {
                clearInterval(this.pollInterval);
            }
        },

        async loadServers(forceRefresh = false) {
            try {
                const res = await getServers(forceRefresh);
                const list = res.data || res || [];
                if (Array.isArray(list)) {
                    this.servers = list.filter(s => Boolean(s.is_active));
                    const selectedServerStillActive = this.servers.some(
                        s => String(s.server_id) === String(this.form.server_id)
                    );
                    if (!selectedServerStillActive) {
                        this.form.server_id = this.servers.length > 0
                            ? this.servers[0].server_id
                            : '';
                    }
                }
            } catch (err) {
                console.warn('Could not load servers from /api:', err);
            }
        },

        // Poll only active queue items (pending, processing) and failed items
        async pollActiveQueue() {
            try {
                const res = await fetchDeployments(true, {
                    status: 'pending,processing',
                    per_page: 50,
                });
                const active = Array.isArray(res?.data) ? res.data : (Array.isArray(res) ? res : []);
                
                // Check if queue transition occurred (an item completed or failed)
                const previousQueueCount = this.queueItems.length;
                this.queueItems = active.sort((a, b) => {
                    if (a.status === 'processing' && b.status !== 'processing') return -1;
                    if (b.status === 'processing' && a.status !== 'processing') return 1;
                    return new Date(a.created_at || 0).getTime() - new Date(b.created_at || 0).getTime();
                });

                // If items in queue decreased or finished, reload current page and failed items to sync
                if (previousQueueCount > 0 && active.length < previousQueueCount) {
                    this.fetchPageDeployments(this.currentPage, false);
                    this.refreshFailedDeployments();
                }
            } catch (err) {
                console.warn('Could not poll active queue:', err);
            }
        },

        async refreshFailedDeployments() {
            try {
                const res = await fetchDeployments(true, {
                    status: 'failed',
                    per_page: 30,
                });
                this.failedDeployments = Array.isArray(res?.data) ? res.data : (Array.isArray(res) ? res : []);
            } catch (err) {
                console.warn('Could not refresh failed deployments:', err);
            }
        },

        // Fetch paginated deployments from server with search and status=completed
        async fetchPageDeployments(page = 1, isSearch = false) {
            if (isSearch) this.isSearching = true;
            this.isFetchingDeployments = true;

            try {
                const params = {
                    status: 'completed',
                    page,
                    per_page: this.perPage,
                };
                if (this.searchQuery && this.searchQuery.trim() !== '') {
                    params.search = this.searchQuery.trim();
                }
                if (this.deploymentTypeFilter) {
                    params.deployment_type = this.deploymentTypeFilter;
                }
                if (this.hasSubfoldersFilter) {
                    params.has_subfolders = 1;
                }
                const sortMap = {
                    newest: { sort_by: 'created_at', sort_direction: 'desc' },
                    oldest: { sort_by: 'created_at', sort_direction: 'asc' },
                    domain_asc: { sort_by: 'domain', sort_direction: 'asc' },
                    domain_desc: { sort_by: 'domain', sort_direction: 'desc' },
                };
                const selectedSort = sortMap[this.sortBy] || sortMap.newest;
                params.sort_by = selectedSort.sort_by;
                params.sort_direction = selectedSort.sort_direction;

                const res = await fetchDeployments(true, params);
                const items = Array.isArray(res?.data) ? res.data : (Array.isArray(res) ? res : []);
                this.deployments = items;
                this.currentPage = page;

                if (res?.meta) {
                    this.totalDeploymentsCount = res.meta.total ?? items.length;
                    this.totalPages = res.meta.last_page ?? (Math.ceil(this.totalDeploymentsCount / this.perPage) || 1);
                } else {
                    this.totalDeploymentsCount = items.length;
                    this.totalPages = Math.ceil(this.totalDeploymentsCount / this.perPage) || 1;
                }
            } catch (err) {
                console.warn('Could not load deployments from /api:', err);
            } finally {
                this.isFetchingDeployments = false;
                if (isSearch) this.isSearching = false;
            }
        },

        // Backward-compatible alias for manual refreshes
        async loadDeployments(showSpinner = false, forceRefresh = false) {
            await Promise.allSettled([
                this.fetchPageDeployments(this.currentPage, false),
                this.pollActiveQueue(),
            ]);
        },

        // Active deployment: Currently processing deployment first, otherwise earliest pending in queue
        get activeQueueDeployment() {
            return this.queueItems.find(d => d.status === 'processing') || this.queueItems[0] || null;
        },

        // Deployments to display in the main list/grid
        get displayedDeployments() {
            const list = [...this.deployments];
            const active = this.activeQueueDeployment;

            if (active && this.currentPage === 1) {
                const query = (this.searchQuery || '').toLowerCase().trim();
                const matchesSearch = query === '' ||
                    (active.domain && active.domain.toLowerCase().includes(query)) ||
                    (active.server?.name && active.server.name.toLowerCase().includes(query)) ||
                    (active.current_step && active.current_step.toLowerCase().includes(query));

                if (matchesSearch && !list.some(d => d.id === active.id)) {
                    list.unshift(active);
                }
            }

            return list;
        },

        get visiblePages() {
            const total = this.totalPages;
            const current = Math.min(Math.max(1, this.currentPage), total);
            const delta = 1;
            const pages = [];

            for (let i = 1; i <= total; i++) {
                if (i === 1 || i === total || (i >= current - delta && i <= current + delta)) {
                    pages.push(i);
                } else if (pages[pages.length - 1] !== '...') {
                    pages.push('...');
                }
            }

            return pages;
        },

        get paginationFrom() {
            if (this.totalDeploymentsCount === 0) return 0;
            return (Math.min(this.currentPage, this.totalPages) - 1) * this.perPage + 1;
        },

        get paginationTo() {
            return Math.min(Math.min(this.currentPage, this.totalPages) * this.perPage, this.totalDeploymentsCount);
        },

        changePerPage(val) {
            this.perPage = val;
            this.currentPage = 1;
            this.fetchPageDeployments(1);
        },

        goToPage(page) {
            if (page >= 1 && page <= this.totalPages && page !== this.currentPage) {
                this.fetchPageDeployments(page);
            }
        },

        nextPage() {
            if (this.currentPage < this.totalPages) {
                this.fetchPageDeployments(this.currentPage + 1);
            }
        },

        prevPage() {
            if (this.currentPage > 1) {
                this.fetchPageDeployments(this.currentPage - 1);
            }
        },

        get selectableDeployments() {
            return this.displayedDeployments.filter(item => item.status !== 'processing');
        },

        get allVisibleDeploymentsSelected() {
            return this.selectableDeployments.length > 0
                && this.selectableDeployments.every(item => this.selectedDeploymentIds.includes(item.id));
        },

        toggleDeploymentSelection(id) {
            this.selectedDeploymentIds = this.selectedDeploymentIds.includes(id)
                ? this.selectedDeploymentIds.filter(selectedId => selectedId !== id)
                : [...this.selectedDeploymentIds, id];
        },

        toggleVisibleDeploymentSelection() {
            const visibleIds = this.selectableDeployments.map(item => item.id);
            if (this.allVisibleDeploymentsSelected) {
                this.selectedDeploymentIds = this.selectedDeploymentIds.filter(id => !visibleIds.includes(id));
                return;
            }
            this.selectedDeploymentIds = [...new Set([...this.selectedDeploymentIds, ...visibleIds])];
        },

        deleteDeploymentPrompt(item) {
            if (item.status === 'processing') {
                window.toast?.warning('Cancel this deployment before deleting it.');
                return;
            }

            window.confirmModal?.show({
                title: 'Delete Deployment and RunCloud App',
                message: 'This permanently deletes the RunCloud web application, its server files, and the local deployment record. This cannot be undone.',
                key: item.domain,
                metaLabel: 'Domain',
                confirmText: 'Delete Everywhere',
                type: 'danger',
                onConfirm: async () => {
                    try {
                        await deleteDeployment(item.hash || item.id);
                        this.deployments = this.deployments.filter(deployment => deployment.id !== item.id);
                        this.selectedDeploymentIds = this.selectedDeploymentIds.filter(id => id !== item.id);
                        window.toast?.success('Deployment and RunCloud web application deleted.');
                    } catch (error) {
                        window.toast?.error(error.message || 'Failed to delete deployment.');
                        throw error;
                    }
                },
            });
        },

        deleteSelectedDeploymentsPrompt() {
            const ids = [...this.selectedDeploymentIds];
            if (ids.length === 0) return;

            window.confirmModal?.show({
                title: 'Bulk Delete Deployments',
                message: `This permanently deletes ${ids.length} RunCloud web application(s), their server files, and local deployment records. This cannot be undone.`,
                key: `${ids.length} selected deployment(s)`,
                metaLabel: 'Selection',
                confirmText: 'Delete All Everywhere',
                type: 'danger',
                onConfirm: async () => {
                    try {
                        const response = await bulkDeleteDeployments(ids);
                        const processedIds = response?.data?.processed_ids || [];
                        const skipped = response?.data?.skipped || [];
                        this.deployments = this.deployments.filter(item => !processedIds.includes(item.id));
                        this.selectedDeploymentIds = this.selectedDeploymentIds.filter(id => !processedIds.includes(id));

                        if (skipped.length > 0) {
                            window.toast?.warning(`${processedIds.length} deleted; ${skipped.length} could not be deleted.`);
                        } else {
                            window.toast?.success(`${processedIds.length} deployment(s) deleted everywhere.`);
                        }
                    } catch (error) {
                        window.toast?.error(error.message || 'Bulk deletion failed.');
                        throw error;
                    }
                },
            });
        },

        isItemActive(item) {
            return item.status === 'pending' || item.status === 'processing';
        },

        // Calculate progress % based on current_step
        getDeploymentProgress(deployment) {
            if (deployment.status === 'completed') return 100;
            if (deployment.status === 'failed') return 100;

            const step = deployment.current_step || '';
            const isRedirect = deployment.deployment_type === 'redirect' || deployment.archive_source === 'redirect';
            if (isRedirect) {
                switch (step) {
                    case 'configuring_cloudflare_workers':
                        return 45;
                    case 'registering_search_console':
                    case 'submitting_to_google_search_console':
                        return 85;
                    default:
                        return deployment.status === 'processing' ? 30 : 10;
                }
            }

            switch (step) {
                case 'downloading_archive':
                case 'preparing_archive':
                    return 25;
                case 'provisioning_web_app':
                    return 50;
                case 'uploading_and_extracting_archive':
                    return 75;
                case 'configuring_cloudflare_workers':
                    return 90;
                case 'registering_search_console':
                case 'submitting_to_google_search_console':
                    return 95;
                default:
                    return deployment.status === 'processing' ? 40 : 10;
            }
        },

        // Format step label
        getStepLabel(step) {
            if (!step) return 'In Queue';
            const labels = {
                'downloading_archive': 'Downloading Archive',
                'preparing_archive': 'Preparing Archive',
                'provisioning_web_app': 'Creating WebApp',
                'uploading_and_extracting_archive': 'Uploading Files',
                'configuring_cloudflare_workers': 'Configuring Cloudflare',
                'registering_search_console': 'Registering with Google Search Console',
                'submitting_to_google_search_console': 'GSC Submission',
                'completed': 'Done',
                'failed': 'Failed',
                'frozen': 'Frozen',
            };
            return labels[step] || step.replace(/_/g, ' ');
        },

        // Format domain title without TLD (.com, .net, etc.)
        formatDomainName(domain) {
            if (!domain) return '';
            // Remove protocol and trailing slashes if present
            let cleaned = domain.replace(/^https?:\/\//i, '').replace(/\/.*$/, '');
            // Strip the TLD (e.g. .com, .co.uk, .org, .net, etc.)
            const parts = cleaned.split('.');
            if (parts.length > 1) {
                // If it's a domain like foo.com or foo.co.uk
                // If the first part is 'www', discard it or handle
                if (parts[0].toLowerCase() === 'www' && parts.length > 2) {
                    return parts[1];
                }
                return parts[0];
            }
            return cleaned;
        },

        // Format relative or date string
        formatDate(dateString) {
            if (!dateString) return 'Just now';
            const date = new Date(dateString);
            if (isNaN(date.getTime())) return 'Just now';

            const now = new Date();
            const diffMs = now - date;
            const diffMins = Math.floor(diffMs / 60000);
            const diffHours = Math.floor(diffMins / 60);
            const diffDays = Math.floor(diffHours / 24);

            if (diffMins < 1) return 'Just now';
            if (diffMins < 60) return `${diffMins}m ago`;
            if (diffHours < 24) return `${diffHours}h ago`;
            if (diffDays < 7) return `${diffDays}d ago`;

            return date.toLocaleDateString('en-US', { month: 'short', day: 'numeric' });
        },

        // Drawer Controls
        async openModal() {
            this.showModal = true;
            this.serverDropdownOpen = false;
            this.errors = {};
            await this.loadServers(true);
            const defaultServerId = (this.form.server_id && this.servers.some(s => String(s.server_id) === String(this.form.server_id)))
                ? this.form.server_id
                : (this.servers.length > 0 ? this.servers[0].server_id : '');

            this.form = {
                domain: '',
                server_id: defaultServerId,
                version: 'non-www',
                source_type: 'url',
                archive_url: '',
                archiveFile: null,
                historical_ips: '',
            };
        },

        closeModal() {
            this.showModal = false;
            this.serverDropdownOpen = false;
            this.errors = {};
        },

        handleFileUpload(event) {
            const file = event.target.files?.[0];
            if (file) {
                if (file.size > this.maxArchiveUploadBytes) {
                    this.form.archiveFile = null;
                    event.target.value = '';
                    this.errors = { archive: ['The ZIP archive must not exceed 3 GB.'] };
                    return;
                }
                this.errors = { ...this.errors, archive: undefined };
                this.form.archiveFile = file;
            }
        },

        async submitDeployment() {
            if (this.isSubmitting) return;

            console.log('[submitDeployment] Starting submission with form data:', JSON.parse(JSON.stringify(this.form)));
            this.isSubmitting = true;
            this.uploadProgress = 0;
            this.errors = {};

            if (!this.form.domain || !this.form.domain.trim()) {
                console.warn('[submitDeployment] Validation failed: domain is required');
                this.errors = { domain: ['Domain is required.'] };
                this.isSubmitting = false;
                return;
            }

            if (!this.form.server_id) {
                console.warn('[submitDeployment] Validation failed: server_id is empty');
                this.errors = { server_id: ['Please choose an active server.'] };
                this.isSubmitting = false;
                return;
            }

            if (this.form.source_type === 'upload' && !this.form.archiveFile) {
                this.errors = { archive: ['Please choose a ZIP archive.'] };
                this.isSubmitting = false;
                return;
            }

            if (this.form.archiveFile?.size > this.maxArchiveUploadBytes) {
                this.errors = { archive: ['The ZIP archive must not exceed 3 GB.'] };
                this.isSubmitting = false;
                return;
            }

            try {
                let payload;
                if (this.form.source_type === 'upload' && this.form.archiveFile) {
                    const uploadToken = await uploadArchiveInChunks(
                        this.form.archiveFile,
                        progress => { this.uploadProgress = progress; },
                        this.archiveChunkBytes,
                    );
                    payload = {
                        domain: this.form.domain.trim(),
                        server_id: parseInt(this.form.server_id, 10),
                        version: this.form.version,
                        archive_upload_token: uploadToken,
                    };
                    if (this.form.historical_ips && this.form.historical_ips.trim()) {
                        payload.historical_ips = this.form.historical_ips.trim();
                    }
                } else {
                    payload = {
                        domain: this.form.domain.trim(),
                        server_id: parseInt(this.form.server_id, 10),
                        version: this.form.version,
                    };
                    if (this.form.historical_ips && this.form.historical_ips.trim()) {
                        payload.historical_ips = this.form.historical_ips.trim();
                    }
                    if (this.form.archive_url && this.form.archive_url.trim()) {
                        payload.archive_url = this.form.archive_url.trim();
                    }
                }

                console.log('[submitDeployment] Sending POST /api/deployments payload:', payload);
                const response = await createDeployment(payload);
                console.log('[submitDeployment] Received response:', response);

                // Add newly created deployment to queue items
                const created = response.data || response;
                if (created && created.id) {
                    // Enrich server relationship if missing
                    if (!created.server && this.form.server_id) {
                        const matchingServer = this.servers.find(s => s.server_id == this.form.server_id);
                        if (matchingServer) {
                            created.server = matchingServer;
                        }
                    }
                    this.queueItems.unshift(created);
                } else {
                    await this.pollActiveQueue();
                }

                this.closeModal();
                window.toast?.success('Deployment started successfully.');
            } catch (error) {
                console.error('Deployment error:', error);
                if (error.status === 422 && error.errors) {
                    this.errors = error.errors;
                } else {
                    this.errors = { general: error.message || 'Failed to trigger deployment.' };
                }
                window.toast?.error(error.message || 'Failed to start deployment.');
            } finally {
                this.isSubmitting = false;
                this.uploadProgress = 0;
            }
        }
    };
}
