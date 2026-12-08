const UNITS = ['B', 'KB', 'MB', 'GB', 'TB'];

export function fileFingerprint(file) {
    return [file?.name, file?.size, file?.type, file?.lastModified]
        .map((value) => String(value ?? ''))
        .join(':');
}

export function fileExtension(file) {
    const name = String(file?.name ?? '');
    const index = name.lastIndexOf('.');
    if (index <= 0 || index === name.length - 1) return 'FILE';
    return name.slice(index + 1).toUpperCase().slice(0, 8);
}

export function fileCategory(file) {
    const type = String(file?.type ?? '').toLowerCase();
    const extension = fileExtension(file).toLowerCase();
    if (type.startsWith('image/')) return 'image';
    if (type === 'application/pdf' || extension === 'pdf') return 'pdf';
    if (type.startsWith('audio/')) return 'audio';
    if (type.startsWith('video/')) return 'video';
    if (type.startsWith('text/')) return 'text';
    if (['zip', 'rar', '7z', 'tar', 'gz'].includes(extension)) return 'archive';
    if (['doc', 'docx', 'odt', 'rtf'].includes(extension)) return 'document';
    if (['xls', 'xlsx', 'ods', 'csv'].includes(extension)) return 'spreadsheet';
    if (['js', 'ts', 'jsx', 'tsx', 'json', 'html', 'css', 'php', 'py', 'rb'].includes(extension)) return 'code';
    return 'file';
}

export function formatFileSize(size, locale = 'en-US') {
    const bytes = Number(size) || 0;
    if (bytes <= 0) return '0 B';
    const index = Math.min(Math.floor(Math.log(bytes) / Math.log(1024)), UNITS.length - 1);
    const value = bytes / (1024 ** index);
    return `${new Intl.NumberFormat(locale, {
        maximumFractionDigits: index === 0 ? 0 : 1,
    }).format(value)} ${UNITS[index]}`;
}

export function fileAccepted(file, accept) {
    const rules = String(accept ?? '')
        .split(',')
        .map((rule) => rule.trim().toLowerCase())
        .filter(Boolean);
    if (rules.length === 0) return true;

    const type = String(file?.type ?? '').toLowerCase();
    const name = String(file?.name ?? '').toLowerCase();
    const extension = name.includes('.') ? name.slice(name.lastIndexOf('.')) : '';

    return rules.some((rule) => {
        if (rule.startsWith('.')) return extension === rule;
        if (rule.endsWith('/*')) return type.startsWith(rule.slice(0, -1));
        return type === rule;
    });
}

export function uploadProgress(event) {
    if (typeof event === 'number' && Number.isFinite(event)) return event;
    if (Number.isFinite(event?.detail?.progress)) return event.detail.progress;
    if (Number.isFinite(event?.loaded) && Number.isFinite(event?.total) && event.total > 0) {
        return Math.round((event.loaded / event.total) * 100);
    }
    return 0;
}

export function uploadToken(value) {
    const token = Array.isArray(value) ? value[0] : value;
    return token === null || token === undefined ? '' : String(token);
}
