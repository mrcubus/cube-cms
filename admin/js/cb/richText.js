// CKEditor für ein <textarea>
// options: { text, small } text = $lang['content']['rte'], small = nur H3 und H4 und weniger Angaben zu Links (Hilfetexte)

import {
    ClassicEditor, AccessibilityHelp, AutoLink, Autosave, BalloonToolbar, BlockQuote, Bold, Code, CodeBlock, Essentials, Heading, Italic, Link, List,
    Paragraph, RemoveFormat, SelectAll, ShowBlocks, SourceEditing, SpecialCharacters, SpecialCharactersEssentials, Strikethrough, Table, TableToolbar,
    Underline, Undo
} from 'ckeditor5';

// Der Editor gibt jedem Listenpunkt eine zufällige Kennung. Sie gehört nicht in den gespeicherten Text.
function WithoutListItemIds(editor)
{
    editor.data.on('get', (event, args) => {
        args[0] = { ...args[0], skipListItemIds: true };
    }, { priority: 'high' });
}

export default function(element, { text, small })
{
    const headings = ( small ? [3, 4] : [1, 2, 3, 4, 5, 6] )
        .map(level => ({ model: `heading${level}`, view: `h${level}`, title: text[`h${level}`], class: `ck-heading_heading${level}` }));

    const openInNewTab = { mode: 'manual', label: text.linkTargetBlank, attributes: { target: '_blank', rel: 'noopener noreferrer' } };

    ClassicEditor.create(element, {
        toolbar: {
            items: [
                'undo', 'redo', '|', 'sourceEditing', 'showBlocks', '|', 'heading', '|', 'bold', 'italic', 'underline', 'strikethrough', 'code',
                'codeBlock', 'removeFormat', '|', 'specialCharacters', 'link', 'insertTable', 'blockQuote', '|', 'bulletedList', 'numberedList'
            ],
            shouldNotGroupWhenFull: true
        },
        plugins: [
            AccessibilityHelp, AutoLink, Autosave, BalloonToolbar, BlockQuote, Bold, Code, CodeBlock, Essentials, Heading, Italic, Link, List,
            Paragraph, RemoveFormat, SelectAll, ShowBlocks, SourceEditing, SpecialCharacters, SpecialCharactersEssentials, Strikethrough, Table,
            TableToolbar, Underline, Undo, WithoutListItemIds
        ],
        licenseKey: 'GPL',
        balloonToolbar: ['bold', 'italic', '|', 'link', '|', 'bulletedList', 'numberedList'],
        heading: { options: [{ model: 'paragraph', title: text.paragraph, class: 'ck-heading_paragraph' }, ...headings] },
        link: {
            addTargetToExternalLinks: false,
            defaultProtocol: 'https://',
            decorators: small ? { openInNewTab } : {
                toggleDownloadable: { mode: 'manual', label: 'Downloadable', attributes: { download: 'file' } },
                openInNewTab,
                addNoFollow: { mode: 'manual', label: text.linkNofollow, attributes: { rel: 'nofollow' } }
            }
        },
        placeholder: text.placeholder,
        // Sonst bekommen Listenpunkte Klassen, die nur mit dem CSS des Editors wirken
        list: { enableListItemMarkerFormatting: false },
        table: { contentToolbar: ['tableColumn', 'tableRow', 'mergeTableCells'] },
        codeBlock: { languages: [{ language: 'php', label: 'PHP' }, { language: 'javascript', label: 'JavaScript' }, { language: 'html', label: 'HTML' }] }
    });
}
