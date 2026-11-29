@php
    use App\Support\BrandTheme;

    $brand = BrandTheme::color();
    $brandFg = BrandTheme::contentColor($brand);
@endphp
<style>
    :root {
        --color-primary: {{ $brand }};
        --color-primary-content: {{ $brandFg }};
        --primary-color: {{ $brand }};
        --primary-contrast: {{ $brandFg }};
    }
</style>
