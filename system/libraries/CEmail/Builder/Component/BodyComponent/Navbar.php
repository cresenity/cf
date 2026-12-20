<?php

use CEmail_Builder_Helper as Helper;

class CEmail_Builder_Component_BodyComponent_Navbar extends CEmail_Builder_Component_BodyComponent {
    protected static $tagName = 'c-navbar';

    protected $allowedAttributes = [
        'align' => 'enum(left,center,right)',
        'base-url' => 'string',
        'hamburger' => 'string',
        'ico-align' => 'enum(left,center,right)',
        'ico-open' => 'string',
        'ico-close' => 'string',
        'ico-color' => 'color',
        'ico-font-size' => 'unit(px,%)',
        'ico-font-family' => 'string',
        'ico-text-transform' => 'string',
        'ico-padding' => 'unit(px,%){1,4}',
        'ico-padding-left' => 'unit(px,%)',
        'ico-padding-top' => 'unit(px,%)',
        'ico-padding-right' => 'unit(px,%)',
        'ico-padding-bottom' => 'unit(px,%)',
        'padding' => 'unit(px,%){1,4}',
        'padding-left' => 'unit(px,%)',
        'padding-top' => 'unit(px,%)',
        'padding-right' => 'unit(px,%)',
        'padding-bottom' => 'unit(px,%)',
        'ico-text-decoration' => 'string',
        'ico-line-height' => 'unit(px,%,)',
    ];

    protected $defaultAttributes = [
        'align' => 'center',
        'base-url' => null,
        'hamburger' => null,
        'ico-align' => 'center',
        'ico-open' => '&#9776;',
        'ico-close' => '&#8855;',
        'ico-color' => '#000000',
        'ico-font-size' => '30px',
        'ico-font-family' => 'Ubuntu, Helvetica, Arial, sans-serif',
        'ico-text-transform' => 'uppercase',
        'ico-padding' => '10px',
        'ico-text-decoration' => 'none',
        'ico-line-height' => '30px',
    ];

    /**
     * @return bool
     */
    public function hasHeadStyle() {
        return true;
    }

    /**
     * @return Closure
     */
    public function getHeadStyle() {
        return function ($breakpoint) {
            return '
      noinput.c-menu-checkbox { display:block!important; max-height:none!important; visibility:visible!important; }
      @media only screen and (max-width:' . Helper::makeLowerBreakpoint($breakpoint) . ') {
        .c-menu-checkbox[type="checkbox"] ~ .c-inline-links { display:none!important; }
        .c-menu-checkbox[type="checkbox"]:checked ~ .c-inline-links,
        .c-menu-checkbox[type="checkbox"] ~ .c-menu-trigger { display:block!important; max-width:none!important; max-height:none!important; font-size:inherit!important; }
        .c-menu-checkbox[type="checkbox"] ~ .c-inline-links > a { display:block!important; }
        .c-menu-checkbox[type="checkbox"]:checked ~ .c-menu-trigger .c-menu-icon-close { display:block!important; }
        .c-menu-checkbox[type="checkbox"]:checked ~ .c-menu-trigger .c-menu-icon-open { display:none!important; }
      }
    ';
        };
    }

    /**
     * @return array
     */
    public function getStyles() {
        return [
            'label' => [
                'display' => 'block',
                'cursor' => 'pointer',
                'mso-hide' => 'all',
                '-moz-user-select' => 'none',
                'user-select' => 'none',
                'color' => $this->getAttribute('ico-color'),
                'font-size' => $this->getAttribute('ico-font-size'),
                'font-family' => $this->getAttribute('ico-font-family'),
                'text-transform' => $this->getAttribute('ico-text-transform'),
                'text-decoration' => $this->getAttribute('ico-text-decoration'),
                'line-height' => $this->getAttribute('ico-line-height'),
                'padding' => $this->getAttribute('ico-padding'),
                'padding-top' => $this->getAttribute('ico-padding-top'),
                'padding-right' => $this->getAttribute('ico-padding-right'),
                'padding-bottom' => $this->getAttribute('ico-padding-bottom'),
                'padding-left' => $this->getAttribute('ico-padding-left'),
            ],
            'trigger' => [
                'display' => 'none',
                'max-height' => '0px',
                'max-width' => '0px',
                'font-size' => '0px',
                'overflow' => 'hidden',
            ],
            'icoOpen' => [
                'mso-hide' => 'all',
            ],
            'icoClose' => [
                'display' => 'none',
                'mso-hide' => 'all',
            ],
        ];
    }

    /**
     * @return string
     */
    public function renderHamburger() {
        $labelKey = bin2hex(random_bytes(8));

        return '
      <!--[if !mso]><!-->
        <input type="checkbox" id="' . $labelKey . '" class="c-menu-checkbox" style="display:none !important; max-height:0; visibility:hidden;" />
      <!--<![endif]-->
      <div' . $this->htmlAttributes(['class' => 'c-menu-trigger', 'style' => 'trigger']) . '>
        <label' . $this->htmlAttributes(['for' => $labelKey, 'class' => 'c-menu-label', 'style' => 'label', 'align' => $this->getAttribute('ico-align')]) . '>
          <span' . $this->htmlAttributes(['class' => 'c-menu-icon-open', 'style' => 'icoOpen']) . '>
            ' . $this->getAttribute('ico-open') . '
          </span>
          <span' . $this->htmlAttributes(['class' => 'c-menu-icon-close', 'style' => 'icoClose']) . '>
            ' . $this->getAttribute('ico-close') . '
          </span>
        </label>
      </div>
    ';
    }

    /**
     * @return string
     */
    public function render() {
        $align = $this->htmlAttributes(['align' => $this->getAttribute('align')]);

        return '
        ' . ($this->getAttribute('hamburger') === 'hamburger' ? $this->renderHamburger() : '') . '
        <div class="c-inline-links">
        ' . Helper::conditionalTag('
          <table role="presentation" border="0" cellpadding="0" cellspacing="0"' . $align . '>
            <tr>
        ') . '
          ' . $this->renderChildren(['attributes' => ['navbarBaseUrl' => $this->getAttribute('base-url')]]) . '
          ' . Helper::conditionalTag('
            </tr></table>
          ') . '
        </div>
    ';
    }
}
