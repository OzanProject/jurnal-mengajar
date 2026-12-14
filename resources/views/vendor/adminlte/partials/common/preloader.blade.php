@inject('preloaderHelper', 'JeroenNoten\LaravelAdminLte\Helpers\PreloaderHelper')

@php
    $isCWrapperMode = $preloaderHelper->isPreloaderEnabled('cwrapper');

    $preloaderClasses = $preloaderHelper->makePreloaderClasses();
    $preloaderClasses .= ' d-flex flex-column justify-content-center align-items-center w-100 h-100 top-0 start-0 bg-body';
    $preloaderClasses .= $isCWrapperMode ? '' : ' position-fixed';

    $preloaderStyles = array_filter([
        $preloaderHelper->makePreloaderStyle(),
        $isCWrapperMode ? '' : 'z-index:9999',
        'transition:opacity .3s ease-in-out',
    ]);

    $imgEffect = (string) config('adminlte.preloader.img.effect', 'animation__shake');
    $imgKeyframes = null;

    if (preg_match('/^animation__(shake|wobble|flipInX|fadeIn|fadeOut|spin)$/', $imgEffect, $m)) {
        $imgKeyframes = $m[1];
    }

    $imgStyles = ['animation-iteration-count:infinite'];

    if ($imgKeyframes) {
        $imgStyles[] = "animation-name:{$imgKeyframes}";
        $imgStyles[] = 'animation-duration:1.2s';
    }
@endphp

<div id="adminlte-preloader" class="{{ $preloaderClasses }}" style="{{ implode(';', $preloaderStyles) }}">

    @hasSection('preloader')
        @yield('preloader')
    @else
        <img src="{{ config('adminlte.school_logo_url', asset(config('adminlte.preloader.img.path', 'vendor/adminlte/dist/assets/img/AdminLTELogo.png'))) }}"
             class="{{ $imgEffect }} mb-3"
             alt="{{ config('adminlte.preloader.img.alt', 'Logo Sekolah') }}"
             width="{{ config('adminlte.preloader.img.width', 72) }}"
             height="{{ config('adminlte.preloader.img.height', 72) }}"
             style="{{ implode(';', $imgStyles) }}">
        <div class="fw-semibold text-body">{{ config('adminlte.school_name', config('app.name')) }}</div>
        <small class="text-muted">Memuat Sistem Jurnal Mengajar...</small>
    @endif

</div>

<style>
    @media (prefers-reduced-motion: reduce) {
        #adminlte-preloader {
            transition: none !important;
        }

        #adminlte-preloader img {
            animation: none !important;
        }
    }
</style>

<script>
    (() => {
        'use strict';
        const preloader = document.getElementById('adminlte-preloader');

        if (! preloader) {
            return;
        }

        const hidePreloader = () => {
            preloader.style.opacity = '0';
            window.setTimeout(() => preloader.remove(), 300);
        };

        if (document.readyState === 'complete') {
            hidePreloader();
        } else {
            window.addEventListener('load', hidePreloader);
        }
    })();
</script>
