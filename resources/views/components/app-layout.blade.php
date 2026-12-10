@props([
    'titulo' => 'Painel',
    'secao' => 'painel',
])
@php
    $usuario = auth()->user();
    $nomeUsuario = $usuario->name ?? 'Gabriel Luna';
    $inicialUsuario = mb_strtoupper(mb_substr($nomeUsuario, 0, 1));
    $papel = session('visao_papel', $usuario->papel ?? 'responsavel');
    $ehResponsavelReal = ($usuario->papel ?? 'responsavel') === 'responsavel';
@endphp
<!DOCTYPE html>
<html lang="pt-BR" data-theme="light">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>InoGas - {{ $titulo }}</title>
    <link rel="icon" type="image/png" href="{{ asset('images/inogas-favicon.png') }}">
    <link rel="apple-touch-icon" href="{{ asset('images/inogas-favicon.png') }}">
    <script>
        (function() {
            const t = localStorage.getItem('inogas-theme') || 'light';
            document.documentElement.setAttribute('data-theme', t);
        })();
    </script>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body>
<div class="inogas-shell">
    {{-- Menu Lateral: 354px x 1030px --}}
    <aside class="inogas-sidebar">
        <div>
            {{-- Logo InoGas --}}
            <a href="{{ route('painel') }}" class="sidebar-logo-wrap">
                <img src="{{ asset('images/inogas-logo.png') }}" alt="InoGas">
            </a>

            {{-- Grupo: Monitoramento --}}
            <div class="sidebar-group-card">
                <p class="sidebar-group-title">Monitoramento</p>
                <nav class="sidebar-nav-list">
                    <a href="{{ route('painel') }}"
                       class="sidebar-nav-btn {{ $secao === 'painel' ? 'is-active' : '' }}">
                        Painel
                    </a>
                    <a href="{{ route('historico') }}"
                       class="sidebar-nav-btn {{ $secao === 'historico' ? 'is-active' : '' }}">
                        Histórico
                    </a>
                    <a href="{{ route('alertas') }}"
                       class="sidebar-nav-btn {{ $secao === 'alertas' ? 'is-active' : '' }}">
                        Alertas
                    </a>
                </nav>
            </div>

            {{-- Grupo: Gestão --}}
            <div class="sidebar-group-card">
                <p class="sidebar-group-title">Gestão</p>
                <nav class="sidebar-nav-list">
                    <a href="{{ route('residencias') }}"
                       class="sidebar-nav-btn {{ $secao === 'residencias' ? 'is-active' : '' }}">
                        Minha casa e sensores
                    </a>
                    <a href="{{ route('moradores') }}"
                       class="sidebar-nav-btn {{ $secao === 'moradores' ? 'is-active' : '' }}">
                        Moradores
                    </a>
                    <a href="{{ route('configuracoes') }}"
                       class="sidebar-nav-btn {{ $secao === 'configuracoes' ? 'is-active' : '' }}">
                        Configurações
                    </a>
                </nav>
            </div>
        </div>

        {{-- Rodapé da Sidebar: Usuário + Botão Sair --}}
        <div>
            <a href="{{ route('configuracoes') }}" class="sidebar-user-card">
                <div class="sidebar-user-avatar">
                    {{ $inicialUsuario }}
                </div>
                <div class="min-w-0 flex-1">
                    <div class="font-semibold text-[15px] truncate">{{ $nomeUsuario }}</div>
                    <div class="text-xs opacity-75">
                        {{ $papel === 'morador' ? 'Morador' : 'Responsável' }}
                    </div>
                </div>
            </a>

            <form method="POST" action="{{ route('logout') }}">
                @csrf
                <button type="submit" class="sidebar-logout-btn">
                    Sair
                </button>
            </form>
        </div>
    </aside>

    {{-- Área Central: 1400px de largura --}}
    <main class="inogas-main">
        {{-- Barra Superior: 1400px x 63px --}}
        <header class="inogas-topbar">
            <div class="flex items-center gap-2 text-sm font-medium">
                <span class="opacity-70">InoGas</span>
                <span class="opacity-50">/</span>
                <span class="font-semibold">{{ $titulo }}</span>
            </div>

            <div class="flex items-center gap-3">
                @if($ehResponsavelReal && Route::has('visao.alternar'))
                    <form method="POST" action="{{ route('visao.alternar') }}">
                        @csrf
                        <button type="submit" class="btn-inogas-secondary text-xs">
                            {{ $papel === 'morador' ? 'Voltar para visão responsável' : 'Ver como morador' }}
                        </button>
                    </form>
                @endif

                {{-- Botão Redondo Sol / Lua para alternar Modo Claro e Escuro --}}
                <button type="button"
                        onclick="toggleInoGasTheme()"
                        class="theme-toggle-btn"
                        title="Alternar tema claro/escuro"
                        aria-label="Alternar tema claro/escuro">
                    {{-- Ícone de Sol (exibido no modo escuro para voltar ao claro) --}}
                    <svg id="theme-icon-sun" class="w-5 h-5 hidden" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                        <circle cx="12" cy="12" r="4"></circle>
                        <path stroke-linecap="round" d="M12 2v2m0 16v2M4.93 4.93l1.41 1.41m11.32 11.32l1.41 1.41M2 12h2m16 0h2M4.93 19.07l1.41-1.41m11.32-11.32l1.41-1.41"></path>
                    </svg>
                    {{-- Ícone de Lua (exibido no modo claro para ir ao escuro) --}}
                    <svg id="theme-icon-moon" class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M21 12.79A9 9 0 1111.21 3 7 7 0 0021 12.79z"></path>
                    </svg>
                </button>
            </div>
        </header>

        {{-- Mensagens Flash (Sucesso / Erro) --}}
        @if(session('sucesso') || session('status'))
            <div class="inogas-outer-box !py-4 border-l-4 border-[#5EBF2C]">
                <p class="text-sm font-semibold">{{ session('sucesso') ?? session('status') }}</p>
            </div>
        @endif

        @if($errors->any())
            <div class="inogas-outer-box !py-4 border-l-4 border-red-500">
                <ul class="text-sm space-y-1">
                    @foreach($errors->all() as $erro)
                        <li>{{ $erro }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        {{-- Conteúdo da Página --}}
        {{ $slot }}
    </main>
</div>
</body>
</html>