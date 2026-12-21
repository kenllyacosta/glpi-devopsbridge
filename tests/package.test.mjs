// SPDX-License-Identifier: GPL-3.0-or-later
import test from 'node:test';
import assert from 'node:assert/strict';
import { gunzipSync } from 'node:zlib';
import { createHash } from 'node:crypto';
import { buildCandidate } from '../tools/package.mjs';
import fs from 'node:fs';
import path from 'node:path';
import os from 'node:os';
import { fileURLToPath } from 'node:url';
import { spawnSync } from 'node:child_process';

function fixture(operation) {
  const root = fs.mkdtempSync(path.join(os.tmpdir(), 'devopsbridge-qa-'));
  const source = path.resolve(path.dirname(fileURLToPath(import.meta.url)), '..');
  try {
    for (const name of ['src', 'front', 'templates', 'locales', 'docs', 'public', 'screenshots', 'setup.php', 'hook.php',
      'composer.json', 'composer.lock', 'README.md', 'CHANGELOG.md', 'LICENSE', 'SECURITY.md', 'SUPPORT.md', 'logo.png']) {
      fs.cpSync(path.join(source, name), path.join(root, name), { recursive: true });
    }
    operation(root);
  } finally {
    if (path.dirname(root) !== path.resolve(os.tmpdir()) || !path.basename(root).startsWith('devopsbridge-qa-')) {
      throw new Error('Unsafe temporary cleanup path');
    }
    fs.rmSync(root, { recursive: true });
  }
}

function extract(bytes) {
  const tar = gunzipSync(bytes);
  const files = new Map();
  for (let offset = 0; tar[offset];) {
    const header = tar.subarray(offset, offset + 512);
    const text = (start, end) => header.subarray(start, end).toString('ascii').replace(/\0.*$/s, '').trim();
    const name = text(0, 100);
    const size = parseInt(text(124, 136), 8);
    const recorded = parseInt(text(148, 156), 8);
    const sum = header.reduce((total, value, index) => total + (index >= 148 && index < 156 ? 32 : value), 0);
    assert.equal(sum, recorded, 'Valid tar checksum');
    assert.ok(name.startsWith('devopsbridge/') && !name.includes('..'), 'One safe technical root');
    assert.equal(header[156], 48, 'Only regular files');
    assert.ok(!files.has(name), 'No duplicate path');
    files.set(name, tar.subarray(offset + 512, offset + 512 + size));
    offset += 512 + Math.ceil(size / 512) * 512;
  }
  return files;
}

test('candidate is reproducible and binds every packaged component to exact bytes', () => {
  const first = buildCandidate();
  assert.deepEqual(first.archive, buildCandidate().archive);
  const files = extract(first.archive);
  const bom = JSON.parse(files.get('devopsbridge/sbom.cdx.json'));
  assert.equal(bom.bomFormat, 'CycloneDX');
  assert.equal(bom.specVersion, '1.6');
  assert.equal(bom.metadata.component.version, first.version);
  for (const component of bom.components) {
    const bytes = files.get(`devopsbridge/${component.name}`);
    assert.ok(bytes);
    assert.equal(component.hashes[0].content, createHash('sha256').update(bytes).digest('hex'));
  }
  assert.ok(files.has('devopsbridge/setup.php'));
  assert.ok(files.has('devopsbridge/src/ConfigTab.php'));
  assert.ok(files.has('devopsbridge/RUNTIME-SHA256SUMS'));
  const logo = files.get('devopsbridge/logo.png');
  assert.ok(logo && logo.length < 100000);
  assert.equal(logo.subarray(0, 8).toString('hex'), '89504e470d0a1a0a');
  assert.equal(logo.readUInt32BE(16), 512);
  assert.equal(logo.readUInt32BE(20), 512);
  assert.match(first.runtimeManifest.toString(), /[0-9a-f]{64}  logo\.png\n/);
  for (const name of files.keys()) {
    assert.ok(!/\/(tools|tests|vendor|\.research|\.tools|\.github)\//.test(name));
    assert.ok(!name.endsWith('/devopsbridge.xml'), 'Non-publishable draft XML excluded');
  }
  const lines = first.runtimeManifest.toString().trim().split('\n');
  for (const line of lines) {
    const [hash, name] = line.split('  ');
    assert.equal(hash, createHash('sha256').update(files.get(`devopsbridge/${name}`)).digest('hex'));
  }
});

test('invalid reproducibility timestamps are rejected', () => {
  for (const epoch of [-1, NaN, Infinity, 1.5]) assert.throws(() => buildCandidate(undefined, epoch));
});

test('unreviewed runtime dependencies cannot be silently omitted', () => fixture(root => {
  const composerPath = path.join(root, 'composer.json');
  const composer = JSON.parse(fs.readFileSync(composerPath));
  composer.require['example/runtime'] = '^1.0';
  fs.writeFileSync(composerPath, JSON.stringify(composer));
  assert.throws(() => buildCandidate(root), /dependencies require/);
}));

test('hidden and unexpected runtime files block packaging', () => fixture(root => {
  const unexpected = path.join(root, 'src', 'private.json');
  fs.writeFileSync(unexpected, '{}');
  assert.throws(() => buildCandidate(root), /Unexpected runtime file/);
  fs.unlinkSync(unexpected);
  fs.writeFileSync(path.join(root, 'src', '.env'), 'SYNTHETIC=fixture');
  assert.throws(() => buildCandidate(root), /Hidden distribution entry/);
}));

test('a runtime change changes the manifest and candidate bytes', () => fixture(root => {
  const original = buildCandidate(root);
  fs.appendFileSync(path.join(root, 'src', 'ConfigTab.php'), '\n// Synthetic QA mutation.\n');
  const modified = buildCandidate(root);
  assert.notDeepEqual(original.archive, modified.archive);
  assert.notDeepEqual(original.runtimeManifest, modified.runtimeManifest);
}));

test('corrupted archive bytes do not pass independent decompression', () => {
  const corrupted = Buffer.from(buildCandidate().archive);
  corrupted[corrupted.length - 8] ^= 1;
  assert.throws(() => extract(corrupted));
});

test('symlinked distribution directories are rejected before reading their contents', () => fixture(root => {
  const original = path.join(root, 'docs');
  const target = path.join(root, 'docs-original');
  fs.renameSync(original, target);
  fs.symlinkSync(target, original, process.platform === 'win32' ? 'junction' : 'dir');
  assert.throws(() => buildCandidate(root), /Symlink rejected/);
}));

test('candidate identifiers cannot select arbitrary output paths', () => {
  const root = path.resolve(path.dirname(fileURLToPath(import.meta.url)), '..');
  for (const value of ['--candidate-id=../escape', '--candidate-id=C:\\temp', '--output=/tmp']) {
    const result = spawnSync(process.execPath, ['tools/package.mjs', value], { cwd: root, encoding: 'utf8' });
    assert.notEqual(result.status, 0);
    assert.match(result.stderr, /Usage:/);
  }
});

test('installed verifier rejects extra, missing and modified files', () => fixture(root => {
  const candidate = buildCandidate(root);
  const archive = path.join(root, 'qa-candidate.tar.gz');
  fs.writeFileSync(archive, candidate.archive);
  const installed = path.join(root, 'installed');
  for (const [name, bytes] of extract(candidate.archive)) {
    const file = path.join(installed, name);
    fs.mkdirSync(path.dirname(file), { recursive: true });
    fs.writeFileSync(file, bytes);
  }
  const plugin = path.join(installed, 'devopsbridge');
  const verifier = fileURLToPath(new URL('../tools/verify-installed.py', import.meta.url));
  const verify = () => spawnSync(process.platform === 'win32' ? 'python' : 'python3', [verifier, plugin, archive], { encoding: 'utf8' });
  const original = verify();
  assert.equal(original.status, 0, original.stderr);
  assert.match(original.stdout, /no extra files or links/);
  const extra = path.join(plugin, 'src', 'stale.php');
  fs.writeFileSync(extra, '<?php // synthetic stale runtime file');
  assert.equal(verify().status, 1);
  fs.unlinkSync(extra);
  const existing = path.join(plugin, 'src', 'ConfigTab.php');
  fs.appendFileSync(existing, '\n// Synthetic installed-byte change.\n');
  assert.equal(verify().status, 1);
  fs.unlinkSync(existing);
  assert.equal(verify().status, 1);
}));

test('installed verifier rejects symbolic directory replacements', () => fixture(root => {
  const candidate = buildCandidate(root);
  const archive = path.join(root, 'qa-candidate.tar.gz');
  fs.writeFileSync(archive, candidate.archive);
  const plugin = path.join(root, 'installed', 'devopsbridge');
  fs.mkdirSync(plugin, { recursive: true });
  const target = path.join(root, 'synthetic-front');
  fs.mkdirSync(target);
  fs.symlinkSync(target, path.join(plugin, 'front'), process.platform === 'win32' ? 'junction' : 'dir');
  const verifier = fileURLToPath(new URL('../tools/verify-installed.py', import.meta.url));
  const result = spawnSync(process.platform === 'win32' ? 'python' : 'python3', [verifier, plugin, archive], { encoding: 'utf8' });
  assert.equal(result.status, 1);
}));
