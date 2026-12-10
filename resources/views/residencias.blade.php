<x-app-layout titulo="Minha casa e sensores" secao="residencias">
    @if(session('visao_papel') === 'morador')
        <x-area-restrita />
    @else
        {{-- Caixa 1: Locais / Cômodos --}}
        <section class="inogas-outer-box">
            <div class="mb-5">
                <h1 class="text-2xl font-bold">Minhas casas e sensores</h1>
                <p class="text-sm opacity-80 mt-1">Cadastre os cômodos e vincule cada sensor ESP32 ao local correto.</p>
            </div>

            <div class="inogas-inner-box">
                <p class="text-[11px] font-bold uppercase tracking-wider opacity-70">Locais</p>
                <h2 class="text-lg font-bold mb-4">Onde você monitora</h2>

                <div class="space-y-3 mb-6">
                    @forelse($locais ?? [] as $local)
                        <div class="p-4 rounded-xl border border-current/15 flex flex-wrap items-center justify-between gap-4">
                            <div>
                                <span class="text-[11px] uppercase opacity-70">{{ ucfirst($local->tipo ?? 'Cômodo') }}</span>
                                <h3 class="font-bold text-base">{{ $local->nome }}</h3>
                                <p class="text-xs opacity-75">
                                    {{ $local->dispositivos_count ?? $local->dispositivos->count() ?? 0 }} sensor(es)
                                </p>
                            </div>

                            <div class="flex items-center gap-2">
                                @if(Route::has('locais.destroy'))
                                    <form method="POST" action="{{ route('locais.destroy', $local) }}" onsubmit="return confirm('Apagar este local?')">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="btn-inogas-danger">Apagar</button>
                                    </form>
                                @endif
                            </div>
                        </div>
                    @empty
                        <p class="text-sm opacity-75">Nenhum local cadastrado ainda.</p>
                    @endforelse
                </div>

                {{-- Formulário Adicionar Local --}}
                @if(Route::has('locais.store'))
                    <form method="POST" action="{{ route('locais.store') }}" class="grid grid-cols-1 md:grid-cols-4 gap-4 items-end pt-4 border-t border-current/15">
                        @csrf
                        <div>
                            <label class="block text-xs font-semibold mb-1.5">Nome do local</label>
                            <input type="text" name="nome" required placeholder="Ex.: Cozinha" class="inogas-input">
                        </div>
                        <div>
                            <label class="block text-xs font-semibold mb-1.5">Tipo</label>
                            <select name="tipo" class="inogas-select">
                                <option value="residencia">Residência</option>
                                <option value="comodo">Cômodo</option>
                            </select>
                        </div>
                        <div>
                            <label class="block text-xs font-semibold mb-1.5">Dentro de</label>
                            <select name="pai_id" class="inogas-select">
                                <option value="">Nenhum (fica no topo)</option>
                                @foreach($locais ?? [] as $l)
                                    <option value="{{ $l->id }}">{{ $l->nome }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div>
                            <button type="submit" class="btn-inogas-primary w-full h-11">Adicionar local</button>
                        </div>
                    </form>
                @endif
            </div>
        </section>

        {{-- Caixa 2: Sensores Cadastrados + Novo Sensor + Teste --}}
        <section class="inogas-outer-box space-y-6">
            <div class="inogas-inner-box">
                <p class="text-[11px] font-bold uppercase tracking-wider opacity-70">Sensores</p>
                <h2 class="text-lg font-bold mb-4">Seus sensores</h2>

                <div class="space-y-4 mb-6">
                    @forelse($dispositivos ?? $sensores ?? [] as $sensor)
                        <div class="p-4 rounded-xl border border-current/15">
                            <div class="flex flex-wrap items-center justify-between gap-2 mb-3">
                                <div>
                                    <h3 class="font-bold text-base">{{ $sensor->nome }}</h3>
                                    <p class="text-xs opacity-75">{{ $sensor->local->nome ?? 'Sem local vinculado' }}</p>
                                </div>
                                <span class="inogas-badge {{ ($sensor->ativo ?? true) ? 'badge-ok' : 'badge-neutral' }}">
                                    {{ ($sensor->ativo ?? true) ? 'Ativo' : 'Inativo' }}
                                </span>
                            </div>

                            <div class="grid grid-cols-1 md:grid-cols-3 gap-3 text-xs opacity-85 mb-4">
                                <div>
                                    <span class="block opacity-70">Último envio</span>
                                    <strong>{{ optional($sensor->ultimo_envio_em)->format('d/m/Y H:i:s') ?? 'Aguardando' }}</strong>
                                </div>
                                <div>
                                    <span class="block opacity-70">Última calibração</span>
                                    <strong>{{ optional($sensor->ultima_calibracao_em)->format('d/m/Y') ?? 'Não informada' }}</strong>
                                </div>
                                <div>
                                    <span class="block opacity-70">Token do dispositivo</span>
                                    <code class="font-mono text-[11px]">{{ $sensor->token ?? '—' }}</code>
                                </div>
                            </div>

                            <div class="flex flex-wrap gap-2">
                                @if(Route::has('dispositivos.token'))
                                    <form method="POST" action="{{ route('dispositivos.token', $sensor) }}">
                                        @csrf
                                        <button type="submit" class="btn-inogas-secondary">Gerar novo token</button>
                                    </form>
                                @endif
                                @if(Route::has('dispositivos.alternar'))
                                    <form method="POST" action="{{ route('dispositivos.alternar', $sensor) }}">
                                        @csrf
                                        <button type="submit" class="btn-inogas-secondary">
                                            {{ ($sensor->ativo ?? true) ? 'Desativar' : 'Ativar' }}
                                        </button>
                                    </form>
                                @endif
                            </div>
                        </div>
                    @empty
                        <p class="text-sm opacity-75">Nenhum sensor cadastrado.</p>
                    @endforelse
                </div>

                {{-- Cadastrar Novo Sensor --}}
                @if(Route::has('dispositivos.store'))
                    <form method="POST" action="{{ route('dispositivos.store') }}" class="grid grid-cols-1 md:grid-cols-4 gap-4 items-end pt-4 border-t border-current/15">
                        @csrf
                        <div>
                            <label class="block text-xs font-semibold mb-1.5">Nome do sensor</label>
                            <input type="text" name="nome" required placeholder="Ex.: Sensor da cozinha" class="inogas-input">
                        </div>
                        <div>
                            <label class="block text-xs font-semibold mb-1.5">Local</label>
                            <select name="local_id" required class="inogas-select">
                                @foreach($locais ?? [] as $l)
                                    <option value="{{ $l->id }}">{{ $l->nome }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div>
                            <label class="block text-xs font-semibold mb-1.5">Última calibração (opcional)</label>
                            <input type="date" name="ultima_calibracao_em" class="inogas-input">
                        </div>
                        <div>
                            <button type="submit" class="btn-inogas-primary w-full h-11">Cadastrar sensor</button>
                        </div>
                    </form>
                @endif
            </div>

            {{-- Modo de Teste --}}
            @if(Route::has('alertas.teste'))
                <div class="inogas-inner-box flex flex-wrap items-center justify-between gap-4">
                    <div>
                        <p class="text-[11px] font-bold uppercase tracking-wider opacity-70">Modo de teste</p>
                        <h2 class="text-lg font-bold">Testar o registro de alertas</h2>
                        <p class="text-xs opacity-80">Grava um alerta marcado como Teste no Histórico sem disparar notificações externas.</p>
                    </div>
                    <form method="POST" action="{{ route('alertas.teste') }}">
                        @csrf
                        <button type="submit" class="btn-inogas-secondary">Registrar alerta de teste</button>
                    </form>
                </div>
            @endif
        </section>
    @endif
</x-app-layout>