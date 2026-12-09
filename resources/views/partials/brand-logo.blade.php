{{--
  logoVariant: default = dark PNG (sidebar, hero, dark panels) | light = white-bg wordmark (navbar, light panels)
--}}
@php
    $variant = $logoVariant ?? 'default';
    $src = $variant === 'light'
        ? asset('images/pmo-ai-logo-wordmark-light.jpg')
        : asset('images/pmo-ai-logo.png');
@endphp
<img src="{{ $src }}"
     alt="PMO AI — Intelligent Project Management"
     class="pmo-brand-img {{ $logoClass ?? 'pmo-brand-img--horizontal' }}"
     @isset($logoWidth) width="{{ $logoWidth }}" @endisset
     @isset($logoHeight) height="{{ $logoHeight }}" @endisset
     loading="lazy">