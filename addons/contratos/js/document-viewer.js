const area = document.getElementById('documentArea');
const pages = document.getElementById('documentPages');
const status = document.getElementById('documentStatus');
const printButton = document.getElementById('printOnlyDocument');
const printMode = area.dataset.printMode === '1';
let ready = false;
function message(text, error = false) { status.textContent = text; status.classList.toggle('error', error); }
if (printButton) printButton.addEventListener('click', () => { if (ready && window.top === window.self) window.print(); });
async function renderDocument() {
    if (area.dataset.mime !== 'application/pdf') {
        const image = pages.querySelector('img');
        if (!image.complete || !image.naturalWidth) await new Promise((resolve, reject) => { image.onload = resolve; image.onerror = reject; });
        ready = true; message('Documento completo.');
    } else {
        const pdfjs = await import('../vendor/pdfjs/legacy/build/pdf.min.js?v=6.5.438');
        pdfjs.GlobalWorkerOptions.workerSrc = new URL('../vendor/pdfjs/legacy/build/pdf.worker.min.js?v=6.5.438', import.meta.url).href;
        const loading = pdfjs.getDocument({url: area.dataset.source, withCredentials:true, isEvalSupported:false, enableXfa:false,
            cMapUrl:new URL('../vendor/pdfjs/cmaps/',import.meta.url).href,cMapPacked:true,
            standardFontDataUrl:new URL('../vendor/pdfjs/standard_fonts/',import.meta.url).href,
            wasmUrl:new URL('../vendor/pdfjs/wasm/',import.meta.url).href,
            iccUrl:new URL('../vendor/pdfjs/iccs/',import.meta.url).href});
        const pdf = await loading.promise;
        if (pdf.numPages > 200) throw new Error('Abra o arquivo original para visualizar este documento extenso.');
        const pixelBudget = Math.min(2500000, 32000000 / pdf.numPages);
        for (let number = 1; number <= pdf.numPages; number++) {
            message(`Carregando página ${number} de ${pdf.numPages}…`);
            const page = await pdf.getPage(number);
            const base = page.getViewport({scale:1});
            const available = Math.max(180, Math.min(1000, pages.clientWidth));
            const desired = printMode ? 150/72 : available/base.width * Math.min(window.devicePixelRatio || 1, 1.5);
            const scale = Math.min(desired, Math.sqrt(pixelBudget / (base.width * base.height)));
            const viewport = page.getViewport({scale});
            const figure = document.createElement('figure'); figure.className = 'pdf-page'; figure.setAttribute('aria-label',`Página ${number} de ${pdf.numPages}`);
            const canvas = document.createElement('canvas');canvas.width=Math.ceil(viewport.width);canvas.height=Math.ceil(viewport.height);
            const caption = document.createElement('figcaption');caption.textContent=`Página ${number} de ${pdf.numPages}`;
            figure.append(canvas,caption); pages.appendChild(figure);
            await page.render({canvasContext:canvas.getContext('2d',{alpha:false}),viewport,background:'#ffffff'}).promise;
            figure.dataset.rendered='true';
            if (number===1 && printMode) {
                const style=document.createElement('style');style.textContent=`@page { size: ${base.width*25.4/72}mm ${base.height*25.4/72}mm; margin:0; } :root { --print-page-height: ${base.height*25.4/72}mm; }`;document.head.appendChild(style);
            }
            page.cleanup();
        }
        ready = true; message(printMode ? 'Contrato pronto. Se a impressão não abrir, toque em “Imprimir contrato”.' : `${pdf.numPages} ${pdf.numPages===1?'página carregada':'páginas carregadas'}.`);
        await loading.destroy();
    }
    document.body.dataset.documentReady='true';
    if (printButton) printButton.disabled=false;
    if (printMode && window.top===window.self) {
        // This standalone page contains only the document; never print an enclosing Suite frame.
        requestAnimationFrame(() => { window.focus(); window.print(); });
    }
}
renderDocument().catch(error => {
    document.body.dataset.documentError='true';
    message('Não foi possível carregar a visualização completa. Use “Abrir original” ou “Baixar contrato”.',true);
    if (printButton) printButton.disabled=true;
});
