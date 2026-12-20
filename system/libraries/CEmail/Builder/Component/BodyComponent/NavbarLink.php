<?php

use CEmail_Builder_Helper as Helper;

class CEmail_Builder_Component_BodyComponent_NavbarLink extends CEmail_Builder_Component_BodyComponent {
    protected static $tagName = 'c-navbar-link';

    protected static $endingTag = true;

    protected $allowedAttributes = [
        'color' => 'color',
        'font-family' => 'string',
        'font-size' => 'unit(px)',
        'font-style' => 'string',
        'font-weight' => 'string',
        'href' => 'string',
        'name' => 'string',
        'target' => 'string',
        'rel' => 'string',
        'letter-spacing' => 'unitWithNegative(px,em)',
        'line-height' => 'unit(px,%,)',
        'padding-bottom' => 'unit(px,%)',
        'padding-left' => 'unit(px,%)',
        'padding-right' => 'unit(px,%)',
        'padding-top' => 'unit(px,%)',
        'padding' => 'unit(px,%){1,4}',
        'text-decoration' => 'string',
        'text-transform' => 'string',
    ];

    protected $defaultAttributes = [
        'color' => '#000000',
        'font-family' => 'Ubuntu, Helvetica, Arial, sans-serif',
        'font-size' => '13px',
        'font-weight' => 'normal',
        'line-height' => '22px',
        'padding' => '15px 10px',
        'target' => '_blank',
        'text-decoration' => 'none',
        'text-transform' => 'uppercase',
    ];

    /**
     * @return array
     */
    public function getStyles() {
        $padding = [
            'padding' => $this->getAttribute('padding'),
            'padding-top' => $this->getAttribute('padding-top'),
            'padding-left' => $this->getAttribute('padding-left'),
            'padding-right' => $this->getAttribute('padding-right'),
            'padding-bottom' => $this->getAttribute('padding-bottom'),
        ];

        return [
            'a' => array_merge([
                'display' => 'inline-block',
                'color' => $this->getAttribute('color'),
                'font-family' => $this->getAttribute('font-family'),
                'font-size' => $this->getAttribute('font-size'),
                'font-style' => $this->getAttribute('font-style'),
                'font-weight' => $this->getAttribute('font-weight'),
                'letter-spacing' => $this->getAttribute('letter-spacing'),
                'line-height' => $this->getAttribute('line-height'),
                'text-decoration' => $this->getAttribute('text-decoration'),
                'text-transform' => $this->getAttribute('text-transform'),
            ], $padding),
            'td' => $padding,
        ];
    }

    /**
     * @return string
     */
    public function renderContent() {
        $href = $this->getAttribute('href');
        $baseUrl = $this->getAttribute('navbarBaseUrl');
        $cssClass = $this->getAttribute('css-class') ? ' ' . $this->getAttribute('css-class') : '';
        $attr = [
            'class' => 'c-link' . $cssClass,
            'href' => $baseUrl ? $baseUrl . $href : $href,
            'rel' => $this->getAttribute('rel'),
            'target' => $this->getAttribute('target'),
            'name' => $this->getAttribute('name'),
            'style' => 'a',
        ];

        return '
      <a' . $this->htmlAttributes($attr) . '>
        ' . $this->getContent() . '
      </a>
    ';
    }

    /**
     * @return string
     */
    public function render() {
        return '
        ' . Helper::conditionalTag('
          <td' . $this->htmlAttributes(['style' => 'td', 'class' => Helper::suffixCssClasses($this->getAttribute('css-class'), 'outlook')]) . '>
        ') . '
        ' . $this->renderContent() . '
        ' . Helper::conditionalTag('
          </td>
        ') . '
      ';
    }
}
