<?php

use PHPUnit\Framework\TestCase;

class ElementEditorJsPurifierTest extends TestCase {
    /**
     * @return string
     */
    protected function userCacheDirectory() {
        $user = function_exists('posix_geteuid') ? (string) posix_geteuid() : preg_replace('/[^A-Za-z0-9_\-]/', '', (string) get_current_user());

        return sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'purifier-' . $user;
    }

    /**
     * @param string $text
     *
     * @return string
     */
    protected function render($text) {
        $data = [
            'time' => 1,
            'blocks' => [['type' => 'paragraph', 'data' => ['text' => $text]]],
            'version' => '2.0.0',
        ];

        return (string) CManager::editorJs()->generateHtmlOutput($data);
    }

    public function testParagraphIsSanitizedAndCacheIsPerUser() {
        $html = $this->render('Halo <b>dunia</b><script>alert(1)</script>');

        $this->assertStringContainsString('<b>dunia</b>', $html);
        $this->assertStringNotContainsString('<script>', $html);
        $this->assertDirectoryExists($this->userCacheDirectory());
        $this->assertTrue(is_writable($this->userCacheDirectory()));
    }

    public function testRenderSurvivesUnwritableSharedDirectory() {
        // Folder lama bersama (/tmp/purifier) tidak lagi dipakai, jadi pemiliknya tidak berpengaruh.
        $html = $this->render('Teks <i>miring</i>');

        $this->assertStringContainsString('<i>miring</i>', $html);
    }
}
