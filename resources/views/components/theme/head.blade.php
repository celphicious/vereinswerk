{{--
  Gibt das aktive Farbschema als CSS-Variablen inline aus (nach dem Vite-CSS einbinden).
  Das <html>-Element braucht zusätzlich {!! app(\App\Services\ThemeService::class)->htmlAttributes() !!}
  (Sidebar-Stil und Eckenradius).
--}}
@php($vwTheme = app(\App\Services\ThemeService::class))
<style id="vw-theme">{!! $vwTheme->cssVariables() !!}</style>
<meta name="theme-color" content="{{ $vwTheme->current()['colors']['deep'] }}">
