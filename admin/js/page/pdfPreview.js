// Erste Seite einer PDF mit pdf.js zeichnen. Der Server prüft und kodiert das Bild neu (cbPdfPreviewSource).
// Wird erst geladen, wenn jemand eine PDF auswählt (cb/dropzone.js).

import { getDocument, GlobalWorkerOptions } from 'pdfjs';

GlobalWorkerOptions.workerSrc = new URL('../pdfjs/pdf.worker.min.mjs', import.meta.url).href;

// Rückgabe: Bild als JPEG
export async function pdfPreview(file)
{
    const task = getDocument({ data: new Uint8Array(await file.arrayBuffer()) });

    try {
        const pdf = await task.promise;
        const page = await pdf.getPage(1);

        // Längere Seite auf 1600 Pixel skalieren
        const { width, height } = page.getViewport({ scale: 1 });
        const viewport = page.getViewport({ scale: Math.min(1600 / Math.max(width, height), 4) });

        const canvas = document.createElement('canvas');
        canvas.width = Math.round(viewport.width);
        canvas.height = Math.round(viewport.height);

        await page.render({ canvas, viewport }).promise;

        const blob = await new Promise(resolve => canvas.toBlob(resolve, 'image/jpeg', 0.85));

        return new File([blob], 'preview.jpg', { type: 'image/jpeg' });
    } finally {
        task.destroy();
    }
}
