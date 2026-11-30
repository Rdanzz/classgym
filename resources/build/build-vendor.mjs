import { copyFileSync, existsSync, mkdirSync, readdirSync, readFileSync, statSync, writeFileSync } from 'node:fs';
import { dirname, join, resolve } from 'node:path';
import { fileURLToPath } from 'node:url';

const root = resolve(dirname(fileURLToPath(import.meta.url)), '..', '..');
const modules = join(root, 'node_modules');
const publicAssets = join(root, 'public', 'assets');

const vendorFiles = [
    ['sweetalert2/dist/sweetalert2.min.js', 'vendor/sweetalert2/sweetalert2.min.js'],
    ['sweetalert2/dist/sweetalert2.min.css', 'vendor/sweetalert2/sweetalert2.min.css'],
    ['chart.js/dist/chart.umd.min.js', 'vendor/chartjs/chart.umd.min.js'],
];

const fontFiles = [
    '@fontsource/inter/files/inter-latin-400-normal.woff2',
    '@fontsource/inter/files/inter-latin-500-normal.woff2',
    '@fontsource/inter/files/inter-latin-600-normal.woff2',
    '@fontsource/inter/files/inter-latin-700-normal.woff2',
    '@fontsource/plus-jakarta-sans/files/plus-jakarta-sans-latin-600-normal.woff2',
    '@fontsource/plus-jakarta-sans/files/plus-jakarta-sans-latin-700-normal.woff2',
    '@fontsource/plus-jakarta-sans/files/plus-jakarta-sans-latin-800-normal.woff2',
];

const iconSourceDirectories = [join(root, 'resources', 'views'), join(root, 'app')];
const iconPatterns = [
    /\bicon\(\s*'([a-z0-9-]+)'/g,
    /'icon'\s*=>\s*'([a-z0-9-]+)'/g,
    /\$[a-zA-Z]*[iI]con\s*\?\?\s*'([a-z0-9-]+)'/g,
];

function copyInto(source, target) {
    const destination = join(publicAssets, target);
    mkdirSync(dirname(destination), { recursive: true });
    copyFileSync(join(modules, source), destination);
}

function phpFilesIn(directory) {
    return readdirSync(directory).flatMap((entry) => {
        const path = join(directory, entry);

        if (statSync(path).isDirectory()) {
            return phpFilesIn(path);
        }

        return path.endsWith('.php') ? [path] : [];
    });
}

function collectIconNames() {
    const names = new Set();

    for (const file of iconSourceDirectories.flatMap(phpFilesIn)) {
        const contents = readFileSync(file, 'utf8');

        for (const pattern of iconPatterns) {
            for (const match of contents.matchAll(pattern)) {
                names.add(match[1]);
            }
        }
    }

    return [...names].sort();
}

function buildIconSprite(names) {
    const symbols = names.map((name) => {
        const sourcePath = join(modules, 'lucide-static', 'icons', `${name}.svg`);

        if (!existsSync(sourcePath)) {
            throw new Error(`Lucide icon "${name}" does not exist.`);
        }

        const inner = readFileSync(sourcePath, 'utf8')
            .replace(/<!--[\s\S]*?-->/g, '')
            .replace(/^[\s\S]*?<svg[^>]*>/, '')
            .replace(/<\/svg>\s*$/, '')
            .replace(/\s*\n\s*/g, '');

        return `<symbol id="${name}" viewBox="0 0 24 24">${inner}</symbol>`;
    });

    const sprite = `<svg xmlns="http://www.w3.org/2000/svg">${symbols.join('')}</svg>\n`;
    const destination = join(publicAssets, 'vendor', 'lucide', 'sprite.svg');
    mkdirSync(dirname(destination), { recursive: true });
    writeFileSync(destination, sprite);
}

for (const [source, target] of vendorFiles) {
    copyInto(source, target);
}

for (const font of fontFiles) {
    copyInto(font, join('fonts', font.split('/').pop()));
}

const iconNames = collectIconNames();
buildIconSprite(iconNames);

console.log(`Vendor assets copied, ${fontFiles.length} fonts, ${iconNames.length} icons in sprite.`);
