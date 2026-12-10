<x-app-layout titulo="Alertas" secao="alertas">
    {{-- Caixa 1: Filtros e Ações Rápidas --}}
    <section class="inogas-outer-box">
        <div class="mb-5">
            <h1 class="text-2xl font-bold">Alertas</h1>
            <p class="text-sm opacity-80 mt-1">Como o InoGas avisa e orienta em caso de vazamento.</p>
        </div>

        <div class="inogas-inner-box mb-5">
            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                <div>
                    <label class="block text-xs font-semibold mb-1.5">Residência</label>
                    <select class="inogas-select">
                        @forelse($locais ?? [] as $local)
                            <option value="{{ $local->id }}">{{ $local->nome }}</option>
                        @empty
                            <option>Residência Principal</option>
                        @endforelse
                    </select>
                </div>
                <div>
                    <label class="block text-xs font-semibold mb-1.5">Sensor</label>
                    <select class="inogas-select">
                        @forelse($sensores ?? [] as $sensor)
                            <option value="{{ $sensor->id }}">{{ $sensor->nome }}</option>
                        @empty
                            <option>Sensor Fogão</option>
                        @endforelse
                    </select>
                </div>
            </div>
        </div>

        <div class="inogas-inner-box flex flex-wrap items-center justify-between gap-4">
            <div>
                <h2 class="text-base font-bold">Os alertas reais aparecem no Painel e no Histórico</h2>
                <p class="text-xs opacity-80 mt-0.5">Quando a leitura passa do limite, o Painel exibe o alerta na hora e o Histórico registra o pico.</p>
            </div>
            <div class="flex gap-3">
                <a href="{{ route('painel') }}" class="btn-inogas-primary">Ir para o Painel</a>
                <a href="{{ route('historico') }}" class="btn-inogas-secondary">Ver histórico</a>
            </div>
        </div>
    </section>

    {{-- Caixa 2: Linha do Tempo + Checklist de Emergência --}}
    <section class="inogas-outer-box space-y-6">
        <div class="inogas-inner-box">
            <p class="text-[11px] font-bold uppercase tracking-wider opacity-70">Linha do tempo do alerta</p>
            <h2 class="text-lg font-bold mb-4">Como o aviso escala</h2>

            <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                <div class="p-4 rounded-xl border border-current/15">
                    <span class="inogas-badge badge-ok mb-2">Etapa 1</span>
                    <h3 class="font-bold text-sm">1. Aviso na tela</h3>
                    <p class="text-xs opacity-80 mt-1">O Painel mostra o alerta imediatamente com o botão "Estou ciente".</p>
                </div>
                <div class="p-4 rounded-xl border border-current/15">
                    <span class="inogas-badge badge-warn mb-2">Etapa 2</span>
                    <h3 class="font-bold text-sm">2. Alarme sonoro e voz</h3>
                    <p class="text-xs opacity-80 mt-1">O alarme toca e a síntese de voz informa o nível detectado.</p>
                </div>
                <div class="p-4 rounded-xl border border-current/15">
                    <span class="inogas-badge badge-danger mb-2">Etapa 3</span>
                    <h3 class="font-bold text-sm">3. Aviso ao responsável</h3>
                    <p class="text-xs opacity-80 mt-1">Se ninguém confirmar, uma notificação é enviada ao responsável.</p>
                </div>
            </div>
        </div>

        <div class="inogas-inner-box">
            <p class="text-[11px] font-bold uppercase tracking-wider opacity-70">Checklist de emergência</p>
            <h2 class="text-lg font-bold mb-1">Passos em ordem</h2>
            <p class="text-xs opacity-75 mb-4">Marque cada etapa conforme for executando em caso de cheiro de gás.</p>

            @php
                $passos = [
                    '1. Sair do local imediatamente',
                    '2. Ventilar o ambiente abrindo portas e janelas',
                    '3. Fechar o registro do gás se for seguro',
                    '4. Evitar faíscas, interruptores elétricos e chamas',
                    '5. Avisar o responsável ou ligar para os Bombeiros (193)',
                ];
            @endphp

            <div class="space-y-2.5">
                @foreach($passos as $passo)
                    <label class="flex items-center gap-3 p-3.5 rounded-xl border border-current/15 cursor-pointer hover:border-[#5EBF2C]">
                        <input type="checkbox" class="w-4 h-4 accent-[#5EBF2C]">
                        <span class="text-sm font-medium">{{ $passo }}</span>
                    </label>
                @endforeach
            </div>
        </div>

        @if(Route::has('alertas.silenciar'))
            <div class="inogas-inner-box">
                <p class="text-[11px] font-bold uppercase tracking-wider opacity-70">Silenciamento do alarme</p>
                <h2 class="text-lg font-bold mb-1">Silenciar com PIN</h2>
                <p class="text-xs opacity-80 mb-4">Silencia o alerta ativo no painel e registra quem realizou a ação.</p>

                @if(isset($alertaAtivo) && $alertaAtivo)
                    <form method="POST" action="{{ route('alertas.silenciar', $alertaAtivo) }}" class="flex flex-wrap items-center gap-3">
                        @csrf
                        <input type="password" name="pin" maxlength="6" placeholder="Digite seu PIN" class="inogas-input !w-48">
                        <button type="submit" class="btn-inogas-primary">Silenciar alarme</button>
                    </form>
                @else
                    <button type="button" disabled class="btn-inogas-secondary opacity-60 cursor-not-allowed">
                        Nenhum alerta ativo para silenciar
                    </button>
                @endif
            </div>
        @endif
    </section>
</x-app-layout>