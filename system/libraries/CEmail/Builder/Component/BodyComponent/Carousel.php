<?php

class CEmail_Builder_Component_BodyComponent_Carousel extends CEmail_Builder_Component_BodyComponent {
    protected static $tagName = 'c-carousel';

    protected $allowedAttributes = [
        'align' => 'enum(left,center,right)',
        'border-radius' => 'unit(px,%){1,4}',
        'container-background-color' => 'color',
        'icon-width' => 'unit(px,%)',
        'left-icon' => 'string',
        'padding' => 'unit(px,%){1,4}',
        'padding-top' => 'unit(px,%)',
        'padding-bottom' => 'unit(px,%)',
        'padding-left' => 'unit(px,%)',
        'padding-right' => 'unit(px,%)',
        'right-icon' => 'string',
        'thumbnails' => 'enum(visible,hidden,supported)',
        'tb-border' => 'string',
        'tb-border-radius' => 'unit(px,%)',
        'tb-hover-border-color' => 'color',
        'tb-selected-border-color' => 'color',
        'tb-width' => 'unit(px,%)',
    ];

    protected $defaultAttributes = [
        'align' => 'center',
        'border-radius' => '6px',
        'icon-width' => '44px',
        'left-icon' => 'https://i.imgur.com/xTh3hln.png',
        'right-icon' => 'https://i.imgur.com/os7o9kz.png',
        'thumbnails' => 'visible',
        'tb-border' => '2px solid transparent',
        'tb-border-radius' => '6px',
        'tb-hover-border-color' => '#fead0d',
        'tb-selected-border-color' => '#ccc',
    ];

    /**
     * @var string
     */
    protected $carouselId;

    /**
     * @param array $options
     */
    public function __construct($options) {
        parent::__construct($options);
        $this->carouselId = bin2hex(random_bytes(8));
    }

    /**
     * @return string
     */
    public function getCarouselId() {
        return $this->carouselId;
    }

    /**
     * @return int
     */
    protected function childCount() {
        return count($this->getChildren() ?: []);
    }

    /**
     * CSS per instance: selector radio/thumbnail bergantung id carousel dan jumlah gambar.
     *
     * @return string
     */
    public function buildComponentHeadStyle() {
        $length = $this->childCount();
        $id = $this->carouselId;
        if (!$length) {
            return '';
        }
        $range = range(0, $length - 1);
        $selectors = function ($callback) use ($range) {
            return implode(',', array_map($callback, $range));
        };
        $repeat = function ($count, $string = '+ * ') {
            return str_repeat($string, max(0, $count));
        };
        $mod = function ($value) use ($length) {
            return (($value % $length) + $length) % $length + 1;
        };

        $carouselCss = '
    .c-carousel {
      -webkit-user-select: none;
      -moz-user-select: none;
      user-select: none;
    }
    .c-carousel-' . $id . '-icons-cell {
      display: table-cell !important;
      width: ' . $this->getAttribute('icon-width') . ' !important;
    }
    .c-carousel-radio,
    .c-carousel-next,
    .c-carousel-previous {
      display: none !important;
    }
    .c-carousel-thumbnail,
    .c-carousel-next,
    .c-carousel-previous {
      touch-action: manipulation;
    }
    ' . $selectors(function ($i) use ($id, $repeat) {
            return '.c-carousel-' . $id . '-radio:checked ' . $repeat($i) . '+ .c-carousel-content .c-carousel-image';
        }) . ' {
      display: none !important;
    }
    ' . $selectors(function ($i) use ($id, $repeat, $length) {
            return '.c-carousel-' . $id . '-radio-' . ($i + 1) . ':checked ' . $repeat($length - $i - 1) . '+ .c-carousel-content .c-carousel-image-' . ($i + 1);
        }) . ' {
      display: block !important;
    }
    .c-carousel-previous-icons,
    .c-carousel-next-icons,
    ' . $selectors(function ($i) use ($id, $repeat, $length, $mod) {
            return '.c-carousel-' . $id . '-radio-' . ($i + 1) . ':checked ' . $repeat($length - $i - 1) . '+ .c-carousel-content .c-carousel-next-' . $mod($i + 1);
        }) . ',
    ' . $selectors(function ($i) use ($id, $repeat, $length, $mod) {
            return '.c-carousel-' . $id . '-radio-' . ($i + 1) . ':checked ' . $repeat($length - $i - 1) . '+ .c-carousel-content .c-carousel-previous-' . $mod($i - 1);
        }) . ' {
      display: block !important;
    }
    ' . $selectors(function ($i) use ($id, $repeat, $length) {
            return '.c-carousel-' . $id . '-radio-' . ($i + 1) . ':checked ' . $repeat($length - $i - 1) . '+ .c-carousel-content .c-carousel-' . $id . '-thumbnail-' . ($i + 1);
        }) . ' {
      border-color: ' . $this->getAttribute('tb-selected-border-color') . ' !important;
    }
    ' . $selectors(function ($i) use ($id, $repeat, $length) {
            return '.c-carousel-' . $id . '-radio-' . ($i + 1) . ':checked ' . $repeat($length - $i - 1) . '+ .c-carousel-content .c-carousel-' . $id . '-thumbnail';
        }) . ' {
      display: inline-block !important;
    }
    .c-carousel-image img + div,
    .c-carousel-thumbnail img + div {
      display: none !important;
    }
    ' . $selectors(function ($i) use ($id, $repeat, $length) {
            return '.c-carousel-' . $id . '-thumbnail:hover ' . $repeat($length - $i - 1) . '+ .c-carousel-main .c-carousel-image';
        }) . ' {
      display: none !important;
    }
    .c-carousel-thumbnail:hover {
      border-color: ' . $this->getAttribute('tb-hover-border-color') . ' !important;
    }
    ' . $selectors(function ($i) use ($id, $repeat, $length) {
            return '.c-carousel-' . $id . '-thumbnail-' . ($i + 1) . ':hover ' . $repeat($length - $i - 1) . '+ .c-carousel-main .c-carousel-image-' . ($i + 1);
        }) . ' {
      display: block !important;
    }
    ';
        $fallback = '
      .c-carousel noinput { display:block !important; }
      .c-carousel noinput .c-carousel-image-1 { display: block !important;  }
      .c-carousel noinput .c-carousel-arrows,
      .c-carousel noinput .c-carousel-thumbnails { display: none !important; }
      [owa] .c-carousel-thumbnail { display: none !important; }
      @media screen yahoo {
          .c-carousel-' . $id . '-icons-cell,
          .c-carousel-previous-icons,
          .c-carousel-next-icons {
              display: none !important;
          }
          .c-carousel-' . $id . '-radio-1:checked ' . $repeat($length - 1, '+ *') . '+ .c-carousel-content .c-carousel-' . $id . '-thumbnail-1 {
              border-color: transparent;
          }
      }
    ';

        return $carouselCss . "\n" . $fallback;
    }

    /**
     * @return array
     */
    public function getStyles() {
        return [
            'carousel' => [
                'div' => [
                    'display' => 'table',
                    'width' => '100%',
                    'table-layout' => 'fixed',
                    'text-align' => 'center',
                    'font-size' => '0px',
                ],
                'table' => [
                    'caption-side' => 'top',
                    'display' => 'table-caption',
                    'table-layout' => 'fixed',
                    'width' => '100%',
                ],
            ],
            'images' => [
                'td' => [
                    'padding' => '0px',
                ],
            ],
            'controls' => [
                'div' => [
                    'display' => 'none',
                    'mso-hide' => 'all',
                ],
                'img' => [
                    'display' => 'block',
                    'width' => $this->getAttribute('icon-width'),
                    'height' => 'auto',
                ],
                'td' => [
                    'font-size' => '0px',
                    'display' => 'none',
                    'mso-hide' => 'all',
                    'padding' => '0px',
                ],
            ],
        ];
    }

    /**
     * @return CEmail_Builder_Context
     */
    public function getChildContext() {
        $context = clone $this->context;
        $context->set('thumbnails', $this->getAttribute('thumbnails'));

        return $context;
    }

    /**
     * @return string|int
     */
    public function thumbnailsWidth() {
        $length = $this->childCount();
        if (!$length) {
            return 0;
        }

        return $this->getAttribute('tb-width') ?: CEmail_Builder_Helper::formatNumber(min(floatval($this->context->getContainerWidth()) / $length, 110)) . 'px';
    }

    /**
     * @return string
     */
    public function generateRadios() {
        return $this->renderChildren([
            'renderer' => function ($component) {
                return $component->renderRadio();
            },
            'attributes' => ['carouselId' => $this->carouselId],
        ]);
    }

    /**
     * @return string
     */
    public function generateThumbnails() {
        if (!in_array($this->getAttribute('thumbnails'), ['visible', 'supported'], true)) {
            return '';
        }

        return $this->renderChildren([
            'attributes' => [
                'tb-border' => $this->getAttribute('tb-border'),
                'tb-border-radius' => $this->getAttribute('tb-border-radius'),
                'tb-width' => $this->thumbnailsWidth(),
                'carouselId' => $this->carouselId,
            ],
            'renderer' => function ($component) {
                return $component->renderThumbnail();
            },
        ]);
    }

    /**
     * @param string $direction previous|next
     * @param string $icon
     *
     * @return string
     */
    public function generateControls($direction, $icon) {
        $iconWidth = intval($this->getAttribute('icon-width'));
        $labels = '';
        for ($i = 1; $i <= $this->childCount(); $i++) {
            $labels .= '
              <label' . $this->htmlAttributes(['for' => 'c-carousel-' . $this->carouselId . '-radio-' . $i, 'class' => 'c-carousel-' . $direction . ' c-carousel-' . $direction . '-' . $i]) . '>
                <img' . $this->htmlAttributes(['src' => $icon, 'alt' => $direction, 'style' => 'controls.img', 'width' => $iconWidth]) . ' />
              </label>
            ';
        }

        return '
      <td' . $this->htmlAttributes(['class' => 'c-carousel-' . $this->carouselId . '-icons-cell', 'style' => 'controls.td']) . '>
        <div' . $this->htmlAttributes(['class' => 'c-carousel-' . $direction . '-icons', 'style' => 'controls.div']) . '>
          ' . $labels . '
        </div>
      </td>
    ';
    }

    /**
     * @return string
     */
    public function generateImages() {
        return '
      <td' . $this->htmlAttributes(['style' => 'images.td']) . '>
        <div class="c-carousel-images">
          ' . $this->renderChildren(['attributes' => ['border-radius' => $this->getAttribute('border-radius')]]) . '
        </div>
      </td>
    ';
    }

    /**
     * @return string
     */
    public function generateCarousel() {
        $attr = ['style' => 'carousel.table', 'border' => '0', 'cellpadding' => '0', 'cellspacing' => '0', 'width' => '100%', 'role' => 'presentation', 'class' => 'c-carousel-main'];

        return '
      <table' . $this->htmlAttributes($attr) . '>
        <tbody>
          <tr>
            ' . $this->generateControls('previous', $this->getAttribute('left-icon')) . '
            ' . $this->generateImages() . '
            ' . $this->generateControls('next', $this->getAttribute('right-icon')) . '
          </tr>
        </tbody>
      </table>
    ';
    }

    /**
     * Gambar pertama saja untuk Outlook.
     *
     * @return string
     */
    public function renderFallback() {
        if (!$this->childCount()) {
            return '';
        }

        return CEmail_Builder_Helper::msoConditionalTag($this->renderChildren([
            'attributes' => ['border-radius' => $this->getAttribute('border-radius')],
            'renderer' => function ($component) {
                return $component->getProp('index') === 0 ? $component->render() : '';
            },
        ]));
    }

    /**
     * @return string
     */
    public function render() {
        $this->context->addComponentHeadStyle(function () {
            return $this->buildComponentHeadStyle();
        });

        return '
      <!--[if !mso]><!-->
        <div class="c-carousel">
          ' . $this->generateRadios() . '
          <div' . $this->htmlAttributes(['class' => 'c-carousel-content c-carousel-' . $this->carouselId . '-content', 'style' => 'carousel.div']) . '>
            ' . $this->generateThumbnails() . '
            ' . $this->generateCarousel() . '
          </div>
        </div>
      <!--<![endif]-->
      ' . $this->renderFallback() . '
    ';
    }
}
