<?php

use PHPUnit\Framework\TestCase;

/**
 * CML::textSearch (BM25) dan CML_Text_Stemmer_Indonesian (Sastrawi).
 */
class MLTextSearchTest extends TestCase {
    public function testIndonesianStemmerReturnsRootWord() {
        $this->assertSame('ubah', CML_Text_Stemmer_Indonesian::stem('mengubah'));
        $this->assertSame('punya', CML_Text_Stemmer_Indonesian::stem('mempunyai'));
        $this->assertSame('jual', CML_Text_Stemmer_Indonesian::stem('penjualan'));
    }

    public function testSearchRanksMatchingDocumentFirst() {
        $index = CML::textSearch([
            'stock' => 'Stok barang berkurang saat penjualan disimpan.',
            'recipe' => ['title' => 'Resep produk', 'text' => 'Isi bahan di tab Resep supaya stok bahan ikut berkurang.'],
            'printer' => 'Hubungkan printer struk lewat bluetooth.',
        ], ['stemmer' => 'id']);
        $this->assertSame(3, $index->count());
        $this->assertSame('recipe', array_key_first($index->search('bagaimana mengisi resep produk')));
        $this->assertSame([], $index->search('xyz'));
    }

    public function testStopwordsAndSynonymsApplyToQueryAndDocument() {
        $index = CML::textSearch(['a' => 'Mengubah produk', 'b' => 'Menghapus pelanggan'], [
            'stemmer' => 'id',
            'stopwords' => ['cara'],
            'synonyms' => ['rubah' => 'ubah', 'barang' => 'produk'],
        ]);
        $this->assertSame(['ubah', 'produk'], $index->tokens('cara merubah barang'));
        $this->assertSame('a', array_key_first($index->search('cara merubah barang')));
    }

    public function testExpansionsWidenOnlyTheQuery() {
        $index = CML::textSearch(['staff' => 'Menambah pengguna baru', 'app' => 'Aplikasi kasir di tablet'], [
            'stemmer' => 'id',
            'expansions' => ['kasir' => ['pengguna']],
        ]);
        $this->assertSame(['kasir', 'guna'], $index->queryTerms('kasir'));
        $this->assertArrayHasKey('staff', $index->search('tambah kasir'));
        $this->assertSame(['aplikasi', 'kasir', 'di', 'tablet'], $index->tokens('Aplikasi kasir di tablet'), 'dokumen tidak diperluas');
    }

    public function testIndexSurvivesToArrayRoundTrip() {
        $options = ['stemmer' => 'id'];
        $index = CML::textSearch(['a' => 'laporan penjualan', 'b' => 'pembelian barang'], $options);
        $copy = CML_Text_Search::fromArray($index->toArray(), $options);
        $this->assertSame($index->search('penjualan'), $copy->search('penjualan'));
    }
}
