import './bootstrap';
import './realtime';
import Alpine from 'alpinejs';
import './form-validation.js';
import persist from '@alpinejs/persist';
import collapse from '@alpinejs/collapse';
import { addCollection } from 'iconify-icon';
import solarIcons from '@iconify-json/solar/icons.json';
import * as XLSX from 'xlsx';

addCollection(solarIcons);
window.XLSX = XLSX;

window.portalLearnerSearch = (rows) => ({
    term: '',
    open: false,
    get results() {
        const query = this.term.trim().toLocaleLowerCase();
        if (query.length < 2) return [];

        return (rows || []).filter((row) => [row.name, row.student_no, row.lrn, row.level_label, row.grade_level, row.level]
            .some((value) => String(value || '').toLocaleLowerCase().includes(query)))
            .slice(0, 8);
    },
    select(row) {
        this.$dispatch('portal-learner-search', { id: row.id });
        this.term = '';
        this.open = false;
    },
});

window.documentOfficeInboxData = (element) => {
    const url = element.dataset.url;
    const badgeUrl = element.dataset.badgeUrl;
    const topic = element.dataset.topic;
    const forceClearReasons = JSON.parse(element.dataset.reasons || '[]');
    const guidance = element.dataset.department === 'guidance';

    return {
        department: element.dataset.department,
        forceClearReasons,
        inbox: { rows: [], count: 0, waiting_count: 0, due_soon_count: 0, overdue_count: 0 },
        loading: false,
        loaded: false,
        failed: false,
        busy: false,
        error: '',
        actionModal: { open: false, row: null, action: '', reason: '', overrideCode: '', fieldError: '', error: '' },
        get actionMinimum() {
            return this.inbox.reason_min_lengths?.[this.actionModal.action] || 1;
        },
        get actionCanSubmit() {
            return this.actionModal.reason.trim().length >= this.actionMinimum && !this.busy;
        },
        get actionTitle() {
            return {
                hold: 'Place request on hold',
                withdraw: 'Withdraw sign-off',
                override: 'Record authorised exception',
            }[this.actionModal.action] || 'Document request action';
        },
        get actionSubmitLabel() {
            return {
                hold: 'Place on hold',
                withdraw: 'Withdraw sign-off',
                override: 'Sign with exception',
            }[this.actionModal.action] || 'Submit';
        },
        init() {
            this.$watch('screen', (screen) => {
                if (screen === 'document-requests' && !this.loaded) this.load();
            });
            if (window.MMSCRealtime) {
                window.MMSCRealtime.sync.register(topic, () => this.loaded ? this.load() : this.refreshBadge());
            }
        },
        async refreshBadge() {
            try {
                const response = await fetch(badgeUrl, { headers: { Accept: 'application/json' } });
                if (!response.ok) return;
                const result = await response.json();
                window.dispatchEvent(new CustomEvent('document-request-badge-updated', {
                    detail: result.summary,
                }));
            } catch (error) {
                console.warn('Document-request badge refresh failed.', error);
            }
        },
        async load() {
            this.loading = true;
            this.failed = false;
            this.error = '';
            try {
                const response = await fetch(url, { headers: { Accept: 'application/json' } });
                if (!response.ok) throw new Error('The office inbox could not be loaded.');
                this.inbox = await response.json();
                this.loaded = true;
                window.dispatchEvent(new CustomEvent('document-request-badge-updated', {
                    detail: {
                        count: this.inbox.count,
                        waiting: this.inbox.waiting_count,
                        due_soon: this.inbox.due_soon_count,
                        overdue: this.inbox.overdue_count,
                    },
                }));
            } catch (error) {
                this.failed = true;
                this.error = error.message || 'The office inbox could not be loaded.';
            } finally {
                this.loading = false;
            }
        },
        async act(row, action, body) {
            this.busy = true;
            this.error = '';
            try {
                const token = document.querySelector('meta[name="csrf-token"]')?.content || '';
                const response = await fetch(`${url}/${row.id}/${action}`, {
                    method: 'POST',
                    headers: {
                        Accept: 'application/json',
                        'Content-Type': 'application/json',
                        'X-CSRF-TOKEN': token,
                    },
                    body: JSON.stringify(body),
                });
                const result = await response.json();
                if (!response.ok) {
                    const errors = result.errors || {};
                    this.actionModal.fieldError = errors.reason?.[0] || errors.override_reason?.[0] || '';
                    this.actionModal.error = result.message || Object.values(errors).flat().join(' ') || 'The action was not recorded.';
                    if (!this.actionModal.open) this.error = this.actionModal.error;
                    return false;
                }
                this.inbox = result.inbox;
                window.dispatchEvent(new CustomEvent('document-request-badge-updated', {
                    detail: {
                        count: this.inbox.count,
                        waiting: this.inbox.waiting_count,
                        due_soon: this.inbox.due_soon_count,
                        overdue: this.inbox.overdue_count,
                    },
                }));
                return true;
            } catch (error) {
                this.actionModal.error = error.message || 'The action was not recorded.';
                if (!this.actionModal.open) this.error = this.actionModal.error;
                return false;
            } finally {
                this.busy = false;
            }
        },
        openAction(row, action) {
            this.actionModal = {
                open: true,
                row,
                action,
                reason: '',
                overrideCode: forceClearReasons[0] || '',
                fieldError: '',
                error: '',
            };
        },
        closeAction() {
            if (!this.busy) this.actionModal.open = false;
        },
        async submitAction() {
            const { row, action, reason, overrideCode } = this.actionModal;
            if (!row || !this.actionCanSubmit) return;
            const body = action === 'override'
                ? { override_code: overrideCode, override_reason: reason.trim() }
                : { reason: reason.trim() };
            const succeeded = await this.act(row, action, body);
            if (succeeded) this.actionModal.open = false;
        },
        sign(row) {
            if (row.obligations.length) {
                if (row.awaiting_accounting || !forceClearReasons.length) {
                    this.error = row.awaiting_accounting
                        ? 'Awaiting Accounting — this office cannot settle a monetary obligation.'
                        : 'Resolve the outstanding obligation before signing.';
                    return;
                }
                this.openAction(row, 'override');
                return;
            }
            this.act(row, 'sign', {});
        },
        hold(row) {
            this.openAction(row, 'hold');
        },
        withdraw(row) {
            this.openAction(row, 'withdraw');
        },
    };
};

Alpine.plugin(persist);
Alpine.plugin(collapse);
window.Alpine = Alpine;
Alpine.start();
