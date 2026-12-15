import $ from './jquery-init';
import axios from 'axios';
import 'popper.js';
import 'bootstrap';
import 'bootstrap-select';
import 'bootstrap4-toggle';
import 'bootstrap-datepicker';

// Locale ohne separates Locale-File (das freies jQuery erwartet)
if ($.fn.datepicker && !$.fn.datepicker.dates.de) {
    $.fn.datepicker.dates.de = {
        days: ['Sonntag', 'Montag', 'Dienstag', 'Mittwoch', 'Donnerstag', 'Freitag', 'Samstag'],
        daysShort: ['Son', 'Mon', 'Die', 'Mit', 'Don', 'Fre', 'Sam'],
        daysMin: ['So', 'Mo', 'Di', 'Mi', 'Do', 'Fr', 'Sa'],
        months: ['Januar', 'Februar', 'März', 'April', 'Mai', 'Juni', 'Juli', 'August', 'September', 'Oktober', 'November', 'Dezember'],
        monthsShort: ['Jan', 'Feb', 'Mär', 'Apr', 'Mai', 'Jun', 'Jul', 'Aug', 'Sep', 'Okt', 'Nov', 'Dez'],
        today: 'Heute',
        monthsTitle: 'Monate',
        clear: 'Löschen',
        weekStart: 1,
        format: 'dd.mm.yyyy',
    };
}

window.axios = axios;
window.axios.defaults.headers.common['X-Requested-With'] = 'XMLHttpRequest';

const token = document.head.querySelector('meta[name="csrf-token"]');
if (token) {
    window.axios.defaults.headers.common['X-CSRF-TOKEN'] = token.content;
}
