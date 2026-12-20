<?php
use PHPUnit\Framework\TestCase;

/**
 * CEmail_Builder: komponen port MJML 4.18 (table, hero, navbar, carousel, accordion, html-attributes).
 */
class BuilderMjmlComponentsTest extends TestCase {
    /**
     * @return array [CEmail_Builder_RuntimeBuilder, CEmail_Builder_Node kolom]
     */
    protected function columnIn() {
        $builder = CEmail::builder()->createRuntimeBuilder();
        $column = $builder->addBody()->addSection()->addColumn();

        return [$builder, $column];
    }

    /**
     * @param string $html
     *
     * @return string
     */
    protected function squash($html) {
        return trim(preg_replace('/\s+/', ' ', $html));
    }

    /**
     * @param string $html
     *
     * @return int
     */
    protected function libxmlErrorCount($html) {
        $previous = libxml_use_internal_errors(true);
        libxml_clear_errors();
        $document = new DOMDocument();
        $document->loadHTML($html);
        $count = count(libxml_get_errors());
        libxml_clear_errors();
        libxml_use_internal_errors($previous);

        return $count;
    }

    public function testTableKeepsContentAndSwitchesToSeparateBordersWithCellspacing() {
        list($builder, $column) = $this->columnIn();
        $column->addTable()->setWidth('400px')->add('<tr><th>Nama</th></tr><tr><td>Budi &amp; Ani</td></tr>');
        $html = $this->squash($builder->render(['validationLevel' => 'strict']));

        $this->assertStringContainsString('<table cellpadding="0" cellspacing="0" width="400" border="0" style="color:#000000;font-family:Ubuntu, Helvetica, Arial, sans-serif;font-size:13px;line-height:22px;table-layout:auto;width:400px;border:none;">', $html, 'lebar px jadi atribut tanpa satuan');
        $this->assertStringContainsString('<tr><th>Nama</th></tr><tr><td>Budi &amp; Ani</td></tr>', $html, 'isi tabel apa adanya');

        list($builder, $column) = $this->columnIn();
        $column->addTable()->setCellspacing('4')->setWidth('auto')->add('<tr><td>x</td></tr>');
        $html = $builder->render();
        $this->assertStringContainsString('cellspacing="4" width="auto"', $html);
        $this->assertStringContainsString('border-collapse:separate;', $html, 'cellspacing > 0 butuh border-collapse separate');
    }

    public function testHeroFixedHeightSubtractsPaddingAndRendersVmlImage() {
        $builder = CEmail::builder()->createRuntimeBuilder();
        $builder->addBody()->addHero()->setHeight('300px')->setPadding('50px 0')->setBackgroundUrl('https://x.test/bg.jpg')->setBackgroundColor('#222222')
            ->addText()->setColor('#ffffff')->add('Promo');
        $html = $this->squash($builder->render(['validationLevel' => 'strict']));

        $this->assertStringContainsString('<v:image style="border:0;mso-position-horizontal:center;position:absolute;top:0;width:600px;z-index:-3;" src="https://x.test/bg.jpg" xmlns:v="urn:schemas-microsoft-com:vml" />', $html);
        $this->assertStringContainsString('<td background="https://x.test/bg.jpg" style="background:#222222 url(\'https://x.test/bg.jpg\') no-repeat center center / cover;background-position:center center;background-repeat:no-repeat;padding:50px 0;vertical-align:top;height:200px;" height="200">', $html, 'tinggi 300 dikurangi padding atas-bawah');
        $this->assertStringContainsString('<div class="c-hero-content" style="margin:0px auto;">', $html);
        $this->assertStringContainsString('<td align="left" style="font-size:0px;padding:10px 25px;word-break:break-word;">', $html, 'anak dibungkus td seperti kolom');
        $this->assertSame(0, $this->libxmlErrorCount($html));
    }

    public function testHeroFluidHeightUsesBackgroundRatio() {
        $builder = CEmail::builder()->createRuntimeBuilder();
        $builder->addBody()->addHero()->setMode('fluid-height')->setBackgroundWidth('600px')->setBackgroundHeight('300px')->setPadding('0 20px')
            ->addText()->add('x');
        $html = $this->squash($builder->render());

        $this->assertSame(2, substr_count($html, '<td style="width:0.01%;padding-bottom:50%;mso-padding-bottom-alt:0;" />'), 'td penyangga rasio di kedua sisi');
        $this->assertStringContainsString('<table border="0" cellpadding="0" cellspacing="0" style="width:600px;" width="600">', $html);
    }

    public function testNavbarWithHamburgerBaseUrlAndHeadStyle() {
        list($builder, $column) = $this->columnIn();
        $navbar = $column->addNavbar()->setHamburger('hamburger')->setBaseUrl('https://x.test');
        $navbar->addNavbarLink()->setHref('/produk')->add('Produk');
        $navbar->addNavbarLink()->setHref('/kontak')->setCssClass('utama')->add('Kontak');
        $html = $this->squash($builder->render(['validationLevel' => 'strict']));

        $this->assertMatchesRegularExpression('/<input type="checkbox" id="([0-9a-f]{16})" class="c-menu-checkbox"[^>]*\/> <!--<!\[endif\]--> <div class="c-menu-trigger"[^>]*> <label for="\1" class="c-menu-label"/', $html, 'label menunjuk checkbox yang sama');
        $this->assertStringContainsString('<!--[if !mso]><!--> <input type="checkbox"', $html);
        $this->assertStringContainsString('<a class="c-link" href="https://x.test/produk" target="_blank"', $html, 'base-url digabung dengan href');
        $this->assertStringContainsString('<a class="c-link utama" href="https://x.test/kontak"', $html);
        $this->assertStringContainsString('<!--[if mso | IE]> <td style="padding:15px 10px;" class="utama-outlook"> <![endif]-->', $html);
        $this->assertStringContainsString('@media only screen and (max-width:479px)', $html, 'breakpoint bawaan dikurangi 1px');
        $this->assertSame(1, substr_count($html, 'noinput.c-menu-checkbox'), 'head style sekali per jenis komponen');
        $this->assertSame(0, $this->libxmlErrorCount($html));

        list($builder, $column) = $this->columnIn();
        $column->addNavbar()->addNavbarLink()->setHref('https://y.test/')->add('Y');
        $html = $builder->render();
        $this->assertStringNotContainsString('class="c-menu-trigger"', $html, 'tanpa hamburger tidak ada menu mobile');
        $this->assertStringContainsString('href="https://y.test/"', $html);
    }

    public function testCarouselRendersRadiosThumbnailsControlsAndOutlookFallback() {
        list($builder, $column) = $this->columnIn();
        $carousel = $column->addCarousel();
        $carousel->addCarouselImage()->setSrc('https://x.test/1.jpg')->setAlt('Satu');
        $carousel->addCarouselImage()->setSrc('https://x.test/2.jpg')->setHref('https://x.test/p/2')->setThumbnailsSrc('https://x.test/2-kecil.jpg');
        $carousel->addCarouselImage()->setSrc('https://x.test/3.jpg');
        $html = $this->squash($builder->render(['validationLevel' => 'strict']));

        $this->assertSame(1, preg_match('/c-carousel-([0-9a-f]{16})-content/', $html, $matches));
        $id = $matches[1];
        $this->assertStringContainsString('<input class="c-carousel-radio c-carousel-' . $id . '-radio c-carousel-' . $id . '-radio-1" checked="checked" type="radio" name="c-carousel-radio-' . $id . '" id="c-carousel-' . $id . '-radio-1" style="display:none;mso-hide:all;" />', $html, 'radio pertama terpilih');
        $this->assertSame(3, substr_count($html, 'class="c-carousel-radio '));
        $this->assertStringContainsString('src="https://x.test/2-kecil.jpg"', $html, 'thumbnails-src untuk thumbnail');
        $this->assertStringContainsString('style="border:2px solid transparent;border-radius:6px;display:inline-block;overflow:hidden;width:110px;"', $html, 'lebar thumbnail maks 110px');
        $this->assertStringContainsString('<label for="c-carousel-' . $id . '-radio-3" class="c-carousel-next c-carousel-next-3">', $html);
        $this->assertStringContainsString('<a href="https://x.test/p/2" target="_blank"> <img', $html);
        $this->assertStringContainsString('.c-carousel-' . $id . '-radio-1:checked + * + * + .c-carousel-content .c-carousel-next-2', $html, 'panah berikutnya dari gambar 1 ke 2');
        $this->assertStringContainsString('.c-carousel-' . $id . '-radio-1:checked + * + * + .c-carousel-content .c-carousel-previous-3', $html, 'panah sebelumnya memutar ke gambar terakhir');
        $this->assertStringContainsString('<!--[if mso]> <div class="c-carousel-image c-carousel-image-1 ">', $html, 'fallback Outlook hanya gambar pertama');
        $this->assertSame(1, substr_count($html, 'class="c-carousel-image c-carousel-image-1 "') - 1, 'gambar pertama: sekali di carousel, sekali di fallback');
        $this->assertSame(0, $this->libxmlErrorCount($html));
    }

    public function testTwoCarouselsGetTheirOwnHeadStyle() {
        list($builder, $column) = $this->columnIn();
        $column->addCarousel()->addCarouselImage()->setSrc('https://x.test/a.jpg');
        $column->addCarousel()->setThumbnails('hidden')->addCarouselImage()->setSrc('https://x.test/b.jpg');
        $html = $builder->render();

        $this->assertSame(2, preg_match_all('/\.c-carousel-[0-9a-f]{16}-icons-cell \{/', $html), 'CSS per instance, tidak saling menimpa');
        $this->assertSame(1, substr_count($html, 'class="c-carousel-thumbnail '), 'thumbnails hidden tanpa thumbnail');
    }

    public function testAccordionFillsMissingTitleOrTextAndResolvesFontFamily() {
        list($builder, $column) = $this->columnIn();
        $accordion = $column->addAccordion()->setFontFamily('Georgia, serif')->setIconPosition('left');
        $element = $accordion->addAccordionElement()->setBackgroundColor('#eeeeee');
        $element->addAccordionTitle()->setFontFamily('Arial')->add('Apa itu CF?');
        $element->addAccordionText()->add('Framework PHP.');
        $accordion->addAccordionElement()->addAccordionText()->add('Tanpa judul');
        $html = $this->squash($builder->render(['validationLevel' => 'strict']));

        $this->assertStringContainsString('<table cellspacing="0" cellpadding="0" class="c-accordion" style="width:100%;border-collapse:collapse;border:2px solid black;border-bottom:none;font-family:Georgia, serif;">', $html);
        $this->assertStringContainsString('<td style="padding:0px;background-color:#eeeeee;">', $html);
        $this->assertStringContainsString('font-family:Arial;padding:16px;"> Apa itu CF? </td>', $html, 'font eksplisit pada judul menang');
        $this->assertStringContainsString('font-family:Georgia, serif;line-height:1;padding:16px;"> Framework PHP. </td>', $html, 'teks mewarisi font accordion');
        $this->assertSame(2, substr_count($html, 'class="c-accordion-title"'), 'judul kosong dibuat untuk element tanpa judul');
        $this->assertSame(2, substr_count($html, 'class="c-accordion-content"'));
        $this->assertMatchesRegularExpression('/<tr> <!--\[if !mso \| IE\]><!--> <td class="c-accordion-ico"[^>]*>.*?<!--<!\[endif\]--> <td style="width:100%;/', $html, 'icon-position left: ikon sebelum judul');
        $this->assertSame(1, substr_count($html, 'noinput.c-accordion-checkbox'));
        $this->assertSame(0, $this->libxmlErrorCount($html));
    }

    public function testHtmlAttributesAreAppliedBySelector() {
        $builder = CEmail::builder()->createRuntimeBuilder();
        $htmlAttributes = $builder->addHead()->addHtmlAttributes();
        $selector = $htmlAttributes->addSelector('.cta a');
        $selector->addHtmlAttribute('data-id', '42');
        $selector->addHtmlAttribute('data-kosong');
        $column = $builder->addBody()->addSection()->addColumn();
        $column->addButton()->setCssClass('cta')->setHref('https://x.test/')->add('Beli');
        $column->addButton()->setHref('https://x.test/lain')->add('Lain');
        $html = $builder->render(['validationLevel' => 'strict']);

        $this->assertSame(1, substr_count($html, 'data-id="42"'), 'hanya tombol berkelas cta');
        $this->assertSame(1, substr_count($html, 'data-kosong=""'), 'atribut tanpa nilai jadi string kosong');
        $this->assertStringContainsString('<!--[if mso | IE]>', $html, 'komentar kondisional Outlook tetap utuh');

        list($plain, $column) = $this->columnIn();
        $column->addNavbar()->setHamburger('hamburger')->addNavbarLink()->setHref('/x')->add('X');
        $this->assertStringContainsString('visibility:hidden;" />', $plain->render(), 'tanpa html-attributes keluaran tidak diurai ulang');
    }

    public function testCmlParserKnowsTheNewTags() {
        $cml = '<cml><c-head><c-html-attributes><c-selector path=".c-link"><c-html-attribute name="data-x">1</c-html-attribute></c-selector></c-html-attributes></c-head>'
            . '<c-body><c-hero height="200px"><c-text>Hero</c-text></c-hero>'
            . '<c-section><c-column>'
            . '<c-table><tr><td>Sel <b>tebal</b></td></tr></c-table>'
            . '<c-navbar><c-navbar-link href="https://x.test/">Beranda <i>baru</i></c-navbar-link></c-navbar>'
            . '<c-accordion><c-accordion-element><c-accordion-title>Judul</c-accordion-title><c-accordion-text>Isi <b>tebal</b></c-accordion-text></c-accordion-element></c-accordion>'
            . '<c-carousel><c-carousel-image src="https://x.test/1.jpg" /></c-carousel>'
            . '</c-column></c-section></c-body></cml>';
        $html = CEmail::builder()->toHtml($cml);

        $this->assertStringContainsString('<td>Sel <b>tebal</b></td>', $html);
        $this->assertStringContainsString('data-x="1"', $html);
        $this->assertStringContainsString('Beranda <i>baru</i>', $html);
        $this->assertStringContainsString('Isi <b>tebal</b>', $html);
        $this->assertStringContainsString('class="c-hero-content"', $html);
        $this->assertStringContainsString('c-carousel-image-1', $html);
    }

    public function testMakeLowerBreakpoint() {
        $this->assertSame('479px', CEmail_Builder_Helper::makeLowerBreakpoint('480px'));
        $this->assertSame('auto', CEmail_Builder_Helper::makeLowerBreakpoint('auto'));
    }

    /**
     * Perilaku saat ini (belum diperbaiki): negasi kehilangan "]" setelah "!mso"; upstream "<!--[if !mso]><!-->".
     */
    public function testMsoConditionalTagNegationCurrentBehavior() {
        $this->assertSame('<!--[if !mso><!-->x<!--<![endif]-->', CEmail_Builder_Helper::msoConditionalTag('x', true));
        $this->assertSame('<!--[if mso]>x<![endif]-->', CEmail_Builder_Helper::msoConditionalTag('x'));
    }
}
