const { test } = require('node:test');
const assert = require('node:assert/strict');
const ExcelJS = require('../../public/js/exceljs.min.js');
const { createWorkbook } = require('../../public/js/kfs-bus-export.js');
const fs = require('node:fs');
const vm = require('node:vm');
const path = require('node:path');

const options = {
    title: 'حجوزات باص زايد',
    headers: ['م', 'رقم الحجز', 'الاسم', 'الموبايل', 'المبلغ (جنيه)', 'مدفوع'],
    legend: 'علامة ✓ تعني تم الدفع. الخانة الفارغة متروكة للتعليم اليدوي.',
    rtl: true,
};

test('saved XLSX preserves Arabic, literal names, phone prefixes, paid ticks and empty unpaid cells', async () => {
    const workbook = createWorkbook(ExcelJS, [
        [1, 'BUS-00001', 'أحمد محمد', '01012345678', 350, '✓'],
        [2, 'BUS-00002', '=1+1', '+201012345678', 300, null],
    ], options);
    const saved = await workbook.xlsx.writeBuffer();
    const reopened = new ExcelJS.Workbook();
    await reopened.xlsx.load(saved);
    const sheet = reopened.getWorksheet(options.title);
    assert.equal(sheet.getCell('C5').value, 'أحمد محمد');
    assert.equal(sheet.getCell('C6').value, '=1+1');
    assert.equal(sheet.getCell('C6').formula, undefined);
    assert.equal(sheet.getCell('D5').value, '01012345678');
    assert.equal(sheet.getCell('D6').value, '+201012345678');
    assert.equal(sheet.getCell('E5').value, 350);
    assert.equal(sheet.getCell('F5').value, '✓');
    assert.equal(sheet.getCell('F6').value, null);
    assert.equal(sheet.getCell('F6').border.left.style, 'thin');
    assert.equal(sheet.getCell('F6').border.right.style, 'thin');
});

test('saved XLSX prints every row on A4, one page wide with repeated headings and RTL', async () => {
    const rows = Array.from({ length: 60 }, (_, index) => [index + 1, `BUS-${index}`, 'Runner', '01012345678', 350, null]);
    const workbook = createWorkbook(ExcelJS, rows, options);
    const reopened = new ExcelJS.Workbook();
    await reopened.xlsx.load(await workbook.xlsx.writeBuffer());
    const sheet = reopened.worksheets[0];
    assert.equal(sheet.rowCount, 64);
    assert.equal(sheet.getCell('A64').value, 60);
    assert.equal(sheet.pageSetup.paperSize, 9);
    assert.equal(sheet.pageSetup.orientation, 'portrait');
    assert.equal(sheet.pageSetup.fitToWidth, 1);
    assert.equal(sheet.pageSetup.fitToHeight, 0);
    assert.equal(sheet.pageSetup.printTitlesRow, '1:4');
    assert.equal(sheet.pageSetup.printArea, 'A1:F64');
    assert.equal(sheet.views[0].rightToLeft, true);
    assert.equal(sheet.views[0].ySplit, 4);
    assert.equal(sheet.getRow(5).height, 22);
});

test('long names have room to wrap and English export uses left-to-right layout', () => {
    const workbook = createWorkbook(ExcelJS, [[1, 'BUS-1', 'Long runner name '.repeat(8), '', 0, null]], {
        ...options, title: 'Zayed bus bookings', rtl: false,
    });
    const sheet = workbook.worksheets[0];
    assert.ok(sheet.getRow(5).height > 22);
    assert.equal(sheet.getCell('C5').alignment.wrapText, true);
    assert.equal(sheet.getCell('C5').alignment.horizontal, 'left');
    assert.equal(sheet.views[0].rightToLeft, false);
});

function browserHarness(response) {
    let onClick;
    let requestedUrl;
    let downloaded = false;
    let savedBlob;
    const error = { hidden: true, textContent: '' };
    const link = { click() { downloaded = true; }, remove() {} };
    const button = {
        textContent: 'Download Excel', disabled: false,
        form: [['search', 'أحمد'], ['tab', 'deleted'], ['status', 'paid'], ['from', '2026-12-01'], ['to', '2026-12-17']],
        addEventListener(name, callback) { onClick = callback; },
        setAttribute() {}, removeAttribute() {},
    };
    class BrowserURL extends URL {
        static createObjectURL(blob) { savedBlob = blob; return 'blob:excel'; }
        static revokeObjectURL() {}
    }
    const window = { ExcelJS, location: { origin: 'https://example.test' } };
    vm.runInNewContext(fs.readFileSync(path.join(__dirname, '../../public/js/kfs-bus-export.js'), 'utf8'), {
        window, URL: BrowserURL, URLSearchParams, Blob,
        FormData: class { constructor(form) { return form; } },
        document: { getElementById: () => error, createElement: () => link, body: { appendChild() {} } },
        fetch: async url => { requestedUrl = new URL(url); return response; },
        setTimeout() {},
    });
    window.KfsBusExport.attach(button, {
        ...options, url: '/admin/bus-bookings/export', filename: 'deleted-bus-bookings.xlsx',
        loading: 'Preparing', error: 'Try again', empty: 'No bookings',
    });
    return {
        click: () => onClick(), button, error, link,
        requestedUrl: () => requestedUrl, downloaded: () => downloaded, blob: () => savedBlob,
    };
}

test('click downloads a real XLSX and submits current filters without changing payment states', async () => {
    const harness = browserHarness({ ok: true, json: async () => ({ rows: [[1, 'BUS-1', 'أحمد', '01012345678', 350, '✓']] }) });
    await harness.click();
    assert.equal(harness.requestedUrl().pathname, '/admin/bus-bookings/export');
    assert.equal(harness.requestedUrl().searchParams.get('format'), 'excel');
    assert.equal(harness.requestedUrl().searchParams.get('search'), 'أحمد');
    assert.equal(harness.requestedUrl().searchParams.get('tab'), 'deleted');
    assert.equal(harness.requestedUrl().searchParams.get('status'), 'paid');
    assert.equal(harness.requestedUrl().searchParams.get('from'), '2026-12-01');
    assert.equal(harness.requestedUrl().searchParams.get('to'), '2026-12-17');
    assert.equal(harness.downloaded(), true);
    assert.equal(harness.link.download, 'deleted-bus-bookings.xlsx');
    const reopened = new ExcelJS.Workbook();
    await reopened.xlsx.load(await harness.blob().arrayBuffer());
    assert.equal(reopened.worksheets[0].getCell('F5').value, '✓');
    assert.equal(harness.button.disabled, false);
    assert.equal(harness.button.textContent, 'Download Excel');
});

test('empty exports and expired sessions show feedback and re-enable the button without downloading', async () => {
    for (const [response, message] of [
        [{ ok: true, json: async () => ({ rows: [] }) }, 'No bookings'],
        [{ ok: false }, 'Try again'],
        [{ ok: true, json: async () => { throw new Error('Login HTML'); } }, 'Try again'],
    ]) {
        const harness = browserHarness(response);
        await harness.click();
        assert.equal(harness.downloaded(), false);
        assert.equal(harness.error.hidden, false);
        assert.equal(harness.error.textContent, message);
        assert.equal(harness.button.disabled, false);
        assert.equal(harness.button.textContent, 'Download Excel');
    }
});
