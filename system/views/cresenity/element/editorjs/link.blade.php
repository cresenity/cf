@php($linkUrl = preg_match('~^(https?://|mailto:|/[^/]|#)~i', trim((string) $link)) ? $link : '#')
@php($linkImage = preg_match('#^https?://#i', trim((string) ($meta['image']['url'] ?? ''))) ? $meta['image']['url'] : '')
<div class="cres-editor-js-block">
    <div class="cres-editor-js-link">
        <a href="{{ $linkUrl }}" class="cres-editor-js-link-content">
            @if (!empty($linkImage))
                <div class="cres-editor-js-link-image" style="background-image: url('{{ str_replace(['\'', '"', '(', ')', '\\'], ['%27', '%22', '%28', '%29', '%5C'], $linkImage) }}');"></div>
            @endif

            <h4>{{ $meta['title'] }}</h4>
            <p>
                {{ $meta['description'] }}
            </p>
            <p>
                <small>{{ $link }}</small>
            </p>
        </a>
    </div>
</div>
