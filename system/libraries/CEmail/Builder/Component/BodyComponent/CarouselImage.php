<?php

use CEmail_Builder_Helper as Helper;

class CEmail_Builder_Component_BodyComponent_CarouselImage extends CEmail_Builder_Component_BodyComponent {
    protected static $tagName = 'c-carousel-image';

    protected static $endingTag = true;

    protected $allowedAttributes = [
        'alt' => 'string',
        'href' => 'string',
        'rel' => 'string',
        'target' => 'string',
        'title' => 'string',
        'src' => 'string',
        'thumbnails-src' => 'string',
        'border-radius' => 'unit(px,%){1,4}',
        'tb-border' => 'string',
        'tb-border-radius' => 'unit(px,%){1,4}',
    ];

    protected $defaultAttributes = [
        'alt' => '',
        'target' => '_blank',
    ];

    /**
     * @return bool
     */
    public function hasThumbnailsSupported() {
        $thumbnails = $this->getAttribute('thumbnails') ?: $this->context->get('thumbnails');

        return $thumbnails === 'supported';
    }

    /**
     * @return array
     */
    public function getStyles() {
        return [
            'images' => [
                'img' => [
                    'border-radius' => $this->getAttribute('border-radius'),
                    'display' => 'block',
                    'width' => $this->context->getContainerWidth(),
                    'max-width' => '100%',
                    'height' => 'auto',
                ],
                'firstImageDiv' => [],
                'otherImageDiv' => [
                    'display' => 'none',
                    'mso-hide' => 'all',
                ],
            ],
            'radio' => [
                'input' => [
                    'display' => 'none',
                    'mso-hide' => 'all',
                ],
            ],
            'thumbnails' => [
                'a' => [
                    'border' => $this->getAttribute('tb-border'),
                    'border-radius' => $this->getAttribute('tb-border-radius'),
                    'display' => $this->hasThumbnailsSupported() ? 'none' : 'inline-block',
                    'overflow' => 'hidden',
                    'width' => $this->getAttribute('tb-width'),
                ],
                'img' => [
                    'display' => 'block',
                    'width' => '100%',
                    'height' => 'auto',
                ],
            ],
        ];
    }

    /**
     * @return string
     */
    public function renderThumbnail() {
        $carouselId = $this->getAttribute('carouselId');
        $imgIndex = $this->getProp('index') + 1;
        $cssClass = Helper::suffixCssClasses($this->getAttribute('css-class'), 'thumbnail');
        $aAttr = [
            'style' => 'thumbnails.a',
            'href' => '#' . $imgIndex,
            'target' => $this->getAttribute('target'),
            'class' => 'c-carousel-thumbnail c-carousel-' . $carouselId . '-thumbnail c-carousel-' . $carouselId . '-thumbnail-' . $imgIndex . ' ' . $cssClass,
        ];
        $imgAttr = [
            'style' => 'thumbnails.img',
            'src' => $this->getAttribute('thumbnails-src') ?: $this->getAttribute('src'),
            'alt' => $this->getAttribute('alt'),
            'width' => intval($this->getAttribute('tb-width')),
        ];

        return '
      <a' . $this->htmlAttributes($aAttr) . '>
        <label' . $this->htmlAttributes(['for' => 'c-carousel-' . $carouselId . '-radio-' . $imgIndex]) . '>
          <img' . $this->htmlAttributes($imgAttr) . ' />
        </label>
      </a>
    ';
    }

    /**
     * @return string
     */
    public function renderRadio() {
        $index = $this->getProp('index');
        $carouselId = $this->getAttribute('carouselId');
        $attr = [
            'class' => 'c-carousel-radio c-carousel-' . $carouselId . '-radio c-carousel-' . $carouselId . '-radio-' . ($index + 1),
            'checked' => $index === 0 ? 'checked' : null,
            'type' => 'radio',
            'name' => 'c-carousel-radio-' . $carouselId,
            'id' => 'c-carousel-' . $carouselId . '-radio-' . ($index + 1),
            'style' => 'radio.input',
        ];

        return '
      <input' . $this->htmlAttributes($attr) . ' />
    ';
    }

    /**
     * @return string
     */
    public function render() {
        $index = $this->getProp('index');
        $href = $this->getAttribute('href');
        $image = '
      <img' . $this->htmlAttributes([
            'title' => $this->getAttribute('title'),
            'src' => $this->getAttribute('src'),
            'alt' => $this->getAttribute('alt'),
            'style' => 'images.img',
            'width' => intval($this->context->getContainerWidth()),
            'border' => '0',
        ]) . ' />
    ';
        $cssClass = (string) $this->getAttribute('css-class');
        $divAttr = [
            'class' => 'c-carousel-image c-carousel-image-' . ($index + 1) . ' ' . $cssClass,
            'style' => $index === 0 ? 'images.firstImageDiv' : 'images.otherImageDiv',
        ];
        $link = $href ? '<a' . $this->htmlAttributes(['href' => $href, 'rel' => $this->getAttribute('rel'), 'target' => '_blank']) . '>' . $image . '</a>' : $image;

        return '
      <div' . $this->htmlAttributes($divAttr) . '>
        ' . $link . '
      </div>
    ';
    }
}
