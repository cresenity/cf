<?php

use CEmail_Builder_Helper as Helper;

class CEmail_Builder_Component_BodyComponent_Table extends CEmail_Builder_Component_BodyComponent {
    protected static $tagName = 'c-table';

    protected static $endingTag = true;

    protected $allowedAttributes = [
        'align' => 'enum(left,right,center)',
        'border' => 'string',
        'cellpadding' => 'integer',
        'cellspacing' => 'integer',
        'container-background-color' => 'color',
        'color' => 'color',
        'font-family' => 'string',
        'font-size' => 'unit(px)',
        'font-weight' => 'string',
        'line-height' => 'unit(px,%,)',
        'padding-bottom' => 'unit(px,%)',
        'padding-left' => 'unit(px,%)',
        'padding-right' => 'unit(px,%)',
        'padding-top' => 'unit(px,%)',
        'padding' => 'unit(px,%){1,4}',
        'role' => 'enum(none,presentation)',
        'table-layout' => 'enum(auto,fixed,initial,inherit)',
        'vertical-align' => 'enum(top,bottom,middle)',
        'width' => 'unit(px,%,auto)',
    ];

    protected $defaultAttributes = [
        'align' => 'left',
        'border' => 'none',
        'cellpadding' => '0',
        'cellspacing' => '0',
        'color' => '#000000',
        'font-family' => 'Ubuntu, Helvetica, Arial, sans-serif',
        'font-size' => '13px',
        'line-height' => '22px',
        'padding' => '10px 25px',
        'table-layout' => 'auto',
        'width' => '100%',
    ];

    /**
     * @return array
     */
    public function getStyles() {
        return [
            'table' => [
                'color' => $this->getAttribute('color'),
                'font-family' => $this->getAttribute('font-family'),
                'font-size' => $this->getAttribute('font-size'),
                'line-height' => $this->getAttribute('line-height'),
                'table-layout' => $this->getAttribute('table-layout'),
                'width' => $this->getAttribute('width'),
                'border' => $this->getAttribute('border'),
                'border-collapse' => $this->hasCellspacing() ? 'separate' : null,
            ],
        ];
    }

    /**
     * @return string|int
     */
    public function getWidth() {
        $width = (string) $this->getAttribute('width');
        if ($width === 'auto') {
            return $width;
        }
        $parsed = Helper::widthParser($width);

        return carr::get($parsed, 'unit') === '%' ? $width : carr::get($parsed, 'parsedWidth');
    }

    /**
     * @return bool
     */
    public function hasCellspacing() {
        $numeric = (float) preg_replace('/[^\d.]/', '', (string) $this->getAttribute('cellspacing'));

        return $numeric > 0;
    }

    /**
     * @return string
     */
    public function render() {
        $attr = [];
        $attr['cellpadding'] = $this->getAttribute('cellpadding');
        $attr['cellspacing'] = $this->getAttribute('cellspacing');
        $attr['role'] = $this->getAttribute('role');
        $attr['width'] = $this->getWidth();
        $attr['border'] = '0';
        $attr['style'] = 'table';

        return '
      <table' . $this->htmlAttributes($attr) . '>
        ' . $this->getContent() . '
      </table>
    ';
    }
}
