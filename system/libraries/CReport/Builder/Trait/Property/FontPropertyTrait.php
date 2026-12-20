<?php

trait CReport_Builder_Trait_Property_FontPropertyTrait {
    /**
     * @var null|CReport_Builder_Object_Font
     */
    protected $font;

    /**
     * @return CReport_Builder_Object_Font
     */
    public function getFont() {
        return $this->font;
    }

    /**
     * Returns the element font, creating a default one when none is set.
     *
     * @return CReport_Builder_Object_Font
     */
    protected function ensureFont() {
        if ($this->font === null) {
            $this->font = new CReport_Builder_Object_Font();
        }

        return $this->font;
    }

    /**
     * @param CReport_Builder_Object_Font $font
     *
     * @return $this
     */
    public function setFont(CReport_Builder_Object_Font $font) {
        $this->font = $font;

        return $this;
    }

    /**
     * @param string $fontName
     *
     * @return $this
     */
    public function setFontName($fontName) {
        $this->ensureFont()->setFontName($fontName);

        return $this;
    }

    /**
     * @param float $fontSize
     *
     * @return $this
     */
    public function setFontSize($fontSize) {
        $this->ensureFont()->setFontSize($fontSize);

        return $this;
    }

    /**
     * @param bool $isBold
     *
     * @return $this
     */
    public function setFontBold(bool $isBold = true) {
        $this->ensureFont()->setBold($isBold);

        return $this;
    }

    /**
     * @param bool $isItalic
     *
     * @return $this
     */
    public function setFontItalic(bool $isItalic = true) {
        $this->ensureFont()->setItalic($isItalic);

        return $this;
    }

    /**
     * @param bool $isUnderline
     *
     * @return $this
     */
    public function setFontUnderline(bool $isUnderline = true) {
        $this->ensureFont()->setUnderline($isUnderline);

        return $this;
    }

    /**
     * @param bool $isStrikeThrough
     *
     * @return $this
     */
    public function setFontStrikeThrough(bool $isStrikeThrough = true) {
        $this->ensureFont()->setStrikeThrough($isStrikeThrough);

        return $this;
    }

    /**
     * @return null|string
     */
    public function getFontName() {
        return $this->font === null ? null : $this->font->getFontName();
    }

    /**
     * @return null|float
     */
    public function getFontSize() {
        return $this->font === null ? null : $this->font->getFontSize();
    }

    /**
     * @return null|bool
     */
    public function fontIsBold() {
        return $this->font === null ? null : $this->font->isBold();
    }

    /**
     * @return null|bool
     */
    public function fontIsItalic() {
        return $this->font === null ? null : $this->font->isItalic();
    }

    /**
     * @return null|bool
     */
    public function fontIsUnderline() {
        return $this->font === null ? null : $this->font->isUnderline();
    }

    /**
     * @return null|bool
     */
    public function fontIsStrikeThrough() {
        return $this->font === null ? null : $this->font->isStrikeThrough();
    }
}
