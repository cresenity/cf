<?php
use PHPUnit\Framework\TestCase;

/**
 * Kolektor yang menangkap put()/push alih-alih menulis berkas atau membuka socket.
 */
class UjiDebug_DeprecatedCollector extends CDebug_Collector_Deprecated {
    /**
     * @var array
     */
    public $stored = [];

    /**
     * @var array
     */
    public $pushed = [];

    /**
     * @var bool
     */
    public $pushSucceeds = true;

    /**
     * @var bool
     */
    public $failPut = false;

    /**
     * @var int berapa kali payload lengkap disusun
     */
    public $built = 0;

    /**
     * @var bool anggap request web (push ditunda)
     */
    public $deferWeb = false;

    /**
     * @var int
     */
    public $finished = 0;

    /**
     * @var null|CCache_Repository cache klaim laporan; null = cache array baru per instance
     */
    public $cache;

    /**
     * @var bool lemparkan exception dari cache klaim
     */
    public $failCache = false;

    protected function reportCache() {
        if ($this->failCache) {
            throw new RuntimeException('cache mati');
        }
        if ($this->cache === null) {
            $this->cache = new CCache_Repository(new CCache_Driver_ArrayDriver());
        }

        return $this->cache;
    }

    public function put($data) {
        if ($this->failPut) {
            throw new RuntimeException('disk penuh');
        }
        $this->stored[] = $data;

        return true;
    }

    protected function pushToDevcloud($data, $url) {
        $this->pushed[] = ['url' => $url, 'data' => $data];

        return $this->pushSucceeds;
    }

    protected function buildData($message, array $context, array $resolvedFrames) {
        $this->built++;

        return parent::buildData($message, $context, $resolvedFrames);
    }

    protected function shouldDeferDispatch($pushConfigKey) {
        return $this->deferWeb ? (bool) CF::config($pushConfigKey) : parent::shouldDeferDispatch($pushConfigKey);
    }

    protected function finishRequest() {
        $this->finished++;
    }
}

/**
 * Kolektor yang merekam argumen sendPushRequest() tanpa membuka socket.
 */
class UjiDebug_DeprecatedPushCollector extends CDebug_Collector_Deprecated {
    /**
     * @var array
     */
    public $requests = [];

    /**
     * @var bool
     */
    public $awaitable = true;

    protected function sendPushRequest($data, $url, $responseTimeout = null, $connectTimeout = 0.3) {
        $this->requests[] = ['responseTimeout' => $responseTimeout, 'connectTimeout' => $connectTimeout];

        return true;
    }

    protected function canAwaitPushResponse() {
        return $this->awaitable;
    }

    public function push($data, $url) {
        return $this->pushToDevcloud($data, $url);
    }

    public static function successful($statusLine) {
        return static::isSuccessfulStatusLine($statusLine);
    }
}

/**
 * Fungsi "deprecated" uji: memanggil CF::deprecated() seperti method framework yang ditandai @deprecated.
 */
class UjiDebug_LegacyApi {
    public static function oldWay() {
        CF::deprecated('UjiDebug_LegacyApi::oldWay', 'UjiDebug_LegacyApi::newWay()', '1.9');

        return 'lama';
    }

    public function oldMethod($message) {
        CDebug::collector()->collectDeprecated($message);
    }
}

/**
 * CDebug_Collector_Deprecated: dedupe per pemanggil, payload terstruktur, push lalu fallback berkas,
 * dimatikan lewat config, dan tidak pernah melempar.
 */
class DeprecatedCollectorTest extends TestCase {
    /**
     * @var UjiDebug_DeprecatedCollector
     */
    protected $collector;

    /**
     * @var array
     */
    protected $originalConfig = [];

    protected function setUp(): void {
        foreach (['collector.deprecated', 'collector.deprecatedPush', 'collector.deprecatedLimit', 'collector.deprecatedThrottle'] as $key) {
            $this->originalConfig[$key] = CConfig::repository()->get($key);
        }
        CConfig::repository()->set('collector.deprecated', true);
        CConfig::repository()->set('collector.deprecatedPush', false);
        CConfig::repository()->set('collector.deprecatedLimit', 50);
        CConfig::repository()->set('collector.deprecatedThrottle', 3600);
        $this->collector = new UjiDebug_DeprecatedCollector();
        $property = new ReflectionProperty(CDebug_CollectorManager::class, 'deprecated');
        $property->setAccessible(true);
        $property->setValue(CDebug::collector(), $this->collector);
    }

    protected function tearDown(): void {
        foreach ($this->originalConfig as $key => $value) {
            CConfig::repository()->set($key, $value);
        }
        $property = new ReflectionProperty(CDebug_CollectorManager::class, 'deprecated');
        $property->setAccessible(true);
        $property->setValue(CDebug::collector(), null);
    }

    public function testCfDeprecatedRecordsTheApiAndTheCallerOutsideTheFramework() {
        $line = __LINE__ + 1;
        UjiDebug_LegacyApi::oldWay();

        $this->assertCount(1, $this->collector->stored);
        $data = $this->collector->stored[0];
        $this->assertSame('Deprecated', $data['error']);
        $this->assertSame('UjiDebug_LegacyApi::oldWay', $data['api']);
        $this->assertSame('UjiDebug_LegacyApi::newWay()', $data['replacement']);
        $this->assertSame('1.9', $data['since']);
        $this->assertSame('UjiDebug_LegacyApi::oldWay sudah deprecated sejak 1.9, pakai UjiDebug_LegacyApi::newWay()', $data['message']);
        $this->assertSame('UjiDebug_LegacyApi::oldWay', $data['deprecatedIn'], 'fungsi deprecated = frame pertama setelah kolektor');
        $this->assertSame(__FILE__, $data['file'], 'pemanggil = berkas di luar system/');
        $this->assertSame($line, $data['line']);
        $this->assertTrue($data['isCli']);
        $this->assertSame(CF::version(), $data['CFVersion']);
        $this->assertNotEmpty($data['uuid']);
        $this->assertSame('UjiDebug_LegacyApi::oldWay (' . __FILE__ . ':' . $line . ')', json_decode($data['trace'], true)[0], 'trace ringkas: fungsi (berkas:baris)');
        $this->assertArrayHasKey('datetime', $data);
    }

    public function testCollectDeprecatedWithAMessageOnlyDerivesTheApiFromTheDeprecatedFunction() {
        (new UjiDebug_LegacyApi())->oldMethod('oldMethod tidak dipakai lagi');

        $data = $this->collector->stored[0];
        $this->assertSame('UjiDebug_LegacyApi->oldMethod', $data['api']);
        $this->assertSame('UjiDebug_LegacyApi->oldMethod', $data['deprecatedIn']);
        $this->assertSame('oldMethod tidak dipakai lagi', $data['message']);
        $this->assertNull($data['replacement']);
        $this->assertSame(__FILE__, $data['file']);
    }

    public function testSameCallSiteIsCollectedOnceButDifferentLinesAreDistinct() {
        for ($i = 0; $i < 3; $i++) {
            UjiDebug_LegacyApi::oldWay();
        }
        $this->assertCount(1, $this->collector->stored, 'baris pemanggil yang sama = satu entri per proses');

        UjiDebug_LegacyApi::oldWay();
        $this->assertCount(2, $this->collector->stored, 'baris berbeda = entri baru');

        $this->collector->flush();
        UjiDebug_LegacyApi::oldWay();
        $this->assertCount(3, $this->collector->stored, 'flush() melupakan yang sudah dikumpulkan');
    }

    public function testLimitCapsUniqueEntriesPerProcess() {
        CConfig::repository()->set('collector.deprecatedLimit', 2);
        (new UjiDebug_LegacyApi())->oldMethod('a');
        (new UjiDebug_LegacyApi())->oldMethod('b');
        (new UjiDebug_LegacyApi())->oldMethod('c');

        $this->assertCount(2, $this->collector->stored);
    }

    public function testDisabledByConfig() {
        CConfig::repository()->set('collector.deprecated', false);
        $this->assertSame('lama', UjiDebug_LegacyApi::oldWay());
        $this->assertNull($this->collector->collect('x'));
        $this->assertSame([], $this->collector->stored);
        $this->assertSame([], $this->collector->pushed);
    }

    public function testPushToDevcloudTakesPrecedenceAndFallsBackToTheFile() {
        CConfig::repository()->set('collector.deprecatedPush', 'https://devcloud.test/v1/deprecations');
        UjiDebug_LegacyApi::oldWay();
        $this->assertCount(1, $this->collector->pushed);
        $this->assertSame('https://devcloud.test/v1/deprecations', $this->collector->pushed[0]['url']);
        $this->assertSame('UjiDebug_LegacyApi::oldWay', $this->collector->pushed[0]['data']['api']);
        $this->assertSame([], $this->collector->stored, 'push berhasil → tidak ditulis ke berkas');

        $this->collector->pushSucceeds = false;
        (new UjiDebug_LegacyApi())->oldMethod('gagal push');
        $this->assertCount(2, $this->collector->pushed);
        $this->assertCount(1, $this->collector->stored, 'push gagal → fallback berkas');
    }

    public function testCollectorNeverThrows() {
        $this->collector->failPut = true;
        $this->assertNull($this->collector->collect('apa pun'));
        $this->assertSame('lama', UjiDebug_LegacyApi::oldWay(), 'API yang deprecated tetap berjalan walau kolektor gagal');
    }

    public function testCemailSenderAndLinkedinDriverReportThemselves() {
        $originalSwitch = CConfig::repository()->get('email.legacy_sender_via_mailer');
        CConfig::repository()->set('email.legacy_sender_via_mailer', false);

        try {
            CEmail::sender(['driver' => 'null']);
            CEmail::sender(['smtp_host' => 'smtp.sendgrid.net', 'smtp_password' => 'k']);
            CSocialLogin::driver('linkedin', ['client_id' => 'a', 'client_secret' => 'b', 'redirect' => 'https://cb']);
        } finally {
            CConfig::repository()->set('email.legacy_sender_via_mailer', $originalSwitch);
        }

        $apis = array_column($this->collector->stored, 'api');
        $this->assertSame(['CEmail::sender', 'CEmail_Driver_NullDriver', 'CEmail::sender', 'CEmail_Config smtp_* options', 'CEmail_Driver_SendGridDriver', 'CSocialLogin driver linkedin'], $apis, 'fasad (per baris pemanggil), driver lama yang benar-benar dipakai, dan bentuk config smtp_* masing-masing dilaporkan');
        $this->assertSame('CEmail::mailer()', $this->collector->stored[0]['replacement']);
        $this->assertSame("CEmail::mailer() dengan transport 'sendgrid' (atau email.legacy_sender_via_mailer)", $this->collector->stored[4]['replacement']);
        foreach ([0, 1, 2, 3, 4, 5] as $i) {
            $this->assertSame(__FILE__, $this->collector->stored[$i]['file'], 'entri #' . $i . ': walau lewat beberapa lapis framework, pemanggil yang dicatat tetap kode di luar system/');
        }
        $this->assertSame('CSocialLogin_DriverManager->createLinkedinDriver', $this->collector->stored[5]['deprecatedIn']);
        $this->assertSame('CEmail_Factory::createDriver', $this->collector->stored[1]['deprecatedIn']);
        $this->assertSame('CEmail_Config->reformatOptions', $this->collector->stored[3]['deprecatedIn']);
    }

    public function testSenderThroughTheMailerAdapterOnlyReportsTheFacade() {
        $originalSwitch = CConfig::repository()->get('email.legacy_sender_via_mailer');
        CConfig::repository()->set('email.legacy_sender_via_mailer', true);

        try {
            CEmail::sender(['driver' => 'null']);
        } finally {
            CConfig::repository()->set('email.legacy_sender_via_mailer', $originalSwitch);
            CEmail_Sender_MailerDriver::forgetMailers();
        }

        $this->assertSame(['CEmail::sender'], array_column($this->collector->stored, 'api'), 'adaptor bukan jalur deprecated, hanya fasadnya yang dilaporkan');
    }

    public function testFileFallbackWritesOneJsonLinePerEntryUnderTempCollectorDeprecated() {
        // collector asli memakai cache asli; tanpa ini run kedua dalam sejam ter-throttle
        CConfig::repository()->set('collector.deprecatedThrottle', 0);
        $real = new CDebug_Collector_Deprecated();
        $path = DOCROOT . 'temp' . DS . 'collector' . DS . 'deprecated' . DS . date('Ymd') . '.txt';
        $before = is_file($path) ? count(file($path)) : 0;
        $property = new ReflectionProperty(CDebug_CollectorManager::class, 'deprecated');
        $property->setAccessible(true);
        $property->setValue(CDebug::collector(), $real);

        UjiDebug_LegacyApi::oldWay();

        $this->assertFileExists($path);
        $lines = file($path, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
        $this->assertCount($before + 1, $lines);
        $decoded = json_decode(end($lines), true);
        $this->assertSame('UjiDebug_LegacyApi::oldWay', $decoded['api']);
        $this->assertSame(__FILE__, $decoded['file']);
    }

    public function testAppRenderCalledFromAppCodeIsDeprecatedButToHtmlAndToResponseAreNot() {
        CApp::resetInstances();
        $line = __LINE__ + 1;
        $html = CApp::instance()->render();

        $this->assertIsString($html);
        $this->assertCount(1, $this->collector->stored);
        $this->assertSame('CApp::render()', $this->collector->stored[0]['api']);
        $this->assertSame(__FILE__, $this->collector->stored[0]['file']);
        $this->assertSame($line, $this->collector->stored[0]['line']);

        CApp::resetInstances();
        $this->assertSame($html, CApp::instance()->toHtml(), 'toHtml() = isi render() yang sama');
        CApp::resetInstances();
        $response = CApp::instance()->toResponse(c::request());
        $this->assertInstanceOf(Symfony\Component\HttpFoundation\Response::class, $response);
        $this->assertCount(1, $this->collector->stored, 'toHtml() dan return $app; (toResponse dari system/) tidak tercatat');
        CApp::resetInstances();
    }

    public function testARepeatedCallSiteDoesNotBuildThePayloadAgain() {
        for ($i = 0; $i < 3; $i++) {
            UjiDebug_LegacyApi::oldWay();
        }

        $this->assertCount(1, $this->collector->stored);
        $this->assertSame(1, $this->collector->built, 'dedup sebelum uuid/konteks app & request disusun');
    }

    public function testPushIsSentAfterTheResponseOnAWebRequest() {
        CConfig::repository()->set('collector.deprecatedPush', 'https://devcloud.test/v1/deprecations');
        $this->collector->deferWeb = true;

        UjiDebug_LegacyApi::oldWay();
        $this->assertSame([], $this->collector->pushed, 'tidak ada koneksi di tengah request');
        $this->assertSame(0, $this->collector->finished);

        $this->collector->dispatchPending();
        $this->assertSame(1, $this->collector->finished, 'respons ditutup dulu');
        $this->assertCount(1, $this->collector->pushed);
        $this->assertSame('UjiDebug_LegacyApi::oldWay', $this->collector->pushed[0]['data']['api']);

        $this->collector->dispatchPending();
        $this->assertCount(1, $this->collector->pushed, 'antrean dikosongkan');
    }

    public function testWithoutPushTheFileIsWrittenRightAway() {
        $this->collector->deferWeb = true;

        UjiDebug_LegacyApi::oldWay();
        $this->assertCount(1, $this->collector->stored, 'tulis berkas murah, tidak ditunda');
        $this->assertSame(0, $this->collector->finished);
    }

    public function testCManagerLangCalledFromAppCodeIsDeprecatedButNotThroughClang() {
        $line = __LINE__ + 1;
        CManager::lang();

        $this->assertCount(1, $this->collector->stored);
        $this->assertSame('CManager::lang', $this->collector->stored[0]['api']);
        $this->assertSame($line, $this->collector->stored[0]['line']);

        //clang::__ (system/helpers) memanggil CManager::lang(): hanya clang::__ sendiri yang tercatat
        clang::__('x');
        $this->assertSame(['CManager::lang', 'clang::__'], array_column($this->collector->stored, 'api'));
    }

    public function testSameLocationIsReportedOncePerThrottleWindowAcrossRequests() {
        $shared = new CCache_Repository(new CCache_Driver_ArrayDriver());
        $requests = [];
        for ($i = 0; $i < 2; $i++) {
            $collector = new UjiDebug_DeprecatedCollector();
            $collector->cache = $shared;
            $requests[] = $collector->collect('lama', ['api' => 'UjiDebug_LegacyApi::shared']);
        }
        $this->assertNotNull($requests[0], 'request pertama melapor');
        $this->assertNull($requests[1], 'request berikutnya dalam selang throttle dilewati');

        CConfig::repository()->set('collector.deprecatedThrottle', 0);
        $collector = new UjiDebug_DeprecatedCollector();
        $collector->cache = $shared;
        $this->assertNotNull($collector->collect('lama', ['api' => 'UjiDebug_LegacyApi::shared']), 'throttle 0 = tiap proses melapor');
    }

    public function testABrokenCacheDoesNotSilenceTheCollector() {
        $this->collector->failCache = true;
        $this->assertNotNull($this->collector->collect('lama', ['api' => 'UjiDebug_LegacyApi::cacheDown']));
        $this->assertCount(1, $this->collector->stored);
    }

    public function testPushWaitsForTheStatusOnlyWhenNobodyIsWaitingOnTheResponse() {
        $collector = new UjiDebug_DeprecatedPushCollector();
        $collector->push(['message' => 'x'], 'https://devcloud.test/v1/deprecations');
        $collector->awaitable = false;
        $collector->push(['message' => 'x'], 'https://devcloud.test/v1/deprecations');

        $this->assertSame(3, $collector->requests[0]['responseTimeout'], 'CLI / respons sudah ditutup: tunggu status');
        $this->assertNull($collector->requests[1]['responseTimeout'], 'request web yang masih terbuka: kirim lalu tutup');
    }

    public function testOnlyA2xxStatusCountsAsDelivered() {
        $this->assertTrue(UjiDebug_DeprecatedPushCollector::successful("HTTP/1.1 204 No Content\r\n"));
        $this->assertTrue(UjiDebug_DeprecatedPushCollector::successful("HTTP/2 200\r\n"));
        $this->assertFalse(UjiDebug_DeprecatedPushCollector::successful("HTTP/1.1 401 Unauthorized\r\n"));
        $this->assertFalse(UjiDebug_DeprecatedPushCollector::successful("HTTP/1.1 429 Too Many Requests\r\n"));
        $this->assertFalse(UjiDebug_DeprecatedPushCollector::successful(''), 'tanpa jawaban (timeout) = gagal, jatuh ke berkas');
    }
}
