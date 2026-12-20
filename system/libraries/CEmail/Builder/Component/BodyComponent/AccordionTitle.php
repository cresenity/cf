<?php

use CEmail_Builder_Helper as Helper;

class CEmail_Builder_Component_BodyComponent_AccordionTitle extends CEmail_Builder_Component_BodyComponent {
    protected static $tagName = 'c-accordion-title';

    protected static $endingTag = true;

    protected $allowedAttributes = [
        'background-color' => 'color',
        'color' => 'color',
        'font-size' => 'unit(px)',
        'font-family' => 'string',
        'font-weight' => 'string',
        'padding-bottom' => 'unit(px,%)',
        'padding-left' => 'unit(px,%)',
        'padding-right' => 'unit(px,%)',
        'padding-top' => 'unit(px,%)',
        'padding' => 'unit(px,%){1,4}',
    ];

    protected $defaultAttributes = [
        'font-size' => '13px',
        'padding' => '16px',
    ];

    /**
     * Font eksplisit di tag menang, lalu font element, lalu font accordion.
     *
     * @return null|string
     */
    public function resolveFontFamily() {
        if (array_key_exists('font-family', (array) $this->getProp('rawAttrs', []))) {
            return $this->getAttribute('font-family');
        }
        if ($this->context && $this->context->get('elementFontFamily')) {
            return $this->context->get('elementFontFamily');
        }
        if ($this->context && $this->context->get('accordionFontFamily')) {
            return $this->context->get('accordionFontFamily');
        }

        return null;
    }

    /**
     * @return array
     */
    public function getStyles() {
        return [
            'td' => [
                'width' => '100%',
                'background-color' => $this->getAttribute('background-color'),
                'color' => $this->getAttribute('color'),
                'font-size' => $this->getAttribute('font-size'),
                'font-family' => $this->resolveFontFamily(),
                'font-weight' => $this->getAttribute('font-weight'),
                'padding' => $this->getAttribute('padding'),
                'padding-bottom' => $this->getAttribute('padding-bottom'),
                'padding-left' => $this->getAttribute('padding-left'),
                'padding-right' => $this->getAttribute('padding-right'),
                'padding-top' => $this->getAttribute('padding-top'),
            ],
            'table' => [
                'width' => '100%',
                'border-bottom' => $this->getAttribute('border'),
            ],
            'td2' => [
                'padding' => '16px',
                'background' => $this->getAttribute('background-color'),
                'vertical-align' => $this->getAttribute('icon-align'),
            ],
            'img' => [
                'display' => 'none',
                'width' => $this->getAttribute('icon-width'),
                'height' => $this->getAttribute('icon-height'),
            ],
        ];
    }

    /**
     * @return string
     */
    public function renderTitle() {
        return '
      <td' . $this->htmlAttributes(['class' => $this->getAttribute('css-class'), 'style' => 'td']) . '>
        ' . $this->getContent() . '
      </td>
    ';
    }

    /**
     * @return string
     */
    public function renderIcons() {
        return Helper::conditionalTag('
      <td' . $this->htmlAttributes(['class' => 'c-accordion-ico', 'style' => 'td2']) . '>
        <img' . $this->htmlAttributes(['src' => $this->getAttribute('icon-wrapped-url'), 'alt' => $this->getAttribute('icon-wrapped-alt'), 'class' => 'c-accordion-more', 'style' => 'img']) . ' />
        <img' . $this->htmlAttributes(['src' => $this->getAttribute('icon-unwrapped-url'), 'alt' => $this->getAttribute('icon-unwrapped-alt'), 'class' => 'c-accordion-less', 'style' => 'img']) . ' />
      </td>
    ', true);
    }

    /**
     * @return string
     */
    public function render() {
        $elements = [$this->renderTitle(), $this->renderIcons()];
        if ($this->getAttribute('icon-position') !== 'right') {
            $elements = array_reverse($elements);
        }

        return '
      <div class="c-accordion-title">
        <table' . $this->htmlAttributes(['cellspacing' => '0', 'cellpadding' => '0', 'style' => 'table']) . '>
          <tbody>
            <tr>
              ' . implode("\n", $elements) . '
            </tr>
          </tbody>
        </table>
      </div>
    ';
    }
}
