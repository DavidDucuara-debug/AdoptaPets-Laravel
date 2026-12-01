<meta charset="utf-8" />
<meta name="viewport" content="width=device-width, initial-scale=1.0" />

<title>{{ $title ?? config('app.name', 'ADOPTAPETS') }}</title>

<link rel="preconnect" href="https://fonts.bunny.net">
<link href="https://fonts.bunny.net/css?family=inter:400,500,600,700" rel="stylesheet" />

@vite(['resources/css/app.css', 'resources/js/app.js'])

<script>
    // El diseño de ADOPTAPETS es claro por defecto; la persona puede cambiarlo en Configuración > Apariencia.
    try {
        if (! localStorage.getItem('flux.appearance')) {
            localStorage.setItem('flux.appearance', 'light');
        }
    } catch (e) {}
</script>
@fluxAppearance
