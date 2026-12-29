export function formatBillingDate(rawValue) {
    if (!rawValue) {
        return 'N/A';
    }

    const str = String(rawValue).trim();
    const ymdMatch = str.match(/^(\d{4})-(\d{2})-(\d{2})/);
    if (ymdMatch) {
        return `${ymdMatch[3]}/${ymdMatch[2]}/${ymdMatch[1]}`;
    }

    const parsed = new Date(str);
    if (Number.isNaN(parsed.getTime())) {
        return str;
    }

    const dd = String(parsed.getDate()).padStart(2, '0');
    const mm = String(parsed.getMonth() + 1).padStart(2, '0');
    const yyyy = parsed.getFullYear();

    return `${dd}/${mm}/${yyyy}`;
}

export function computeDiscountValue(invoice) {
    const subtotal = Number(invoice?.subtotal || 0);
    const rawDiscount = Number(invoice?.discount_amount || 0);
    if (rawDiscount <= 0) {
        return 0;
    }

    if (invoice?.discount_type === 'percentage') {
        return (subtotal * rawDiscount) / 100;
    }

    return rawDiscount;
}

const PAYMENT_METHOD_LABELS = {
    cash: 'Cash',
    bkash: 'bKash',
    nagad: 'Nagad',
    rocket: 'Rocket',
    card: 'Card',
    bank: 'Bank Transfer',
    bank_transfer: 'Bank Transfer',
    mobile_banking: 'Mobile Banking',
    other: 'Other',
};

export function formatPaymentMethodLabel(method) {
    if (!method) {
        return 'Payment';
    }
    const key = String(method).toLowerCase().trim();
    if (PAYMENT_METHOD_LABELS[key]) {
        return PAYMENT_METHOD_LABELS[key];
    }

    return key
        .replaceAll('_', ' ')
        .replace(/\b\w/g, (ch) => ch.toUpperCase());
}

export function resolveCashierName(invoice, serverCashierName = null) {
    if (serverCashierName && String(serverCashierName).trim() !== '') {
        return serverCashierName;
    }

    if (invoice?.created_by && typeof invoice.created_by === 'object' && invoice.created_by.name) {
        return invoice.created_by.name;
    }

    if (invoice?.createdBy?.name) {
        return invoice.createdBy.name;
    }

    return 'Staff';
}
