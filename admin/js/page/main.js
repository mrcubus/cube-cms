// Einstieg für jede Seite des Backends: alles, was überall vorkommt, danach die Bausteine der Seite (js/cb)
//
// Jede Datei in js/page kümmert sich um ein Thema. Sie hängt sich ans Dokument, damit auch nachgeladenes HTML funktioniert.
// leave.js steht zuletzt: Es verlässt die Seite nur, wenn kein anderer Handler den Klick schon übernommen hat.

import 'page/session';
import 'page/client';
import 'page/nav';
import 'page/menus';
import 'page/modal';
import 'page/frame';
import 'page/tree';
import 'page/tabs';
import 'page/paragraphs';
import 'page/submit';
import 'page/current';
import 'page/leave';
import 'cb/start';
