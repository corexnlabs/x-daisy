import { CalendarDate, parseDate } from '@internationalized/date';

export function parseCalendarDate(value) {
    if (!/^\d{4}-\d{2}-\d{2}$/.test(value ?? '')) return null;
    try {
        const date = parseDate(value);
        return date.toString() === value ? date : null;
    } catch {
        return null;
    }
}

export function todayDate(value) {
    const now = new Date();
    return parseCalendarDate(value) ?? new CalendarDate(now.getFullYear(), now.getMonth() + 1, now.getDate());
}

export function parseLocalTime(value) {
    return /^(?:[01]\d|2[0-3]):[0-5]\d$/.test(value ?? '') ? value : null;
}

function validEndpoint(value, type) {
    if (type !== 'datetime-local') return Boolean(parseCalendarDate(value));
    const [date, time, extra] = value.split('T');
    return Boolean(extra === undefined && parseCalendarDate(date) && parseLocalTime(time));
}

export function parseCalendarValue(value, selection, type = 'date') {
    const text = String(value ?? '').trim();
    if (!text) return { value: '', parts: [], valid: true };
    const parts = text.split('/');
    const valid = parts.length === (selection === 'range' ? 2 : 1)
        && parts.every((part) => validEndpoint(part, type)) && (parts.length === 1 || parts[0] <= parts[1]);
    return { value: valid ? text : '', parts: valid ? parts : [], valid };
}

export function presetDates(name, base, startOfWeek) {
    switch (name) {
        case 'today': return [base];
        case 'last-3-days': return [base.subtract({ days: 2 }), base];
        case 'last-7-days': return [base.subtract({ days: 6 }), base];
        case 'previous-week': {
            const offset = (base.toDate('UTC').getUTCDay() - startOfWeek + 7) % 7;
            const end = base.subtract({ days: offset + 1 });
            return [end.subtract({ days: 6 }), end];
        }
        case 'previous-month': {
            const end = base.set({ day: 1 }).subtract({ days: 1 });
            return [end.set({ day: 1 }), end];
        }
        default: return [];
    }
}

export function calendarLocale(value) {
    try {
        return Intl.getCanonicalLocales(value || new Intl.DateTimeFormat().resolvedOptions().locale)[0];
    } catch {
        return 'en-US';
    }
}

export function formatCalendarValue(parts, locale, dateStyle, type = 'date') {
    if (!parts.length) return '';
    const format = new Intl.DateTimeFormat(locale, {
        dateStyle: ['full', 'long', 'medium', 'short'].includes(dateStyle) ? dateStyle : 'medium',
        timeZone: 'UTC',
        timeStyle: type === 'datetime-local' ? 'short' : undefined,
    });
    const dates = parts.map((value) => {
        const [date, time] = value.split('T');
        const native = parseCalendarDate(date).toDate('UTC');
        if (time) {
            const [hour, minute] = time.split(':').map(Number);
            native.setUTCHours(hour, minute);
        }
        return native;
    });
    if (dates.length === 2 && typeof format.formatRange === 'function') {
        return format.formatRange(dates[0], dates[1]);
    }
    return dates.map((date) => format.format(date)).join(' – ');
}
