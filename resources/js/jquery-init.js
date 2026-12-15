import $ from 'jquery';

// Eine Instanz für Bundle-Plugins und nachgeladene CDN-Skripte (DataTables)
window.$ = window.jQuery = $;

// document.ready zurückhalten, bis Page-Skripte (DataTables) geladen sind
$.holdReady(true);

export default $;
export { $ as jQuery };
