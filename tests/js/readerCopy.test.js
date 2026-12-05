import { test } from 'node:test';
import assert from 'node:assert/strict';
import { formatReaderCopy } from '../../resources/js/utils/readerCopy.js';

const source = {
    title: 'Judul buku',
    writer: 'Nama penulis',
    applicationName: 'Perpustakaan',
    origin: 'https://library.example',
};

test('preserves selected text and appends the source', () => {
    const result = formatReaderCopy('Satu dua\n  tiga', source);
    assert.equal(result.limited, false);
    assert.equal(result.text, 'Satu dua\n  tiga\n\nSumber: Perpustakaan\nJudul: Judul buku\nPenulis: Nama penulis\nDomain: https://library.example');
});

test('limits only excerpts longer than 50 words', () => {
    const words = Array.from({ length: 51 }, (_, i) => `kata${i + 1}`);
    const exact = formatReaderCopy(words.slice(0, 50).join(' '), source);
    const over = formatReaderCopy(words.join('\n'), source);
    assert.equal(exact.limited, false);
    assert.equal(over.limited, true);
    assert.equal(over.text.split('\n\n')[0], words.slice(0, 50).join('\n'));
    assert.ok(!over.text.includes('kata51'));
});
