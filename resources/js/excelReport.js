// Build a fresh, read-only-at-export snapshot from the admin's current records.
// All originally exported financial sections are retained; reservation capacity is
// deliberately not valued as physical inventory.
import { isConsigned, ownedStockCost } from './stockCapital.js';
const ink = '#162F46', pale = '#E8EFF5', grey = '#566577';
const body = { fontSize: 10, alignVertical: 'center' };
const text = value => ({ ...body, type: String, value: String(value ?? '') });
const identifier = value => ({ ...text(value), format: '@' });
const number = (value, formula) => ({ ...body, type: Number, value: Number(value ?? 0), align: 'right', ...(formula ? { formula } : {}) });
const money = (value, formula) => ({ ...number(value, formula), format: '#,##0.00;[Red](#,##0.00);0.00' });
const date = value => value ? { ...body, type: Date, value: new Date(`${value}T00:00:00Z`), format: 'yyyy-mm-dd' } : text('');
const heading = (label, count) => [ { ...text(label), columnSpan: count, fontSize: 16, fontWeight: 'bold', height: 30, textColor: '#FFFFFF', backgroundColor: ink }, ...Array(count - 1).fill(null) ];
const note = (label, count) => [{ ...text(label), columnSpan: count, textColor: grey, height: 22 }, ...Array(count - 1).fill(null)];
const header = labels => labels.map(label => ({ ...text(label), backgroundColor: ink, textColor: '#FFFFFF', fontWeight: 'bold', height: 24, wrap: true }));
const total = cells => cells.map(c => ({ ...(c || text('')), backgroundColor: pale, fontWeight: 'bold', height: 23, topBorderStyle: 'thin', topBorderColor: '#B4C6D8' }));
const striping = (cells, index) => cells.map(c => ({ ...c, height: 20, ...(index % 2 ? { backgroundColor: '#F4F7FA' } : {}) }));
const sum = (rows, get) => rows.reduce((acc, row) => acc + Number(get(row) ?? 0), 0);
const sumFormula = (column, start, count) => count ? `SUM(${column}${start}:${column}${start + count - 1})` : '0';
const sheet = (name, data, widths, frozen = 3) => ({ sheet: name, data, columns: widths.map(width => ({ width })), showGridLines: false, stickyRowsCount: frozen, orientation: 'landscape' });

export function buildExcelReport({ watches, sales, expenses, rankedModels, cancelled, period, rankingPeriod }) {
    const inventory = watches.filter(w => w.listing_type !== 'preorder');
    const preorder = watches.filter(w => w.listing_type === 'preorder');
    const inventoryRows = [
        heading('Inventory | On-hand watches', 9),
        note('Current stock snapshot · consigned units excluded from owned stock cost.', 9),
        header(['Watch', 'Reference', 'Condition', 'Units in stock', 'Unit cost (PHP)', 'List price (PHP)', 'Owned stock cost (PHP)', 'Potential profit / unit (PHP)', 'Ownership']),
        ...inventory.map((w, i) => striping([
            text(`${w.brand} ${w.model}`), identifier(w.reference), text(w.condition), number(w.stock), money(w.cost), money(w.price),
            money(ownedStockCost(w), isConsigned(w) ? '0' : `D${i+4}*E${i+4}`), money(Number(w.price)-Number(w.cost), `F${i+4}-E${i+4}`), text(isConsigned(w) ? 'Consigned' : 'Owned'),
        ], i)),
        total([text('Inventory totals'), null, null, number(sum(inventory, w => w.stock), sumFormula('D', 4, inventory.length)), null, null, money(sum(inventory, ownedStockCost), sumFormula('G', 4, inventory.length)), null, null]),
    ];

    const expenseAmount = sum(expenses, e => e.amount);
    const expenseTotalRow = expenses.length + 4;
    const expenseRows = [
        heading('Expenses | Operating costs', 3),
        note(`Reporting period: ${period}`, 3),
        header(['Expense description', 'Date', 'Amount (PHP)']),
        ...expenses.map((e,i) => striping([text(e.description), date(e.date), money(e.amount)], i)),
        total([text('Total expenses'), null, money(expenseAmount, sumFormula('C', 4, expenses.length))]),
    ];

    const revenue = sum(sales, o => o.price), cost = sum(sales, o => o.cost);
    const saleStart = 12;
    const profitRows = [
        heading('Profit | Sales performance', 9),
        note(`Reporting period: ${period} • completed sales only • PHP`, 7),
        header(['Metric', 'Amount (PHP)']),
        [text('Total sales'), money(revenue, sumFormula('E', saleStart, sales.length))],
        [text('Watch cost'), money(cost, sumFormula('D', saleStart, sales.length))],
        total([text('Gross profit'), money(revenue - cost, 'B4-B5')]),
        [text('Operating expenses'), money(expenseAmount, `Expenses!C${expenseTotalRow}`)],
        total([text('Net profit'), money(revenue - cost - expenseAmount, 'B6-B7')]),
        [],
        heading('Completed sales', 9),
        header(['Watch', 'Date sold', 'Transaction code', 'Cost (PHP)', 'Selling price (PHP)', 'Gross profit (PHP)', 'Serial number', 'Sale source', 'Reference']),
        ...sales.map((o,i) => striping([text(o.item), date(o.sold), identifier(o.code), money(o.cost), money(o.price), money(Number(o.price)-Number(o.cost), `E${i+saleStart}-D${i+saleStart}`), identifier(o.serial_number), text(!o.direct_sale ? 'Pre-order' : o.watch_id === null ? 'Supplier-direct' : 'Inventory sale'), identifier(o.sale_reference)], i)),
        ...(sales.length ? [] : [note('No completed sales in this reporting period.', 9)]),
    ];

    const sheets = [sheet('Inventory', inventoryRows, [42, 22, 19, 18, 21, 21, 23, 31, 20]), sheet('Profit', profitRows, [43, 20, 28, 21, 24, 24, 23, 23, 22], 2), sheet('Expenses', expenseRows, [60, 19, 24])];
    if (preorder.length) {
        const rows = [
            heading('Pre-order listings | Reservation capacity', 7),
            note('Reservation slots only; excluded from physical inventory valuation.', 7),
            header(['Watch', 'Reference', 'Condition', 'Available slots', 'Unit cost (PHP)', 'List price (PHP)', 'Potential profit / unit (PHP)']),
            ...preorder.map((w,i) => striping([text(`${w.brand} ${w.model}`), identifier(w.reference), text(w.condition), number(w.stock), money(w.cost), money(w.price), money(Number(w.price)-Number(w.cost), `F${i+4}-E${i+4}`)], i)),
            total([text('Total available slots'), null, null, number(sum(preorder, w => w.stock), sumFormula('D',4,preorder.length)), null, null, null]),
        ];
        sheets.push(sheet('Pre-order listings', rows, [42, 22, 19, 19, 21, 21, 31]));
    }
    if (rankedModels.length) {
        sheets.push(sheet('Best sellers', [
            heading('Best-selling watches', 5), note(`Best-seller period: ${rankingPeriod} (dashboard ranking filter)`, 5),
            header(['Model', 'Rank', 'Units sold', 'Sales (PHP)', 'Gross profit (PHP)']),
            ...rankedModels.map((r,i) => striping([text(r.name), number(i+1), number(r.units), money(r.revenue), money(r.profit)], i)),
        ], [43, 12, 17, 23, 23]));
    }
    if (cancelled.length) {
        sheets.push(sheet('Settlements', [
            heading('Cancellation settlements', 4), note('All time • excluded from sales, expenses and profit • unreconciled amounts are not treated as zero.', 4),
            header(['Transaction code', 'Refund recorded (PHP)', 'Retained (PHP)', 'Reason']),
            ...cancelled.map((o,i) => striping([identifier(o.code), o.refund_amount == null ? text('Unreconciled') : money(o.refund_amount), o.retained_amount == null ? text('Unreconciled') : money(o.retained_amount), { ...text(o.cancellation_reason), wrap: true }], i)),
        ], [31, 28, 23, 65]));
    }
    return sheets;
}
