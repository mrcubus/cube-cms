<?php

/* Tastenkürzel (js/cb/shortcut.js) */

// Bei Druck auf <key> zu <url> wechseln, nicht beim Tippen und nicht, solange ein Dialog offen ist – Escape schließt dann nur
// den Dialog. Escape fragt bei ungespeicherten Änderungen im Formular vorher nach, siehe js/page/leave.js.
function cbShortcut(
    string $key,
    string $url
): string
{
    // Nach einem fehlgeschlagenen Speichern stehen die Eingaben nur noch im Formular und gelten immer als ungespeichert
    $unsaved = strtolower($key) === 'escape' ? ['unsaved' => isset($_POST['submitForm'])] : [];

    return cbShortcutElement(['key' => strtolower($key), 'url' => $url] + $unsaved);
}

// Bei Druck auf <key> das Formular <formId> abschicken (z.B. Auschecken; gleiche Ausnahmen wie cbShortcut)
function cbShortcutSubmit(
    string $key,
    string $formId
): string
{
    return cbShortcutElement(['key' => strtolower($key), 'form' => $formId]);
}

// Strg+S (Mac: Cmd+S) schickt das Formular <formId> ab, auch aus Eingabefeldern und dem Code-Editor heraus
function cbShortcutSave(
    string $formId
): string
{
    return cbShortcutElement(['save' => $formId]);
}

// Unsichtbares Element, das nur den Baustein trägt
function cbShortcutElement(
    array $options   # Angaben für js/cb/shortcut.js
): string
{
    return '                    <span'. cbPart('shortcut', $options) .' hidden></span>'."\n";
}

?>