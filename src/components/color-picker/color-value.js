export const DEFAULT_COLOR = '#6366f1';

export function normalizeHex(value) {
    if (typeof value !== 'string') return null;
    const hex = value.trim().replace(/^#/, '').toLowerCase();
    if (/^[0-9a-f]{6}$/.test(hex)) return '#' + hex;
    if (/^[0-9a-f]{3}$/.test(hex)) return '#' + [...hex].map((digit) => digit + digit).join('');
    return null;
}

export function hexToHsl(hex, previousHue = 0) {
    const [red, green, blue] = hex.slice(1).match(/../g).map((pair) => parseInt(pair, 16) / 255);
    const max = Math.max(red, green, blue);
    const min = Math.min(red, green, blue);
    const difference = max - min;
    const lightness = (max + min) / 2;

    if (!difference) return { hue: previousHue, saturation: 0, lightness: lightness * 100 };

    let sector;
    if (max === red) sector = ((green - blue) / difference + 6) % 6;
    else if (max === green) sector = (blue - red) / difference + 2;
    else sector = (red - green) / difference + 4;

    return {
        hue: sector * 60,
        saturation: difference / (1 - Math.abs(2 * lightness - 1)) * 100,
        lightness: lightness * 100,
    };
}

export function hslToHex({ hue, saturation, lightness }) {
    const light = lightness / 100;
    const amplitude = saturation / 100 * Math.min(light, 1 - light);
    const channel = (offset) => {
        const angle = (offset + hue / 30) % 12;
        const value = light - amplitude * Math.max(-1, Math.min(angle - 3, 9 - angle, 1));
        return Math.round(value * 255).toString(16).padStart(2, '0');
    };
    return '#' + channel(0) + channel(8) + channel(4);
}
