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

Alpine.plugin(persist);
Alpine.plugin(collapse);
window.Alpine = Alpine;
Alpine.start();
