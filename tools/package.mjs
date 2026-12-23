// SPDX-License-Identifier: GPL-3.0-or-later
// Local QA candidate only. This tool cannot publish a release or approve catalog metadata.
import fs from 'node:fs';
import path from 'node:path';
import { createHash } from 'node:crypto';
import { gzipSync } from 'node:zlib';
import { fileURLToPath } from 'node:url';

const ROOT = path.resolve(path.dirname(fileURLToPath(import.meta.url)), '..');
const FILES = ['setup.php', 'hook.php', 'composer.json', 'composer.lock', 'README.md',
  'CHANGELOG.md', 'LICENSE', 'SECURITY.md', 'SUPPORT.md', 'logo.png'];
const DIRECTORIES = ['src', 'front', 'templates', 'locales', 'docs', 'public', 'screenshots'];
const digest = bytes => createHash('sha256').update(bytes).digest('hex');

function regular(root, relative) {
  let cursor = root;
  for (const segment of relative.split('/')) {
    cursor = path.join(cursor, segment);
    if (fs.lstatSync(cursor).isSymbolicLink()) throw new Error(`Symlink rejected: ${relative}`);
  }
  const full = path.join(root, relative);
  const stat = fs.lstatSync(full);
  if (!stat.isFile() || stat.isSymbolicLink()) throw new Error(`Not a regular file: ${relative}`);
  return fs.readFileSync(full);
}

function walk(root, relative, result) {
  const stat = fs.lstatSync(path.join(root, relative));
  if (stat.isSymbolicLink()) throw new Error(`Symlink rejected: ${relative}`);
  if (stat.isDirectory()) {
    for (const name of fs.readdirSync(path.join(root, relative)).sort()) {
      if (name.startsWith('.')) throw new Error(`Hidden distribution entry: ${name}`);
      walk(root, `${relative}/${name}`, result);
    }
  } else {
    if (!stat.isFile()) throw new Error(`Special distribution entry: ${relative}`);
    if (!/^[A-Za-z0-9_./-]+$/.test(relative)) throw new Error('Unsafe archive path');
    const extension = path.extname(relative);
    const allowed = /^(src|front)\//.test(relative) ? ['.php']
      : relative.startsWith('templates/') ? ['.twig']
      : relative.startsWith('docs/') ? (relative === 'docs/evidence/iteration-01.txt' ? ['.txt'] : ['.md'])
      : relative.startsWith('screenshots/') ? ['.png']
      : ['public/js/connections.js', 'public/js/plugin-links.js', 'public/js/ticket-flow.js'].includes(relative) ? ['.js']
      : relative.startsWith('public/') ? ['.svg', '.png'] : ['.po', '.pot', '.mo'];
    if (!allowed.includes(extension)) throw new Error(`Unexpected runtime file: ${relative}`);
    result.push(relative);
  }
}

export function inventory(root = ROOT) {
  const manifest = JSON.parse(regular(root, 'composer.json'));
  const runtime = Object.keys(manifest.require).filter(name => !['php', 'php-64bit'].includes(name) && !name.startsWith('ext-'));
  if (runtime.length) throw new Error('Runtime dependencies require a reviewed vendor packaging policy');
  const paths = [...FILES];
  for (const dir of DIRECTORIES) walk(root, dir, paths);
  return paths.sort().map(name => ({ name, bytes: regular(root, name) }));
}

function tarEntry(name, bytes, epoch) {
  if (Buffer.byteLength(name) > 100) throw new Error(`Tar path exceeds portable limit: ${name}`);
  const header = Buffer.alloc(512);
  const write = (value, offset, length) => header.write(value, offset, length, 'ascii');
  const octal = (value, length) => {
    const digits = value.toString(8);
    if (digits.length >= length) throw new Error('Tar numeric field overflow');
    return digits.padStart(length - 1, '0') + '\0';
  };
  write(name, 0, 100);
  write('0000644\0', 100, 8);
  write(octal(0, 8), 108, 8);
  write(octal(0, 8), 116, 8);
  write(octal(bytes.length, 12), 124, 12);
  write(octal(epoch, 12), 136, 12);
  write('        ', 148, 8);
  write('0', 156, 1);
  write('ustar\0', 257, 6);
  write('00', 263, 2);
  const sum = header.reduce((total, byte) => total + byte, 0);
  write(sum.toString(8).padStart(6, '0') + '\0 ', 148, 8);
  return Buffer.concat([header, bytes, Buffer.alloc((512 - bytes.length % 512) % 512)]);
}

export function buildCandidate(root = ROOT, epoch = 0) {
  if (!Number.isSafeInteger(epoch) || epoch < 0) throw new Error('Invalid SOURCE_DATE_EPOCH');
  const entries = inventory(root);
  const source = entries.find(entry => entry.name === 'setup.php').bytes.toString('utf8');
  const version = source.match(/define\('PLUGIN_DEVOPSBRIDGE_VERSION', '([0-9]+\.[0-9]+\.[0-9]+(?:-[a-zA-Z0-9.]+)?)'\)/)?.[1];
  if (!version) throw new Error('Version constant missing');
  const runtime = entries.filter(entry => /^(src\/|front\/|templates\/|locales\/|public\/|setup\.php$|hook\.php$|logo\.png$)/.test(entry.name));
  const runtimeManifest = Buffer.from(runtime.map(entry => `${digest(entry.bytes)}  ${entry.name}\n`).join(''));
  const bom = {
    bomFormat: 'CycloneDX', specVersion: '1.6', version: 1,
    metadata: { component: { type: 'application', name: 'devopsbridge', version,
      licenses: [{ license: { id: 'GPL-3.0-or-later' } }],
      properties: [{ name: 'devopsbridge:qualification', value: 'unqualified QA candidate' }] } },
    components: entries.map(entry => ({ type: 'file', 'bom-ref': `file:${entry.name}`, name: entry.name,
      hashes: [{ alg: 'SHA-256', content: digest(entry.bytes) }] })),
  };
  const sbom = Buffer.from(JSON.stringify(bom, null, 2) + '\n');
  const content = [...entries, { name: 'RUNTIME-SHA256SUMS', bytes: runtimeManifest },
    { name: 'sbom.cdx.json', bytes: sbom }].sort((a, b) => a.name < b.name ? -1 : a.name > b.name ? 1 : 0);
  const tar = Buffer.concat([...content.map(entry => tarEntry(`devopsbridge/${entry.name}`, entry.bytes, epoch)), Buffer.alloc(1024)]);
  const archive = gzipSync(tar, { level: 9 });
  archive[9] = 255; // Normalize gzip OS metadata across build hosts.
  return { version, archive, runtimeManifest, sbom };
}

if (process.argv[1] && path.resolve(process.argv[1]) === fileURLToPath(import.meta.url)) {
  const args = process.argv.slice(2);
  if (args.length > 1 || (args.length === 1 && !/^--candidate-id=[a-z0-9][a-z0-9-]{0,63}$/.test(args[0]))) {
    throw new Error('Usage: package.mjs [--candidate-id=reviewed-name]');
  }
  const candidate = buildCandidate(ROOT, Number(process.env.SOURCE_DATE_EPOCH ?? '0'));
  const output = args.length ? path.join(ROOT, 'dist', args[0].slice('--candidate-id='.length)) : path.join(ROOT, 'dist');
  fs.mkdirSync(output, { recursive: true });
  const filename = `glpi-devopsbridge-${candidate.version}.tar.gz`;
  for (const name of [filename, 'SHA256SUMS', 'RUNTIME-SHA256SUMS', 'sbom.cdx.json']) {
    if (fs.existsSync(path.join(output, name))) throw new Error(`Refusing to overwrite candidate asset: ${name}`);
  }
  fs.writeFileSync(path.join(output, filename), candidate.archive, { flag: 'wx' });
  fs.writeFileSync(path.join(output, 'SHA256SUMS'), `${digest(candidate.archive)}  ${filename}\n`, { flag: 'wx' });
  fs.writeFileSync(path.join(output, 'RUNTIME-SHA256SUMS'), candidate.runtimeManifest, { flag: 'wx' });
  fs.writeFileSync(path.join(output, 'sbom.cdx.json'), candidate.sbom, { flag: 'wx' });
  console.log(`Built unqualified QA candidate: ${path.relative(ROOT, path.join(output, filename))}`);
}
