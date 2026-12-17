(function (root) {
    'use strict';

    function createWorkbook(ExcelJS, rows, options) {
        const workbook = new ExcelJS.Workbook();
        workbook.creator = 'KFS Runners';
        const sheet = workbook.addWorksheet(options.title, {
            views: [{ rightToLeft: options.rtl, state: 'frozen', ySplit: 4, showGridLines: false }],
            pageSetup: {
                paperSize: 9,
                orientation: 'portrait',
                fitToPage: true,
                fitToWidth: 1,
                fitToHeight: 0,
                horizontalCentered: true,
                margins: { left: 0.25, right: 0.25, top: 0.35, bottom: 0.35, header: 0.15, footer: 0.15 },
                printTitlesRow: '1:4',
            },
        });
        [5, 16, 36, 20, 14, 10].forEach((width, index) => { sheet.getColumn(index + 1).width = width; });
        sheet.mergeCells('A1:F1');
        sheet.getCell('A1').value = options.title;
        sheet.getCell('A1').font = { name: 'Arial', size: 16, bold: true };
        sheet.getCell('A1').alignment = { horizontal: 'center', vertical: 'middle' };
        sheet.getRow(1).height = 30;
        sheet.mergeCells('A2:F2');
        sheet.getCell('A2').value = options.legend;
        sheet.getCell('A2').font = { name: 'Arial', size: 10 };
        sheet.getCell('A2').alignment = { horizontal: 'center', vertical: 'middle', wrapText: true };
        sheet.getRow(2).height = 28;
        sheet.getRow(3).height = 6;
        sheet.getRow(4).values = options.headers;
        sheet.getRow(4).height = 28;
        sheet.getRow(4).eachCell(cell => {
            cell.font = { name: 'Arial', size: 11, bold: true };
            cell.fill = { type: 'pattern', pattern: 'solid', fgColor: { argb: 'FFE8EEEB' } };
            cell.alignment = { horizontal: 'center', vertical: 'middle', wrapText: true };
        });

        rows.forEach(values => {
            const row = sheet.addRow(values);
            row.height = Math.max(22, Math.ceil(Array.from(values[2]).length / 28) * 15);
            for (let column = 1; column <= 6; column++) {
                const cell = row.getCell(column);
                cell.font = { name: 'Arial', size: column === 6 ? 16 : 11 };
                cell.alignment = {
                    horizontal: column === 3 ? (options.rtl ? 'right' : 'left') : 'center',
                    vertical: 'middle', wrapText: column === 3,
                };
                cell.border = { bottom: { style: 'hair', color: { argb: 'FFB8C3BD' } } };
                if (column === 6) {
                    cell.border = {
                        top: { style: 'thin' }, bottom: { style: 'thin' },
                        left: { style: 'thin' }, right: { style: 'thin' },
                    };
                }
            }
            // Explicit text keeps phone prefixes and names beginning with '=' literal.
            row.getCell(4).numFmt = '@';
            row.getCell(5).numFmt = '#,##0.00';
        });
        sheet.autoFilter = 'A4:F' + Math.max(4, sheet.rowCount);
        sheet.pageSetup.printArea = 'A1:F' + Math.max(4, sheet.rowCount);
        sheet.headerFooter.oddFooter = '&C&P / &N';
        return workbook;
    }

    function attach(button, options) {
        const error = document.getElementById('bus-export-error');
        button.addEventListener('click', async () => {
            const label = button.textContent;
            button.disabled = true;
            button.setAttribute('aria-busy', 'true');
            button.textContent = options.loading;
            error.hidden = true;
            try {
                const url = new URL(options.url, window.location.origin);
                url.search = new URLSearchParams(new FormData(button.form)).toString();
                url.searchParams.set('format', 'excel');
                const response = await fetch(url, {
                    headers: { Accept: 'application/json' }, cache: 'no-store',
                });
                if (!response.ok) throw new Error('Export failed');
                const data = await response.json();
                if (!data.rows.length) {
                    error.textContent = options.empty;
                    error.hidden = false;
                    return;
                }
                const workbook = createWorkbook(root.ExcelJS, data.rows, options);
                const buffer = await workbook.xlsx.writeBuffer();
                const blobUrl = URL.createObjectURL(new Blob([buffer], {
                    type: 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
                }));
                const link = document.createElement('a');
                link.href = blobUrl;
                link.download = options.filename;
                document.body.appendChild(link);
                link.click();
                link.remove();
                setTimeout(() => URL.revokeObjectURL(blobUrl), 60000);
            } catch (exception) {
                error.textContent = options.error;
                error.hidden = false;
            } finally {
                button.disabled = false;
                button.removeAttribute('aria-busy');
                button.textContent = label;
            }
        });
    }

    const api = { createWorkbook, attach };
    if (typeof module === 'object' && module.exports) module.exports = api;
    else root.KfsBusExport = api;
})(typeof window === 'undefined' ? globalThis : window);
