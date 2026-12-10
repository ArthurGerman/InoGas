@props(['titulo' => 'Acesso'])
<!DOCTYPE html>
<html lang="pt-BR" data-theme="light">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>InoGas - {{ $titulo }}</title>
    <link rel="icon" type="image/png" href="{{ asset('images/inogas-favicon.png') }}">
    <script>
        (function() {
            const t = localStorage.getItem('inogas-theme') || 'light';
            document.documentElement.setAttribute('data-theme', t);
        })();
    </script>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="flex items-center justify-center p-6">
    <div class="fixed top-6 right-6 z-20">
        <button type="button"
                onclick="toggleInoGasTheme()"
                class="theme-toggle-btn shadow-md"
                title="Alternar tema claro/escuro"
                aria-label="Alternar tema claro/escuro">
            <svg id="theme-icon-sun" class="w-5 h-5 hidden" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                <circle cx="12" cy="12" r="4"></circle>
                <path stroke-linecap="round" d="M12 2v2m0 16v2M4.93 4.93l1.41 1.41m11.32 11.32l1.41 1.41M2 12h2m16 0h2M4.93 19.07l1.41-1.41m11.32-11.32l1.41-1.41"></path>
            </svg>
            <svg id="theme-icon-moon" class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" d="M21 12.79A9 9 0 1111.21 3 7 7 0 0021 12.79z"></path>
            </svg>
        </button>
    </div>

    <div class="w-full max-w-4xl inogas-outer-box shadow-2xl">
        <div class="grid grid-cols-1 md:grid-cols-2 gap-6 items-center">
            {{-- Coluna Identidade + Mascote --}}
            <div class="inogas-inner-box flex flex-col items-center text-center justify-between h-full py-8">
                <div class="flex flex-row items-center justify-center gap-4 my-auto w-full">
                    <img src="{{ asset('images/inogas-logo.png') }}" alt="InoGas" class="w-40 sm:w-44 h-auto object-contain">
                    <img src="{{ asset('images/inogas-mascote.png') }}" alt="Mascote InoGas" class="w-32 sm:w-36 h-auto object-contain drop-shadow-lg">
                </div>
                <div class="mt-6">
                    <h2 class="text-lg font-bold">Monitoramento residencial de gás</h2>
                    <p class="text-xs opacity-80 mt-1">
                        Acompanhe o sensor em tempo real, consulte o histórico e receba alertas imediatos.
                    </p>
                </div>
            </div>

            {{-- Coluna Formulário --}}
            <div class="inogas-inner-box py-8">
                {{ $slot }}
            </div>
        </div>
    </div>
</body>
</html>