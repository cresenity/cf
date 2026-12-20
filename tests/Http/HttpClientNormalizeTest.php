<?php

use PHPUnit\Framework\TestCase;

/**
 * Normalisasi opsi request CHTTP_Client: header null/CBase_String, float INF/NAN di query dan form,
 * header multipart, serta penolakan body yang tidak bisa dijadikan stream.
 */
class HttpClientNormalizeTest extends TestCase {
    /**
     * @var CHTTP_Client
     */
    protected $factory;

    protected function setUp(): void {
        $this->factory = (new CHTTP_Client())->preventStrayRequests();
        $this->factory->fake();
    }

    public function testHeaderValuesAreNormalized() {
        $this->factory->withHeaders([
            'X-Null' => null,
            'X-Number' => 5,
            'X-Bool' => true,
            'X-String-Object' => cstr::of('nilai'),
            'X-List' => [cstr::of('a'), 1],
        ])->get('http://foo.com/headers');

        $this->factory->assertSent(function (CHTTP_Client_Request $request) {
            return $request->hasHeader('X-Null', '')
                && $request->hasHeader('X-Number', '5')
                && $request->hasHeader('X-Bool', '1')
                && $request->hasHeader('X-String-Object', 'nilai')
                && $request->hasHeader('X-List', ['a', '1']);
        });
    }

    public function testAnObjectHeaderValueIsRejected() {
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('HTTP header values must be scalar');

        $this->factory->withHeaders(['X-Bad' => new stdClass()])->get('http://foo.com/bad');
    }

    public function testNonFiniteFloatsInQueryBecomeStrings() {
        $this->factory->get('http://foo.com/query', ['a' => INF, 'b' => -INF, 'c' => ['d' => NAN], 'e' => 1.5]);

        $this->factory->assertSent(function (CHTTP_Client_Request $request) {
            parse_str((string) parse_url($request->url(), PHP_URL_QUERY), $query);

            return $query === ['a' => 'INF', 'b' => '-INF', 'c' => ['d' => 'NAN'], 'e' => '1.5'];
        });
    }

    public function testNonFiniteFloatsInFormParamsBecomeStrings() {
        $this->factory->asForm()->post('http://foo.com/form', ['nilai' => INF]);

        $this->factory->assertSent(function (CHTTP_Client_Request $request) {
            return $request->body() === 'nilai=INF';
        });
    }

    public function testMultipartHeadersAndContentsAreNormalized() {
        $this->factory->asMultipart()->post('http://foo.com/multipart', [
            ['name' => 'nilai', 'contents' => INF, 'headers' => ['X-Part' => cstr::of('p'), 'X-Empty' => null]],
        ]);

        $this->factory->assertSent(function (CHTTP_Client_Request $request) {
            $body = $request->body();

            return strpos($body, 'INF') !== false && strpos($body, 'X-Part: p') !== false;
        });
    }

    public function testAMultipartObjectHeaderIsRejected() {
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('Multipart header values');

        $this->factory->asMultipart()->post('http://foo.com/multipart', [
            ['name' => 'nilai', 'contents' => 'x', 'headers' => ['X-Bad' => new stdClass()]],
        ]);
    }

    public function testBodiesGuzzleAcceptsStayAccepted() {
        $this->factory->withBody(cstr::of('teks'), 'text/plain')->post('http://foo.com/a');
        $this->factory->withBody(false, 'text/plain')->post('http://foo.com/b');
        $this->factory->withBody(null, 'text/plain')->post('http://foo.com/c');

        $this->factory->assertSent(function (CHTTP_Client_Request $request) {
            return $request->url() === 'http://foo.com/a' && $request->body() === 'teks';
        });
        $this->factory->assertSent(function (CHTTP_Client_Request $request) {
            return $request->url() === 'http://foo.com/b' && $request->body() === '';
        });
        $this->factory->assertSentCount(3);
    }

    public function testAnArrayBodyIsRejectedUpFront() {
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('HTTP request body must be');

        $this->factory->withBody(['a' => 1]);
    }

    public function testAPlainObjectBodyIsRejected() {
        $this->expectException(InvalidArgumentException::class);

        $this->factory->send('POST', 'http://foo.com/obj', ['body' => new stdClass()]);
    }
}
