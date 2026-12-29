// Datei auswählen oder ins Feld ziehen. Das Element enthält das Upload-Feld und zeigt den Namen der Datei an.

import { waitFor } from 'cb/uploadForm';

export default function(zone)
{
    const input = zone.querySelector('.file-input');
    const item = zone.querySelector('.file-item');
    const button = zone.querySelector('.remove-file-button');
    const hint = zone.querySelector('.default-text');

    // Name der Datei und bei einer PDF die Vorschau
    function show()
    {
        const file = input.files[0];

        hint.style.display = file ? 'none' : '';
        item.style.display = file ? '' : 'none';
        button.style.display = file ? 'inline-block' : 'none';
        item.querySelector('.file-name').textContent = file?.name ?? '';

        for( const preview of zone.querySelectorAll('.pdf-preview-input') ) {
            preview.remove();
        }

        // Nur PDFs bis 100 MB
        if( file && /\.pdf$/i.test(file.name) && file.size <= 100 * 1024 * 1024 )
        {
            const job = import('page/pdfPreview').then(module => module.pdfPreview(file)).then(preview =>
            {
                // Inzwischen kann eine andere Datei gewählt sein
                if( input.files[0] === file ) {
                    attach(preview);
                }
            }).catch(error => {
                // Ohne Vorschau wird die PDF trotzdem hochgeladen
                console.warn('PDF-Vorschau nicht möglich:', error);
            });

            // Höchstens 20 Sekunden warten
            waitFor(input.form, Promise.race([job, new Promise(resolve => setTimeout(resolve, 20000))]));
        }
    }

    // Vorschau als weiteres Upload-Feld mitschicken, der Server erzeugt daraus das Vorschaubild
    function attach(file)
    {
        const field = document.createElement('input');
        field.type = 'file';
        field.name = input.name.replace(/\[file\]$/, '[pdfPreview]');
        field.className = 'pdf-preview-input';
        field.style.display = 'none';
        setFile(field, file);
        input.after(field);
    }

    function setFile(field, file) {
        const data = new DataTransfer();
        data.items.add(file);
        field.files = data.files;
    }

    // "change" lässt auch das Formular die Größe prüfen (uploadForm.js)
    const changed = () => input.dispatchEvent(new Event('change', { bubbles: true }));

    input.addEventListener('change', show);

    zone.querySelector('.file-select-link').addEventListener('click', event =>
    {
        event.preventDefault();

        if( event.target === button ) {
            input.value = '';
            changed();
        } else {
            input.click();
        }
    });

    zone.addEventListener('dragover', event => {
        event.preventDefault();
        zone.classList.add('dragover');
    });

    zone.addEventListener('dragleave', () => zone.classList.remove('dragover'));

    zone.addEventListener('drop', event =>
    {
        event.preventDefault();
        zone.classList.remove('dragover');

        // Das Feld nimmt nur eine Datei
        if( event.dataTransfer.files.length ) {
            setFile(input, event.dataTransfer.files[0]);
            changed();
        }
    });

    show();
}
