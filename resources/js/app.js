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

Alpine.plugin(persist);
Alpine.plugin(collapse);
window.Alpine = Alpine;
Alpine.start();
