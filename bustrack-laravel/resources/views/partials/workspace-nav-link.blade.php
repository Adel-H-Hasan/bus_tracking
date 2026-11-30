@php([$label, $href, $current, $symbol, $count] = $link)
<a href="{{ $href }}" @if($current) aria-current="page" @endif>
    <span class="nav-symbol" aria-hidden="true">{{ $symbol }}</span><span>{{ $label }}</span>
    @if($count)<small class="badge">{{ $count }}</small>@endif
</a>
