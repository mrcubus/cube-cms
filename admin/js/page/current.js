// Aktive Links sind nur farbig hervorgehoben (Klasse "a" bzw. "active"). Für Screenreader steht es dabei.

const links = '.nav-main li.active > a, .nav-sub .active > a.text, .page .quicklinks a.a, .page .pagination a.a, .page .card-footer-pagination a.a';

for( const link of document.querySelectorAll(links) ) {
    link.setAttribute('aria-current', link.closest('.nav-main, .nav-sub') ? 'page' : 'true');
}