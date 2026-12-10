<x-app-layout titulo="Painel" secao="painel">
    @php
        $primeiroNome = explode(' ', trim(auth()->user()->name ?? 'Gabriel'))[0];
        $locaisList = $locais ?? collect();
        $sensoresList = $sensores ?? collect();
        $localAtual = $localSelecionado ?? $locaisList->first();
        $sensorAtual = $sensorSelecionado ?? $sensoresList->first();

        $valorInicial = isset($ultimaLeitura->valor) ? (int) $ultimaLeitura->valor : null;
        $limiteMedio = 200;
        $limiteAlto = 500;
    @endphp

    {{-- Caixa Central 1: Cabeçalho, Mascote e Duas Colunas Principais --}}
    <section class="inogas-outer-box" data-painel-monitoramento
             data-endpoint="{{ Route::has('painel.dados') ? route('painel.dados') : url('/painel/dados') }}"
             data-dispositivo-id="{{ $sensorAtual->id ?? '' }}"
             data-limite-medio="{{ $limiteMedio }}"
             data-limite-alto="{{ $limiteAlto }}">

        {{-- Topo da Caixa 1: Título + Saudação com Mascote --}}
        <div class="flex flex-col lg:flex-row lg:items-center justify-between gap-6 mb-6">
            <div>
                <h1 class="text-2xl font-bold">Como está sua casa</h1>
                <p class="text-sm opacity-80 mt-1">Leituras e contexto do sensor selecionado em tempo real.</p>

                <div class="flex flex-wrap items-center gap-3 mt-4">
                    <button type="button" id="btn-ativar-som" class="btn-inogas-secondary">
                        Ativar avisos sonoros
                    </button>
                    <span class="inogas-badge badge-neutral" id="painel-status-badge">
                        Status: Aguardando leitura
                    </span>
                </div>
            </div>

            {{-- Card de Saudação + Mascote InoGas --}}
            <div class="mascot-greeting-card min-w-[300px] lg:min-w-[340px]">
                <p class="text-lg font-bold leading-tight" id="mascote-titulo">
                    Olá {{ $primeiroNome }}!
                </p>
                <p class="text-sm opacity-85 mt-1" id="mascote-subtitulo">
                    Tudo seguro por aqui.
                </p>
                <img src="{{ asset('images/inogas-mascote.png') }}"
                     alt="Mascote InoGas"
                     class="mascot-greeting-img">
            </div>
        </div>

        {{-- Filtro de Residência e Sensor --}}
        <form method="GET" action="{{ route('painel') }}" class="inogas-inner-box !p-4 mb-6">
            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                <div>
                    <label class="block text-xs font-semibold mb-1.5">Residência</label>
                    <select name="local_id" onchange="this.form.submit()" class="inogas-select">
                        @forelse($locaisList as $local)
                            <option value="{{ $local->id }}" {{ ($localAtual->id ?? null) == $local->id ? 'selected' : '' }}>
                                {{ $local->nome }}
                            </option>
                        @empty
                            <option value="">Residência Principal</option>
                        @endforelse
                    </select>
                </div>

                <div>
                    <label class="block text-xs font-semibold mb-1.5">Sensor</label>
                    <select name="dispositivo_id" onchange="this.form.submit()" class="inogas-select">
                        @forelse($sensoresList as $sensor)
                            <option value="{{ $sensor->id }}" {{ ($sensorAtual->id ?? null) == $sensor->id ? 'selected' : '' }}>
                                {{ $sensor->nome }}
                            </option>
                        @empty
                            <option value="">Nenhum sensor cadastrado</option>
                        @endforelse
                    </select>
                </div>
            </div>
        </form>

        {{-- Duas Caixas Internas Lado a Lado --}}
        <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
            {{-- Caixa Interna Esquerda: Novo Botijão Animado + Índice de Concentração --}}
            <div class="inogas-inner-box flex flex-col justify-between min-h-[340px]">
                <div class="flex flex-col sm:flex-row items-center justify-center gap-6 my-auto py-2">
                    {{-- Container do Botijão SVG + Camadas de Animação --}}
                    <div class="relative aspect-[300/440] w-[195px] sm:w-[220px] shrink-0">
                        <svg id="inogas-cylinder-svg"
                             viewBox="0 0 300 440"
                             role="img"
                             aria-label="Cilindro de gás"
                             class="absolute inset-0 size-full cylinder-offline-svg">
                            <defs>
                                <linearGradient id="inogas-corpo" x1="0" x2="1" y1="0" y2="0">
                                    <stop offset="0" stop-color="#6f7f93" />
                                    <stop offset="0.22" stop-color="#e9eff6" />
                                    <stop offset="0.5" stop-color="#b9c5d3" />
                                    <stop offset="0.82" stop-color="#8a98aa" />
                                    <stop offset="1" stop-color="#5d6b7e" />
                                </linearGradient>
                                <linearGradient id="inogas-latao" x1="0" x2="1" y1="0" y2="0">
                                    <stop offset="0" stop-color="#8a6a2c" />
                                    <stop offset="0.4" stop-color="#e7c872" />
                                    <stop offset="1" stop-color="#7a5a22" />
                                </linearGradient>
                                <linearGradient id="inogas-nivel-grad" x1="0" x2="0" y1="0" y2="1">
                                    <stop id="inogas-nivel-stop-top" offset="0" stop-color="#64748b" stop-opacity="0.95" />
                                    <stop id="inogas-nivel-stop-bot" offset="1" stop-color="#64748b" stop-opacity="0.6" />
                                </linearGradient>
                                <radialGradient id="inogas-chao-grad" cx="0.5" cy="0.5" r="0.5">
                                    <stop id="inogas-chao-stop" offset="0" stop-color="#64748b" stop-opacity="0.55" />
                                    <stop offset="1" stop-color="#64748b" stop-opacity="0" />
                                </radialGradient>
                                <clipPath id="inogas-tubo-clip">
                                    <rect x="114" y="176" width="72" height="198" rx="8" />
                                </clipPath>
                            </defs>

                            {{-- Brilho e base no chão --}}
                            <ellipse cx="150" cy="414" rx="122" ry="16" fill="url(#inogas-chao-grad)" />
                            <ellipse id="inogas-base-ring" cx="150" cy="410" rx="92" ry="9" fill="#0b2a3c" stroke="#64748b" stroke-opacity="0.5" />

                            {{-- Pé do botijão --}}
                            <rect x="62" y="396" width="176" height="14" rx="7" fill="url(#inogas-corpo)" />

                            {{-- Corpo principal do cilindro --}}
                            <path d="M70 168 C70 124 104 112 126 108 L174 108 C196 112 230 124 230 168 L230 394 L70 394 Z"
                                  fill="url(#inogas-corpo)" />
                            <rect x="82" y="150" width="10" height="230" rx="5" fill="#fff" opacity="0.28" />
                            <rect x="70" y="384" width="160" height="12" fill="#000" opacity="0.12" />

                            {{-- Pescoço e válvula de latão --}}
                            <rect x="126" y="88" width="48" height="26" rx="5" fill="url(#inogas-corpo)" />
                            <rect x="102" y="70" width="40" height="16" rx="3" fill="url(#inogas-latao)" />
                            <rect x="98" y="72" width="8" height="12" rx="2" fill="#4b3a14" />
                            <rect x="158" y="70" width="26" height="14" rx="3" fill="url(#inogas-latao)" />
                            <rect x="134" y="52" width="32" height="42" rx="5" fill="url(#inogas-latao)" />
                            <rect x="118" y="40" width="64" height="12" rx="6" fill="url(#inogas-corpo)" />

                            {{-- Manômetro --}}
                            <circle cx="208" cy="77" r="21" fill="url(#inogas-corpo)" />
                            <circle cx="208" cy="77" r="16" fill="#f4f7fa" />
                            <path d="M219 66 A16 16 0 0 1 224 77" stroke="#dc2626" stroke-width="3" fill="none" stroke-linecap="round" />
                            <line id="inogas-manometro-ponteiro" x1="208" y1="77" x2="198" y2="68" stroke="#1e293b" stroke-width="1.8" stroke-linecap="round" />
                            <circle cx="208" cy="77" r="2.2" fill="#1e293b" />

                            {{-- Moldura e fundo do visor graduado --}}
                            <rect x="108" y="170" width="84" height="210" rx="14" fill="#c5cfdb" opacity="0.9" />
                            <rect x="114" y="176" width="72" height="198" rx="8" fill="#0a1a2c" />

                            {{-- Barra interna animada de nível --}}
                            <g clip-path="url(#inogas-tubo-clip)">
                                <rect id="inogas-nivel-barra"
                                      x="114" y="176" width="72" height="198"
                                      fill="url(#inogas-nivel-grad)"
                                      style="transform-box: fill-box; transform-origin: bottom; transform: scaleY(0); transition: transform 0.9s ease-out;" />
                            </g>

                            {{-- Escala graduada (21 marcações) --}}
                            <g stroke="#e2eaf2" stroke-opacity="0.75" stroke-linecap="round">
                                <line x1="150" y1="182" x2="150" y2="368" stroke-width="1.5" />
                                @for($i = 0; $i <= 20; $i++)
                                    @php
                                        $y = 368 - ($i * 186) / 20;
                                        $maior = $i % 5 === 0;
                                    @endphp
                                    <line x1="{{ 150 - ($maior ? 18 : 9) }}"
                                          x2="{{ 150 + ($maior ? 18 : 9) }}"
                                          y1="{{ $y }}"
                                          y2="{{ $y }}"
                                          stroke-width="{{ $maior ? '1.8' : '1.1' }}" />
                                @endfor
                            </g>

                            {{-- Seta indicadora lateral --}}
                            <g id="inogas-seta-grupo" style="opacity: 0; transition: transform 0.9s ease-out, opacity 0.3s ease;">
                                <polygon id="inogas-seta-poligono"
                                         points="190,374 208,364 208,384"
                                         fill="#22c55e"
                                         stroke="#ffffff"
                                         stroke-opacity="0.5"
                                         stroke-linejoin="round" />
                            </g>
                        </svg>

                        {{-- Camadas sobrepostas de efeitos (brilho verde, fumaça de vazamento e alerta offline) --}}
                        <div id="inogas-gas-effects" aria-hidden="true" class="pointer-events-none absolute inset-0">
                            {{-- Animação padrão de Sem Sinal / Offline --}}
                            <div class="gas-offline-pulse absolute inset-x-4 top-[42%] rounded-xl bg-slate-900/85 border border-slate-500/40 px-3 py-2 text-center backdrop-blur-xs">
                                <span class="block text-xs font-bold uppercase tracking-wider text-slate-200">Sem sinal</span>
                                <span class="block text-[11px] text-slate-400">Aguardando ESP32</span>
                            </div>
                        </div>
                    </div>

                    {{-- Coluna Direita do Card: Índice de Concentração + Legenda de Status --}}
                    <div class="flex w-full max-w-[210px] flex-col gap-5 sm:w-auto">
                        <div>
                            <p class="text-base leading-tight font-bold">
                                Concentração<br>de gás
                            </p>
                            <p class="mt-2 flex items-baseline gap-1.5 tabular-nums">
                                <span id="leitura-valor-principal" class="text-4xl font-extrabold tracking-tight" style="color: #64748b;">
                                    {{ $valorInicial ?? '—' }}
                                </span>
                                <span id="leitura-unidade-texto" class="text-sm opacity-75">
                                    {{ $valorInicial !== null ? 'ppm' : 'sem leitura' }}
                                </span>
                            </p>
                            <p id="leitura-status-resumo" class="text-xs font-semibold mt-1 opacity-80">
                                Sem comunicação com o sensor
                            </p>
                        </div>

                        <ul class="flex flex-col gap-3" aria-label="Legenda dos níveis">
                            <li data-legenda-nivel="baixo" class="flex items-center gap-3 opacity-55 transition-all duration-300">
                                <span data-legenda-dot class="size-5 shrink-0 rounded-full transition-shadow" style="background-color: #22c55e;"></span>
                                <span class="flex flex-col leading-tight">
                                    <span data-legenda-titulo class="text-base">Baixo</span>
                                    <span class="text-xs opacity-75">até {{ $limiteMedio }}</span>
                                </span>
                            </li>
                            <li data-legenda-nivel="medio" class="flex items-center gap-3 opacity-55 transition-all duration-300">
                                <span data-legenda-dot class="size-5 shrink-0 rounded-full transition-shadow" style="background-color: #f59e0b;"></span>
                                <span class="flex flex-col leading-tight">
                                    <span data-legenda-titulo class="text-base">Médio</span>
                                    <span class="text-xs opacity-75">{{ $limiteMedio }} a {{ $limiteAlto }}</span>
                                </span>
                            </li>
                            <li data-legenda-nivel="alto" class="flex items-center gap-3 opacity-55 transition-all duration-300">
                                <span data-legenda-dot class="size-5 shrink-0 rounded-full transition-shadow" style="background-color: #dc2626;"></span>
                                <span class="flex flex-col leading-tight">
                                    <span data-legenda-titulo class="text-base">Alto</span>
                                    <span class="text-xs opacity-75">acima de {{ $limiteAlto }}</span>
                                </span>
                            </li>
                        </ul>
                    </div>
                </div>
            </div>

            {{-- Caixa Interna Direita: Última Atualização --}}
            <div class="inogas-inner-box flex flex-col justify-between min-h-[340px]">
                <div>
                    <p class="text-[11px] font-bold uppercase tracking-wider opacity-70">Última atualização</p>
                    <h2 class="text-lg font-bold mt-0.5">Recebimento dos dados</h2>

                    <div class="mt-4 flex items-center gap-2.5">
                        <span class="w-3 h-3 rounded-full bg-[#64748b]" id="status-conexao-dot"></span>
                        <div>
                            <p class="text-sm font-bold" id="status-conexao-titulo">
                                {{ isset($ultimaLeitura) ? 'Sensor conectado' : 'Aguardando dados' }}
                            </p>
                            <p class="text-xs opacity-75" id="status-conexao-sub">
                                {{ isset($ultimaLeitura) ? 'Leituras chegando normalmente.' : 'Nenhuma leitura recebida ainda.' }}
                            </p>
                        </div>
                    </div>

                    <div class="mt-6 space-y-3 text-sm border-t border-black/10 dark:border-white/10 pt-4">
                        <div class="flex justify-between">
                            <span class="opacity-75">Hora da leitura</span>
                            <span class="font-semibold" id="leitura-hora">
                                {{ isset($ultimaLeitura->created_at) ? $ultimaLeitura->created_at->format('H:i:s') : '--:--:--' }}
                            </span>
                        </div>
                        <div class="flex justify-between">
                            <span class="opacity-75">Chegou há</span>
                            <span class="font-semibold" id="leitura-tempo-atras">
                                {{ isset($ultimaLeitura->created_at) ? $ultimaLeitura->created_at->diffForHumans() : '—' }}
                            </span>
                        </div>
                        <div class="flex justify-between">
                            <span class="opacity-75">Status enviado pelo sensor</span>
                            <span class="font-semibold" id="leitura-status-sensor">
                                {{ $ultimaLeitura->status ?? '—' }}
                            </span>
                        </div>
                    </div>
                </div>

                <p class="text-xs opacity-70 mt-4">
                    Se o sensor ficar 30 segundos sem enviar nova leitura, o painel exibe "Sem sinal".
                </p>
            </div>
        </div>
    </section>

    {{-- Caixa Central 2: Evolução das Leituras e Resumo do Sensor --}}
    <section class="inogas-outer-box">
        <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
            <div class="inogas-inner-box lg:col-span-2 flex flex-col justify-between min-h-[260px]">
                <div class="flex items-center justify-between mb-4">
                    <div>
                        <h2 class="text-lg font-bold">Evolução das leituras</h2>
                        <p class="text-xs opacity-75">Últimas 20 leituras recebidas nesta tela.</p>
                    </div>
                    <a href="{{ route('historico') }}" class="btn-inogas-secondary">Ver histórico</a>
                </div>

                <div class="flex-1 flex items-center justify-center rounded-xl p-4 border border-dashed border-current/20" id="grafico-leituras-container">
                    <canvas id="graficoLeituras" class="w-full max-h-48"></canvas>
                </div>
            </div>

            <div class="inogas-inner-box flex flex-col justify-between">
                <div>
                    <p class="text-[11px] font-bold uppercase tracking-wider opacity-70">Seu sensor</p>
                    <h2 class="text-xl font-bold mt-1">{{ $sensorAtual->nome ?? 'Sensor Fogão' }}</h2>
                    <p class="text-sm opacity-80 mt-1">
                        {{ $localAtual->nome ?? 'Residência Principal' }}
                        @if(isset($sensorAtual->local->nome))
                            › {{ $sensorAtual->local->nome }}
                        @endif
                    </p>

                    <div class="mt-4">
                        <span class="inogas-badge badge-neutral" id="card-sensor-badge">
                            {{ isset($ultimaLeitura) ? 'Monitorando' : 'Aguardando dados' }}
                        </span>
                    </div>
                </div>

                <div class="mt-6 pt-4 border-t border-current/10 text-xs opacity-75">
                    O InoGas é um protótipo de monitoramento IoT (ESP32 + MQ-2) e não substitui um detector certificado.
                </div>
            </div>
        </div>
    </section>
</x-app-layout>