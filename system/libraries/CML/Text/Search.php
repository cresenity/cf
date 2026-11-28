<?php

/**
 * Indeks pencarian teks BM25 di memori, untuk mengambil beberapa dokumen paling relevan dari kumpulan kecil-menengah.
 */
class CML_Text_Search {
    /**
     * @var array{stemmer: null|string|callable, stopwords: string[], synonyms: array<string, string>, expansions: array<string, string[]>, titleWeight: int, k1: float, b: float}
     */
    protected $options;

    /**
     * @var array<int|string, array<string, int>>
     */
    protected $termFrequencies = [];

    /**
     * @var array<int|string, int>
     */
    protected $lengths = [];

    /**
     * @var array<string, int>
     */
    protected $documentFrequencies = [];

    /**
     * @var array<string, string>
     */
    protected $stemCache = [];

    /**
     * @param array<int|string, string|array{title?: string, text?: string}> $documents
     * @param array                                                          $options   stemmer ('id' atau callable), stopwords, synonyms, expansions (istilah tambahan hanya untuk query), titleWeight, k1, b
     */
    public function __construct(array $documents = [], array $options = []) {
        $this->options = array_merge([
            'stemmer' => null,
            'stopwords' => [],
            'synonyms' => [],
            'expansions' => [],
            'titleWeight' => 3,
            'k1' => 1.2,
            'b' => 0.75,
        ], $options);
        $this->options['stopwords'] = array_flip(array_map('mb_strtolower', $this->options['stopwords']));
        foreach ($documents as $key => $document) {
            $this->add($key, $document);
        }
    }

    /**
     * @param int|string                                  $key
     * @param string|array{title?: string, text?: string} $document
     *
     * @return $this
     */
    public function add($key, $document) {
        if (is_array($document)) {
            $title = $this->tokens(carr::get($document, 'title', ''));
            $tokens = $this->tokens(carr::get($document, 'text', ''));
            for ($i = 0; $i < (int) $this->options['titleWeight']; $i++) {
                $tokens = array_merge($tokens, $title);
            }
        } else {
            $tokens = $this->tokens($document);
        }
        if (isset($this->termFrequencies[$key])) {
            foreach (array_keys($this->termFrequencies[$key]) as $term) {
                $this->documentFrequencies[$term]--;
            }
        }
        $this->termFrequencies[$key] = array_count_values($tokens);
        $this->lengths[$key] = count($tokens);
        foreach (array_keys($this->termFrequencies[$key]) as $term) {
            $this->documentFrequencies[$term] = carr::get($this->documentFrequencies, $term, 0) + 1;
        }

        return $this;
    }

    /**
     * Skor BM25 dokumen yang memuat istilah pencarian, terurut menurun.
     *
     * @param string $query
     * @param int    $limit
     *
     * @return array<int|string, float>
     */
    public function search($query, $limit = 10) {
        $terms = $this->queryTerms($query);
        $count = count($this->lengths);
        if (!$terms || !$count) {
            return [];
        }
        $avgLength = max(1, array_sum($this->lengths) / $count);
        $k1 = (float) $this->options['k1'];
        $b = (float) $this->options['b'];
        $scores = [];
        foreach ($this->termFrequencies as $key => $frequencies) {
            $score = 0.0;
            foreach ($terms as $term) {
                if (!isset($frequencies[$term])) {
                    continue;
                }
                $df = $this->documentFrequencies[$term];
                $idf = log(1 + ($count - $df + 0.5) / ($df + 0.5));
                $tf = $frequencies[$term];
                $score += $idf * $tf * ($k1 + 1) / ($tf + $k1 * (1 - $b + $b * $this->lengths[$key] / $avgLength));
            }
            if ($score > 0) {
                $scores[$key] = $score;
            }
        }
        arsort($scores);

        return array_slice($scores, 0, max(1, (int) $limit), true);
    }

    /**
     * Istilah teks setelah huruf kecil, buang stopword, sinonim, dan stemming.
     *
     * @param string $text
     *
     * @return string[]
     */
    public function tokens($text) {
        preg_match_all('/[\p{L}\p{N}]+/u', mb_strtolower((string) $text), $matches);
        $tokens = [];
        foreach ($matches[0] as $word) {
            if (isset($this->options['stopwords'][$word])) {
                continue;
            }
            $term = $this->stem(carr::get($this->options['synonyms'], $word, $word));
            $term = carr::get($this->options['synonyms'], $term, $term);
            if ($term !== '' && !isset($this->options['stopwords'][$term])) {
                $tokens[] = $term;
            }
        }

        return $tokens;
    }

    /**
     * Istilah query: tokens() ditambah expansions-nya, tanpa duplikat.
     *
     * @param string $query
     *
     * @return string[]
     */
    public function queryTerms($query) {
        $terms = [];
        foreach ($this->tokens($query) as $term) {
            $terms[] = $term;
            foreach ((array) carr::get($this->options['expansions'], $term, []) as $extra) {
                $terms = array_merge($terms, $this->tokens($extra));
            }
        }

        return array_values(array_unique($terms));
    }

    /**
     * @return int
     */
    public function count() {
        return count($this->lengths);
    }

    /**
     * Isi indeks untuk disimpan ke cache; kembalikan dengan fromArray() memakai opsi yang sama.
     *
     * @return array
     */
    public function toArray() {
        return [
            'termFrequencies' => $this->termFrequencies,
            'lengths' => $this->lengths,
            'documentFrequencies' => $this->documentFrequencies,
        ];
    }

    /**
     * @param array $data    hasil toArray()
     * @param array $options
     *
     * @return static
     */
    public static function fromArray(array $data, array $options = []) {
        $index = new static([], $options);
        $index->termFrequencies = (array) carr::get($data, 'termFrequencies', []);
        $index->lengths = (array) carr::get($data, 'lengths', []);
        $index->documentFrequencies = (array) carr::get($data, 'documentFrequencies', []);

        return $index;
    }

    /**
     * @param string $word
     *
     * @return string
     */
    protected function stem($word) {
        $stemmer = $this->options['stemmer'];
        if ($stemmer === null || ctype_digit($word)) {
            return $word;
        }
        if (!isset($this->stemCache[$word])) {
            $this->stemCache[$word] = $stemmer === 'id'
                ? CML_Text_Stemmer_Indonesian::stem($word)
                : (string) call_user_func($stemmer, $word);
        }

        return $this->stemCache[$word];
    }
}
