<?php

class CEmail_Builder {
    protected $components;
    protected static $instance;

    public static function instance() {
        if (static::$instance == null) {
            static::$instance = new CEmail_Builder();
        }
        return static::$instance;
    }

    public function __construct() {
        $this->registerComponent(CEmail_Builder_Component_BodyComponent_Body::class);
        $this->registerComponent(CEmail_Builder_Component_BodyComponent_Section::class);
        $this->registerComponent(CEmail_Builder_Component_BodyComponent_Column::class);
        $this->registerComponent(CEmail_Builder_Component_BodyComponent_Text::class);
        $this->registerComponent(CEmail_Builder_Component_BodyComponent_Image::class);
        $this->registerComponent(CEmail_Builder_Component_BodyComponent_Button::class);
        $this->registerComponent(CEmail_Builder_Component_BodyComponent_Raw::class);
        $this->registerComponent(CEmail_Builder_Component_BodyComponent_Social::class);
        $this->registerComponent(CEmail_Builder_Component_BodyComponent_SocialElement::class);
        $this->registerComponent(CEmail_Builder_Component_BodyComponent_Divider::class);
        $this->registerComponent(CEmail_Builder_Component_BodyComponent_Group::class);
        $this->registerComponent(CEmail_Builder_Component_BodyComponent_Spacer::class);
        $this->registerComponent(CEmail_Builder_Component_BodyComponent_Wrapper::class);
        $this->registerComponent(CEmail_Builder_Component_BodyComponent_Table::class);
        $this->registerComponent(CEmail_Builder_Component_BodyComponent_Hero::class);
        $this->registerComponent(CEmail_Builder_Component_BodyComponent_Navbar::class);
        $this->registerComponent(CEmail_Builder_Component_BodyComponent_NavbarLink::class);
        $this->registerComponent(CEmail_Builder_Component_BodyComponent_Carousel::class);
        $this->registerComponent(CEmail_Builder_Component_BodyComponent_CarouselImage::class);
        $this->registerComponent(CEmail_Builder_Component_BodyComponent_Accordion::class);
        $this->registerComponent(CEmail_Builder_Component_BodyComponent_AccordionElement::class);
        $this->registerComponent(CEmail_Builder_Component_BodyComponent_AccordionTitle::class);
        $this->registerComponent(CEmail_Builder_Component_BodyComponent_AccordionText::class);
        $this->registerComponent(CEmail_Builder_Component_HeadComponent_Head::class);
        $this->registerComponent(CEmail_Builder_Component_HeadComponent_Attributes::class);
        $this->registerComponent(CEmail_Builder_Component_HeadComponent_Style::class);
        $this->registerComponent(CEmail_Builder_Component_HeadComponent_Title::class);
        $this->registerComponent(CEmail_Builder_Component_HeadComponent_Preview::class);
        $this->registerComponent(CEmail_Builder_Component_HeadComponent_Font::class);
        $this->registerComponent(CEmail_Builder_Component_HeadComponent_Breakpoint::class);
        $this->registerComponent(CEmail_Builder_Component_HeadComponent_HtmlAttributes::class);
    }

    public function registerComponent($componentClass) {
        $name = carr::last(explode('_', $componentClass));
        $this->components[cstr::kebabCase($name)] = $componentClass;
    }

    public function createComponent($name, $options = []) {
        $componentClass = carr::get($this->components, $name);
        if ($componentClass) {
            $component = new $componentClass($options);
            if ($component->hasHeadStyle()) {
                $component->getContext()->addHeadStyle($name, $component->getHeadStyle());
            }
            if ($component->hasComponentHeadStyle()) {
                $component->getContext()->addComponentHeadStyle($name, $component->getComponentHeadStyle());
            }
            return $component;
        }
        throw new Exception('component not found:' . $name);
        return null;
    }

    public function components() {
        return $this->components;
    }

    /**
     * @return CEmail_Builder_GlobalData
     */
    public function globalData() {
        return CEmail_Builder_GlobalData::instance();
    }

    public function determineTypeAdapter($typeConfig) {
        return CEmail_Builder_Type_TypeFactory::getAdapter($typeConfig);
    }

    public function toHtml($xml, $options = []) {
        $parser = new CEmail_Builder_Parser($xml, $options);
        return $parser->parse();
    }

    /**
     * @return \CEmail_Builder_RuntimeBuilder
     */
    public function createRuntimeBuilder() {
        return new CEmail_Builder_RuntimeBuilder();
    }
}
