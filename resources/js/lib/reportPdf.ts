import { jsPDF } from 'jspdf';
import autoTable, { type RowInput } from 'jspdf-autotable';

export interface PdfColumn {
    header: string;
    align?: 'left' | 'right';
    /** Colour the text by status (Approved, Low Stock, ...). */
    status?: boolean;
    /** Smallest width in mm, so short values stay on one line. */
    min?: number;
}

export interface ReportPdf {
    title: string;
    branch: string;
    /** Short facts under the title, such as the period and the filters in use. */
    details: string[];
    preparedBy: string;
    generatedAt: string;
    kpis: { label: string; value: string }[];
    columns: PdfColumn[];
    rows: string[][];
    total?: { label: string; value: string };
    fileName: string;
}

type Rgb = [number, number, number];

const FOREST: Rgb = [20, 56, 40];
const INK: Rgb = [15, 23, 42];
const MUTED: Rgb = [71, 85, 105];
const LINE: Rgb = [203, 213, 225];
const STRIPE: Rgb = [246, 249, 247];
const STATUS: Record<string, Rgb> = {
    'in stock': [6, 95, 70],
    'for delivery': [7, 89, 133],
    received: [6, 95, 70],
    'low stock': [146, 64, 14],
    pending: [146, 64, 14],
    'out of stock': [153, 27, 27],
    rejected: [153, 27, 27],
};

const FONT = 'Inter';
const MARGIN = 12;

async function fetchBase64(url: string): Promise<string> {
    const response = await fetch(url);
    if (!response.ok) throw new Error(`Could not load ${url}`);
    const bytes = new Uint8Array(await response.arrayBuffer());
    let binary = '';
    for (let i = 0; i < bytes.length; i += 0x8000) binary += String.fromCharCode(...bytes.subarray(i, i + 0x8000));
    return btoa(binary);
}

export async function buildReportPdf(report: ReportPdf): Promise<jsPDF> {
    const [regular, bold, logo] = await Promise.all([
        fetchBase64('/fonts/Inter-Regular.ttf'),
        fetchBase64('/fonts/Inter-Bold.ttf'),
        fetchBase64('/images/lemongrass-logo.jpg'),
    ]);

    const doc = new jsPDF({ orientation: 'landscape', unit: 'mm', format: 'a4', compress: true });
    // The built-in PDF fonts have no peso sign, so a font that has one is embedded.
    doc.addFileToVFS('regular.ttf', regular);
    doc.addFont('regular.ttf', FONT, 'normal');
    doc.addFileToVFS('bold.ttf', bold);
    doc.addFont('bold.ttf', FONT, 'bold');
    doc.setProperties({ title: report.title, subject: report.details.join(' | '), author: report.preparedBy, creator: report.branch });

    const width = doc.internal.pageSize.getWidth();
    const height = doc.internal.pageSize.getHeight();
    const write = (text: string, x: number, y: number, size: number, style: 'normal' | 'bold', color: Rgb, align: 'left' | 'right' = 'left') => {
        doc.setFont(FONT, style).setFontSize(size).setTextColor(...color);
        doc.text(text, x, y, { align });
    };

    // Letterhead
    const textX = MARGIN + 25;
    doc.saveGraphicsState();
    doc.circle(MARGIN + 10, MARGIN + 10, 10, null).clip().discardPath();
    doc.addImage(logo, 'JPEG', MARGIN, MARGIN, 20, 20);
    doc.restoreGraphicsState();
    write(report.title, textX, MARGIN + 6.5, 18, 'bold', FOREST);
    write(report.branch, textX, MARGIN + 12.5, 10.5, 'bold', INK);
    write(report.details.join('   |   '), textX, MARGIN + 18, 9.5, 'normal', MUTED);
    write('Prepared by', width - MARGIN, MARGIN + 6.5, 9, 'normal', MUTED, 'right');
    write(report.preparedBy, width - MARGIN, MARGIN + 11.5, 10.5, 'bold', INK, 'right');
    write(report.generatedAt, width - MARGIN, MARGIN + 18, 9, 'normal', MUTED, 'right');

    // KPIs
    const top = MARGIN + 25;
    const gap = 4;
    const box = (width - MARGIN * 2 - gap * (report.kpis.length - 1)) / report.kpis.length;
    report.kpis.forEach((kpi, i) => {
        const x = MARGIN + i * (box + gap);
        doc.setDrawColor(...LINE).setLineWidth(0.25);
        doc.roundedRect(x, top, box, 16, 1.5, 1.5, 'S');
        write(kpi.label, x + 4, top + 5.8, 9, 'normal', MUTED);
        write(kpi.value, x + 4, top + 12.6, 14, 'bold', INK);
    });

    const last = report.columns.length - 1;
    const foot: RowInput[] = report.total
        ? [[{ content: report.total.label, colSpan: last, styles: { halign: 'right' } }, { content: report.total.value, styles: { halign: 'right' } }]]
        : [];

    autoTable(doc, {
        startY: top + 22,
        margin: { left: MARGIN, right: MARGIN, top: MARGIN + 4, bottom: 16 },
        head: [report.columns.map((c) => ({ content: c.header, styles: { halign: c.align ?? 'left' } }))],
        body: report.rows,
        foot,
        showFoot: 'lastPage',
        rowPageBreak: 'avoid',
        theme: 'plain',
        styles: { font: FONT, fontSize: 9.5, textColor: INK, cellPadding: { vertical: 2.2, horizontal: 2.5 }, valign: 'middle', overflow: 'linebreak' },
        headStyles: { fillColor: FOREST, textColor: [255, 255, 255], fontStyle: 'bold' },
        alternateRowStyles: { fillColor: STRIPE },
        footStyles: { fontStyle: 'bold', fontSize: 11, textColor: FOREST },
        columnStyles: Object.fromEntries(report.columns.map((c, i) => [i, { halign: c.align ?? 'left', minCellWidth: c.min, fontStyle: i === 0 || c.status ? 'bold' : 'normal' }])),
        didParseCell: ({ section, column, cell }) => {
            if (section !== 'body' || !report.columns[column.index]?.status) return;
            cell.styles.textColor = STATUS[cell.text.join(' ').toLowerCase()] ?? INK;
        },
        didDrawCell: ({ section, cell, row }) => {
            if (section === 'head') return;
            doc.setDrawColor(...(section === 'foot' ? FOREST : LINE)).setLineWidth(section === 'foot' ? 0.5 : 0.15);
            const y = section === 'foot' ? cell.y : cell.y + row.height;
            doc.line(cell.x, y, cell.x + cell.width, y);
        },
    });

    // The page count is only known once the table is drawn.
    const pages = doc.getNumberOfPages();
    for (let n = 1; n <= pages; n++) {
        doc.setPage(n);
        write(`${report.branch} · ${report.title}`, MARGIN, height - 8, 8.5, 'normal', MUTED);
        write(`Page ${n} of ${pages}`, width - MARGIN, height - 8, 8.5, 'normal', MUTED, 'right');
    }

    return doc;
}

export async function downloadReportPdf(report: ReportPdf): Promise<void> {
    (await buildReportPdf(report)).save(report.fileName);
}
