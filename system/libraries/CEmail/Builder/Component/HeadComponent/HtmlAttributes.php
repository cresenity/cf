<?php

class CEmail_Builder_Component_HeadComponent_HtmlAttributes extends CEmail_Builder_Component_HeadComponent {
    protected static $tagName = 'c-html-attributes';

    /**
     * Kumpulkan c-selector path => [nama atribut => nilai] dari anak c-html-attribute.
     *
     * @return void
     */
    public function handler() {
        $globalData = $this->context->globalData();
        $map = $globalData->get('htmlAttributes', []);
        foreach ($this->getChildren() ?: [] as $selector) {
            if (!$selector instanceof CEmail_Builder_Node || $selector->getTagName() !== 'c-selector') {
                continue;
            }
            $path = (string) carr::get($selector->getAttributes(), 'path', '');
            if ($path === '') {
                continue;
            }
            $custom = [];
            foreach ($selector->getChildren() as $attribute) {
                $name = carr::get($attribute->getAttributes(), 'name');
                if ($attribute->getTagName() === 'c-html-attribute' && strlen((string) $name) > 0) {
                    $custom[$name] = $attribute->getContent();
                }
            }
            $map[$path] = array_merge(carr::get($map, $path, []), $custom);
        }
        $globalData->set('htmlAttributes', $map);
    }

    /**
     * Pasang atribut ke elemen yang cocok dengan selector CSS di HTML body.
     *
     * @param string $html
     * @param array  $map  selector => [nama atribut => nilai]
     *
     * @return string
     */
    public static function apply($html, array $map) {
        if (count($map) == 0) {
            return $html;
        }
        $rootId = 'c-html-attributes-root';
        $document = new DOMDocument('1.0', 'UTF-8');
        $previous = libxml_use_internal_errors(true);
        $document->loadHTML('<!DOCTYPE html><html><head><meta http-equiv="Content-Type" content="text/html; charset=utf-8"></head><body><div id="' . $rootId . '">' . $html . '</div></body></html>');
        libxml_clear_errors();
        libxml_use_internal_errors($previous);
        $xpath = new DOMXPath($document);
        $root = $xpath->query('//*[@id="' . $rootId . '"]')->item(0);
        if (!$root) {
            return $html;
        }
        $converter = new Symfony\Component\CssSelector\CssSelectorConverter();
        foreach ($map as $selector => $attributes) {
            $nodes = $xpath->query($converter->toXPath($selector, 'descendant::'), $root);
            if ($nodes === false) {
                continue;
            }
            foreach ($nodes as $node) {
                foreach ($attributes as $name => $value) {
                    $node->setAttribute($name, (string) $value);
                }
            }
        }
        $output = '';
        foreach ($root->childNodes as $child) {
            $output .= $document->saveHTML($child);
        }

        return $output;
    }
}
