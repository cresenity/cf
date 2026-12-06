<?php

/**
 * Stemmer Bahasa Indonesia (Sastrawi), kamus dimuat sekali per proses.
 */
class CML_Text_Stemmer_Indonesian {
    /**
     * @var null|\Sastrawi\Stemmer\StemmerInterface
     */
    protected static $stemmer;

    /**
     * Kata dasar dari satu kata, mis. "mengubah" => "ubah".
     *
     * @param string $word
     *
     * @return string
     */
    public static function stem($word) {
        return static::stemmer()->stem((string) $word);
    }

    /**
     * @return \Sastrawi\Stemmer\StemmerInterface
     */
    public static function stemmer() {
        if (static::$stemmer === null) {
            $file = DOCROOT . 'system' . DS . 'vendor' . DS . 'Sastrawi' . DS . 'data' . DS . 'kata-dasar.txt';
            $words = array_filter(array_map('trim', explode("\n", (string) file_get_contents($file))));
            static::$stemmer = new \Sastrawi\Stemmer\CachedStemmer(
                new \Sastrawi\Stemmer\Cache\ArrayCache(),
                new \Sastrawi\Stemmer\Stemmer(new \Sastrawi\Dictionary\ArrayDictionary($words))
            );
        }

        return static::$stemmer;
    }
}
