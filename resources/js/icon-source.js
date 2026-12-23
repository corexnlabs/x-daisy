import { existsSync, mkdirSync, readdirSync, readFileSync, statSync, writeFileSync } from 'node:fs';
import { dirname, join } from 'node:path';

const tagPattern = /<x-ui::(icon|button|badge|input|input\.number|input\.tags|textarea|select|picker\.date)(?=[\s/>])([\s\S]*?)>/g;
const attributePattern = /\b(name|icon|icon-start|icon-end|clear-icon|error-icon|increment-icon|decrement-icon)=(?:"([^"]*)"|'([^']*)')/g;

/**
 * @param {string} source
 * @returns {string[]}
 */
export function iconClassesIn(source) {
    const classes = new Set();

    for (const tag of source.matchAll(tagPattern)) {
        const kind = tag[1];
        const attributes = tag[2];

        for (const attribute of attributes.matchAll(attributePattern)) {
            const key = attribute[1];
            const value = (attribute[2] ?? attribute[3] ?? '').trim();

            if (kind !== 'icon' && key === 'name') {
                continue;
            }

            if (kind === 'icon' && key !== 'name') {
                continue;
            }

            const className = iconClassName(value);

            if (className) {
                classes.add(className);
            }
        }
    }

    return [...classes].sort();
}

/**
 * @param {string} name
 * @returns {string|null}
 */
export function iconClassName(name) {
    if (name === '' || name.includes('$') || name.includes('{') || name.includes('}')) {
        return null;
    }

    const [collection, icon] = name.includes(':') ? name.split(':', 2) : ['tabler', name];

    if (!/^[a-z0-9]+(?:-[a-z0-9]+)*$/.test(collection) || !/^[a-z0-9]+(?:-[a-z0-9]+)*$/.test(icon)) {
        return null;
    }

    return `i-${collection}-${icon}`;
}

/**
 * @param {string[]} roots
 * @returns {string[]}
 */
export function iconClassesInRoots(roots) {
    const classes = new Set();

    for (const root of roots) {
        for (const file of bladeFiles(root)) {
            for (const className of iconClassesIn(readFileSync(file, 'utf8'))) {
                classes.add(className);
            }
        }
    }

    return [...classes].sort();
}

/**
 * @param {string} directory
 * @param {string[]} files
 * @returns {string[]}
 */
function bladeFiles(directory, files = []) {
    if (!existsSync(directory)) {
        return files;
    }

    for (const entry of readdirSync(directory)) {
        const path = join(directory, entry);
        const stat = statSync(path);

        if (stat.isDirectory()) {
            bladeFiles(path, files);
        } else if (path.endsWith('.blade.php')) {
            files.push(path);
        }
    }

    return files;
}
