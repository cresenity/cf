<?php

use CEmail_Builder_Helper as Helper;

class CEmail_Builder_Component_BodyComponent_Hero extends CEmail_Builder_Component_BodyComponent {
    protected static $tagName = 'c-hero';

    protected $allowedAttributes = [
        'mode' => 'string',
        'height' => 'unit(px,%)',
        'background-url' => 'string',
        'background-width' => 'unit(px,%)',
        'background-height' => 'unit(px,%)',
        'background-position' => 'string',
        'border-radius' => 'string',
        'container-background-color' => 'color',
        'inner-background-color' => 'color',
        'inner-padding' => 'unit(px,%){1,4}',
        'inner-padding-top' => 'unit(px,%)',
        'inner-padding-left' => 'unit(px,%)',
        'inner-padding-right' => 'unit(px,%)',
        'inner-padding-bottom' => 'unit(px,%)',
        'padding' => 'unit(px,%){1,4}',
        'padding-bottom' => 'unit(px,%)',
        'padding-left' => 'unit(px,%)',
        'padding-right' => 'unit(px,%)',
        'padding-top' => 'unit(px,%)',
        'background-color' => 'color',
        'vertical-align' => 'enum(top,bottom,middle)',
    ];

    protected $defaultAttributes = [
        'mode' => 'fixed-height',
        'height' => '0px',
        'background-url' => null,
        'background-position' => 'center center',
        'padding' => '0px',
        'padding-bottom' => null,
        'padding-left' => null,
        'padding-right' => null,
        'padding-top' => null,
        'background-color' => '#ffffff',
        'vertical-align' => 'top',
    ];

    /**
     * @return CEmail_Builder_Context
     */
    public function getChildContext() {
        $context = clone $this->context;
        $paddingSize = intval($this->getShorthandAttrValue('padding', 'left')) + intval($this->getShorthandAttrValue('padding', 'right'));
        $context->set('containerWidth', Helper::formatNumber(floatval($this->context->getContainerWidth()) - $paddingSize) . 'px');

        return $context;
    }

    /**
     * @return string
     */
    public function getBackground() {
        $parts = [$this->getAttribute('background-color')];
        if ($this->getAttribute('background-url')) {
            $parts[] = "url('" . $this->getAttribute('background-url') . "')";
            $parts[] = 'no-repeat';
            $parts[] = $this->getAttribute('background-position') . ' / cover';
        }

        return implode(' ', array_filter($parts, function ($part) {
            return strlen((string) $part) > 0;
        }));
    }

    /**
     * @return array
     */
    public function getStyles() {
        $containerWidth = $this->context->getContainerWidth();
        $backgroundHeight = intval($this->getAttribute('background-height'));
        $backgroundWidth = intval($this->getAttribute('background-width'));
        $backgroundRatio = $backgroundWidth > 0 ? round($backgroundHeight / $backgroundWidth * 100) . '%' : null;
        $width = $this->getAttribute('background-width') ?: $containerWidth;

        return [
            'div' => [
                'margin' => '0 auto',
                'max-width' => $containerWidth,
            ],
            'table' => [
                'width' => '100%',
            ],
            'tr' => [
                'vertical-align' => 'top',
            ],
            'td-fluid' => [
                'width' => '0.01%',
                'padding-bottom' => $backgroundRatio,
                'mso-padding-bottom-alt' => '0',
            ],
            'outlook-table' => [
                'width' => $containerWidth,
            ],
            'outlook-td' => [
                'line-height' => '0',
                'font-size' => '0',
                'mso-line-height-rule' => 'exactly',
            ],
            'outlook-inner-table' => [
                'width' => $containerWidth,
            ],
            'outlook-image' => [
                'border' => '0',
                'height' => $this->getAttribute('background-height'),
                'mso-position-horizontal' => 'center',
                'position' => 'absolute',
                'top' => '0',
                'width' => $width,
                'z-index' => '-3',
            ],
            'outlook-inner-td' => [
                'background-color' => $this->getAttribute('inner-background-color'),
                'padding' => $this->getAttribute('inner-padding'),
                'padding-top' => $this->getAttribute('inner-padding-top'),
                'padding-left' => $this->getAttribute('inner-padding-left'),
                'padding-right' => $this->getAttribute('inner-padding-right'),
                'padding-bottom' => $this->getAttribute('inner-padding-bottom'),
            ],
            'inner-table' => [
                'width' => '100%',
                'margin' => '0px',
            ],
            'inner-div' => [
                'background-color' => $this->getAttribute('inner-background-color'),
                'float' => $this->getAttribute('align'),
                'margin' => '0px auto',
                'width' => $this->getAttribute('width'),
            ],
        ];
    }

    /**
     * @return string
     */
    public function renderContent() {
        $containerWidth = (string) $this->context->getContainerWidth();
        $renderer = function ($component) {
            if ($component->isRawElement()) {
                return $component->render();
            }
            $tdAttr = [];
            $tdAttr['align'] = $component->getAttribute('align');
            $tdAttr['background'] = $component->getAttribute('container-background-color');
            $tdAttr['class'] = $component->getAttribute('css-class');
            $tdAttr['style'] = [
                'background' => $component->getAttribute('container-background-color'),
                'font-size' => '0px',
                'padding' => $component->getAttribute('padding'),
                'padding-top' => $component->getAttribute('padding-top'),
                'padding-right' => $component->getAttribute('padding-right'),
                'padding-bottom' => $component->getAttribute('padding-bottom'),
                'padding-left' => $component->getAttribute('padding-left'),
                'word-break' => 'break-word',
            ];

            return '
                        <tr>
                          <td' . $component->htmlAttributes($tdAttr) . '>
                            ' . $component->render() . '
                          </td>
                        </tr>
                      ';
        };
        $innerTable = $this->htmlAttributes(['border' => '0', 'cellpadding' => '0', 'cellspacing' => '0', 'role' => 'presentation', 'style' => 'inner-table']);

        return '
      <!--[if mso | IE]>
        <table' . $this->htmlAttributes(['align' => $this->getAttribute('align'), 'border' => '0', 'cellpadding' => '0', 'cellspacing' => '0', 'style' => 'outlook-inner-table', 'width' => str_replace('px', '', $containerWidth)]) . '>
          <tr>
            <td' . $this->htmlAttributes(['style' => 'outlook-inner-td']) . '>
      <![endif]-->
      <div' . $this->htmlAttributes(['align' => $this->getAttribute('align'), 'class' => 'c-hero-content', 'style' => 'inner-div']) . '>
        <table' . $innerTable . '>
          <tbody>
            <tr>
              <td' . $this->htmlAttributes(['style' => 'inner-td']) . '>
                <table' . $innerTable . '>
                  <tbody>
                    ' . $this->renderChildren(['renderer' => $renderer]) . '
                  </tbody>
                </table>
              </td>
            </tr>
          </tbody>
        </table>
      </div>
      <!--[if mso | IE]>
            </td>
          </tr>
        </table>
      <![endif]-->
    ';
    }

    /**
     * @return string
     */
    public function renderMode() {
        $commonAttributes = [
            'background' => $this->getAttribute('background-url'),
            'style' => [
                'background' => $this->getBackground(),
                'background-position' => $this->getAttribute('background-position'),
                'background-repeat' => 'no-repeat',
                'border-radius' => $this->getAttribute('border-radius'),
                'padding' => $this->getAttribute('padding'),
                'padding-top' => $this->getAttribute('padding-top'),
                'padding-left' => $this->getAttribute('padding-left'),
                'padding-right' => $this->getAttribute('padding-right'),
                'padding-bottom' => $this->getAttribute('padding-bottom'),
                'vertical-align' => $this->getAttribute('vertical-align'),
            ],
        ];

        if ($this->getAttribute('mode') === 'fluid-height') {
            $magicTd = $this->htmlAttributes(['style' => 'td-fluid']);

            return '
          <td' . $magicTd . ' />
          <td' . $this->htmlAttributes($commonAttributes) . '>
            ' . $this->renderContent() . '
          </td>
          <td' . $magicTd . ' />
        ';
        }

        $height = intval($this->getAttribute('height')) - intval($this->getShorthandAttrValue('padding', 'top')) - intval($this->getShorthandAttrValue('padding', 'bottom'));
        $attr = $commonAttributes;
        $attr['height'] = $height;
        $attr['style']['height'] = $height . 'px';

        return '
          <td' . $this->htmlAttributes($attr) . '>
            ' . $this->renderContent() . '
          </td>
        ';
    }

    /**
     * @return string
     */
    public function render() {
        $containerWidth = $this->context->getContainerWidth();

        return '
      <!--[if mso | IE]>
        <table' . $this->htmlAttributes(['align' => 'center', 'border' => '0', 'cellpadding' => '0', 'cellspacing' => '0', 'role' => 'presentation', 'style' => 'outlook-table', 'width' => intval($containerWidth)]) . '>
          <tr>
            <td' . $this->htmlAttributes(['style' => 'outlook-td']) . '>
              <v:image' . $this->htmlAttributes(['style' => 'outlook-image', 'src' => $this->getAttribute('background-url'), 'xmlns:v' => 'urn:schemas-microsoft-com:vml']) . ' />
      <![endif]-->
      <div' . $this->htmlAttributes(['align' => $this->getAttribute('align'), 'class' => $this->getAttribute('css-class'), 'style' => 'div']) . '>
        <table' . $this->htmlAttributes(['border' => '0', 'cellpadding' => '0', 'cellspacing' => '0', 'role' => 'presentation', 'style' => 'table']) . '>
          <tbody>
            <tr' . $this->htmlAttributes(['style' => 'tr']) . '>
              ' . $this->renderMode() . '
            </tr>
          </tbody>
        </table>
      </div>
      <!--[if mso | IE]>
          </td>
        </tr>
      </table>
      <![endif]-->
    ';
    }
}
