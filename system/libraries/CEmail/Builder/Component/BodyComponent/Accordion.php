<?php

class CEmail_Builder_Component_BodyComponent_Accordion extends CEmail_Builder_Component_BodyComponent {
    protected static $tagName = 'c-accordion';

    /**
     * Atribut yang diturunkan ke element, title, dan text.
     *
     * @var array
     */
    public static $inheritedAttributes = [
        'border',
        'icon-align',
        'icon-width',
        'icon-height',
        'icon-position',
        'icon-wrapped-url',
        'icon-wrapped-alt',
        'icon-unwrapped-url',
        'icon-unwrapped-alt',
    ];

    protected $allowedAttributes = [
        'container-background-color' => 'color',
        'border' => 'string',
        'font-family' => 'string',
        'icon-align' => 'enum(top,middle,bottom)',
        'icon-width' => 'unit(px,%)',
        'icon-height' => 'unit(px,%)',
        'icon-wrapped-url' => 'string',
        'icon-wrapped-alt' => 'string',
        'icon-unwrapped-url' => 'string',
        'icon-unwrapped-alt' => 'string',
        'icon-position' => 'enum(left,right)',
        'padding-bottom' => 'unit(px,%)',
        'padding-left' => 'unit(px,%)',
        'padding-right' => 'unit(px,%)',
        'padding-top' => 'unit(px,%)',
        'padding' => 'unit(px,%){1,4}',
    ];

    protected $defaultAttributes = [
        'border' => '2px solid black',
        'font-family' => 'Ubuntu, Helvetica, Arial, sans-serif',
        'icon-align' => 'middle',
        'icon-wrapped-url' => 'https://i.imgur.com/bIXv1bk.png',
        'icon-wrapped-alt' => '+',
        'icon-unwrapped-url' => 'https://i.imgur.com/w4uTygT.png',
        'icon-unwrapped-alt' => '-',
        'icon-position' => 'right',
        'icon-height' => '32px',
        'icon-width' => '32px',
        'padding' => '10px 25px',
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
        return function () {
            return '
      noinput.c-accordion-checkbox { display:block!important; }
      @media yahoo, only screen and (min-width:0) {
        .c-accordion-element { display:block; }
        input.c-accordion-checkbox, .c-accordion-less { display:none!important; }
        input.c-accordion-checkbox + * .c-accordion-title { cursor:pointer; touch-action:manipulation; -webkit-user-select:none; -moz-user-select:none; user-select:none; }
        input.c-accordion-checkbox + * .c-accordion-content { overflow:hidden; display:none; }
        input.c-accordion-checkbox + * .c-accordion-more { display:block!important; }
        input.c-accordion-checkbox:checked + * .c-accordion-content { display:block; }
        input.c-accordion-checkbox:checked + * .c-accordion-more { display:none!important; }
        input.c-accordion-checkbox:checked + * .c-accordion-less { display:block!important; }
      }
      .moz-text-html input.c-accordion-checkbox + * .c-accordion-title { cursor: auto; touch-action: auto; -webkit-user-select: auto; -moz-user-select: auto; user-select: auto; }
      .moz-text-html input.c-accordion-checkbox + * .c-accordion-content { overflow: hidden; display: block; }
      .moz-text-html input.c-accordion-checkbox + * .c-accordion-ico { display: none; }
      @goodbye { @gmail }
    ';
        };
    }

    /**
     * @return array
     */
    public function getStyles() {
        return [
            'table' => [
                'width' => '100%',
                'border-collapse' => 'collapse',
                'border' => $this->getAttribute('border'),
                'border-bottom' => 'none',
                'font-family' => $this->getAttribute('font-family'),
            ],
        ];
    }

    /**
     * @return CEmail_Builder_Context
     */
    public function getChildContext() {
        $context = clone $this->context;
        $context->set('accordionFontFamily', $this->getAttribute('font-family'));

        return $context;
    }

    /**
     * @return array
     */
    public function getInheritedAttributes() {
        $result = [];
        foreach (static::$inheritedAttributes as $name) {
            $result[$name] = $this->getAttribute($name);
        }

        return $result;
    }

    /**
     * @return string
     */
    public function render() {
        return '
      <table' . $this->htmlAttributes(['cellspacing' => '0', 'cellpadding' => '0', 'class' => 'c-accordion', 'style' => 'table']) . '>
        <tbody>
          ' . $this->renderChildren(['attributes' => $this->getInheritedAttributes()]) . '
        </tbody>
      </table>
    ';
    }
}
