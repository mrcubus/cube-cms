// ACE-Editor für ein <textarea>. Das Element enthält beides: den Platz für den Editor (.card-code-edit) und das <textarea>.

export default function(element)
{
    const textarea = element.querySelector('textarea');
    const editor = ace.edit(element.querySelector('.card-code-edit'));

    editor.setTheme('ace/theme/tomorrow_night_blue');
    editor.session.setMode('ace/mode/javascript');
    editor.setOptions({
        fontSize: '14px',
        enableBasicAutocompletion: true,
        enableLiveAutocompletion: true,

        // Mindestens fünf Zeilen, sonst so hoch wie der Inhalt
        minLines: 5,
        maxLines: Infinity,
        autoScrollEditorIntoView: true
    });

    // Eingaben in das <textarea> schreiben, nur das wird abgeschickt
    editor.getSession().setValue(textarea.value);
    editor.getSession().on('change', () => { textarea.value = editor.getSession().getValue(); });
}
