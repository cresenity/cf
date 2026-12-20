<?php

use CEmail_Builder_Helper as Helper;

class CEmail_Builder_Component_BodyComponent_AccordionElement extends CEmail_Builder_Component_BodyComponent {
    protected static $tagName = 'c-accordion-element';

    protected $allowedAttributes = [
        'background-color' => 'color',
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
    ];

    /**
     * @return array
     */
    public function getStyles() {
        return [
            'td' => [
                'padding' => '0px',
                'background-color' => $this->getAttribute('background-color'),
            ],
            'label' => [
                'font-size' => '13px',
                'font-family' => $this->getAttribute('font-family'),
            ],
            'input' => [
                'display' => 'none',
            ],
        ];
    }

    /**
     * @return CEmail_Builder_Context
     */
    public function getChildContext() {
        $context = clone $this->context;
        $context->set('elementFontFamily', $this->getAttribute('font-family'));

        return $context;
    }

    /**
     * Title/text yang tidak ditulis tetap dirender kosong, seperti MJML.
     *
     * @return string
     */
    public function handleMissingChildren() {
        $children = $this->getChildren() ?: [];
        $attributes = [];
        foreach (CEmail_Builder_Component_BodyComponent_Accordion::$inheritedAttributes as $name) {
            $attributes[$name] = $this->getAttribute($name);
        }
        $hasTag = function ($tagName) use ($children) {
            foreach ($children as $child) {
                if ($child instanceof CEmail_Builder_Node && $child->getTagName() === $tagName) {
                    return true;
                }
            }

            return false;
        };
        $result = [];
        if (!$hasTag('c-accordion-title')) {
            $result[] = (new CEmail_Builder_Component_BodyComponent_AccordionTitle(['attributes' => $attributes, 'context' => $this->getChildContext()]))->render();
        }
        $result[] = $this->renderChildren(['attributes' => $attributes]);
        if (!$hasTag('c-accordion-text')) {
            $result[] = (new CEmail_Builder_Component_BodyComponent_AccordionText(['attributes' => $attributes, 'context' => $this->getChildContext()]))->render();
        }

        return implode("\n", $result);
    }

    /**
     * @return string
     */
    public function render() {
        return '
      <tr' . $this->htmlAttributes(['class' => $this->getAttribute('css-class')]) . '>
        <td' . $this->htmlAttributes(['style' => 'td']) . '>
          <label' . $this->htmlAttributes(['class' => 'c-accordion-element', 'style' => 'label']) . '>
            ' . Helper::conditionalTag('
              <input' . $this->htmlAttributes(['class' => 'c-accordion-checkbox', 'type' => 'checkbox', 'style' => 'input']) . ' />
            ', true) . '
            <div>
              ' . $this->handleMissingChildren() . '
            </div>
          </label>
        </td>
      </tr>
    ';
    }
}
