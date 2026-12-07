{{--
    Tracking tags and custom code configured in the dashboard (`settings` table).
    `data-navigate-once` keeps wire:navigate from running them again on every page change.
--}}
@php
    $settings = Site::settings();
    $ga = $settings['google_analytics_id'] ?? null;
    $gtm = $settings['google_tag_manager_id'] ?? null;
    $pixel = $settings['facebook_pixel_id'] ?? null;
    $customHead = $settings['custom_head_script'] ?? null;
@endphp

@if (filled($ga))
    <script async src="https://www.googletagmanager.com/gtag/js?id={{ rawurlencode($ga) }}" data-navigate-once></script>
    <script data-navigate-once>window.dataLayer=window.dataLayer||[];function gtag(){dataLayer.push(arguments);}gtag('js',new Date());gtag('config',{!! Js::encode($ga) !!});</script>
@endif

@if (filled($gtm))
    <script data-navigate-once>(function(w,d,s,l,i){w[l]=w[l]||[];w[l].push({'gtm.start':new Date().getTime(),event:'gtm.js'});var f=d.getElementsByTagName(s)[0],j=d.createElement(s),dl=l!='dataLayer'?'&l='+l:'';j.async=true;j.src='https://www.googletagmanager.com/gtm.js?id='+i+dl;f.parentNode.insertBefore(j,f);})(window,document,'script','dataLayer',{!! Js::encode($gtm) !!});</script>
@endif

@if (filled($pixel))
    <script data-navigate-once>!function(f,b,e,v,n,t,s){if(f.fbq)return;n=f.fbq=function(){n.callMethod?n.callMethod.apply(n,arguments):n.queue.push(arguments)};if(!f._fbq)f._fbq=n;n.push=n;n.loaded=!0;n.version='2.0';n.queue=[];t=b.createElement(e);t.async=!0;t.src=v;s=b.getElementsByTagName(e)[0];s.parentNode.insertBefore(t,s)}(window,document,'script','https://connect.facebook.net/en_US/fbevents.js');fbq('init',{!! Js::encode($pixel) !!});fbq('track','PageView');</script>
@endif

@if (filled($customHead))
    {!! preg_replace('/<script\b/i', '<script data-navigate-once', $customHead) !!}
@endif
