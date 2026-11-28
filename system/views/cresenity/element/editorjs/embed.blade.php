@php($embedUrl = preg_match('#^https?://#i', trim((string) $embed)) ? $embed : 'about:blank')
<div class="cres-editor-js-block">
    <div class="cres-editor-js-embed">
        <iframe
                width="{{ $width }}px"
                height="{{ $height }}px"
                frameborder="0"
                allowfullscreen=""
                src="{{ $embedUrl }}"></iframe>

        <div class="caption">
            {{ $caption }}
        </div>
    </div>
</div>
