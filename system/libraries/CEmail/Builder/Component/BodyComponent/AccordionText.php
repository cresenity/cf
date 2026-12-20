<?php

class CEmail_Builder_Component_BodyComponent_AccordionText extends CEmail_Builder_Component_BodyComponent {
    protected static $tagName = 'c-accordion-text';

    protected static $endingTag = true;

    protected $allowedAttributes = [
        'background-color' => 'color',
        'font-size' => 'unit(px)',
        'font-family' => 'string',
        'font-weight' => 'string',
        'letter-spacing' => 'unitWithNegative(px,em)',
        'line-height' => 'unit(px,%,)',
        'color' => 'color',
        'padding-bottom' => 'unit(px,%)',
        'padding-left' => 'unit(px,%)',
        'padding-right' => 'unit(px,%)',
        'padding-top' => 'unit(px,%)',
        'padding' => 'unit(px,%){1,4}',
    ];

    protected $defaultAttributes = [
        'font-size' => '13px',
        'line-height' => '1',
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
                'background' => $this->getAttribute('background-color'),
                'font-size' => $this->getAttribute('font-size'),
                'font-family' => $this->resolveFontFamily(),
                'font-weight' => $this->getAttribute('font-weight'),
                'letter-spacing' => $this->getAttribute('letter-spacing'),
                'line-height' => $this->getAttribute('line-height'),
                'color' => $this->getAttribute('color'),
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
        ];
    }

    /**
     * @return string
     */
    public function render() {
        return '
      <div class="c-accordion-content">
        <table' . $this->htmlAttributes(['cellspacing' => '0', 'cellpadding' => '0', 'style' => 'table']) . '>
          <tbody>
            <tr>
              <td' . $this->htmlAttributes(['class' => $this->getAttribute('css-class'), 'style' => 'td']) . '>
                ' . $this->getContent() . '
              </td>
            </tr>
          </tbody>
        </table>
      </div>
    ';
    }
}
