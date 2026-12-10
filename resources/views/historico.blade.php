<x-app-layout titulo="Histórico" secao="historico">
    {{-- Caixa 1: Filtro por Data --}}
    <section class="inogas-outer-box">
        <div class="mb-5">
            <h1 class="text-2xl font-bold">Histórico de alertas</h1>
            <p class="text-sm opacity-80 mt-1">Cada linha representa um alerta desde o momento em que a leitura ultrapassou o limite até normalizar.</p>
        </div>

        <form method="GET" action="{{ route('historico') }}" class="inogas-inner-box !p-5">
            <div class="grid grid-cols-1 md:grid-cols-4 gap-4 items-end">
                <div>
                    <label class="block text-xs font-semibold mb-1.5">Data inicial</label>
                    <input type="date" name="data_inicio" value="{{ request('data_inicio') }}" class="inogas-input">
                </div>
                <div>
                    <label class="block text-xs font-semibold mb-1.5">Data final</label>
                    <input type="date" name="data_fim" value="{{ request('data_fim') }}" class="inogas-input">
                </div>
                <div class="flex gap-2 md:col-span-2">
                    <button type="submit" class="btn-inogas-primary">Aplicar período</button>
                    <a href="{{ route('historico') }}" class="btn-inogas-secondary">Limpar</a>
                </div>
            </div>
        </form>
    </section>

    {{-- Caixa 2: Tabela de Alertas Registrados --}}
    <section class="inogas-outer-box">
        <div class="inogas-inner-box">
            <div class="flex flex-wrap items-center justify-between gap-4 mb-5">
                <div>
                    <h2 class="text-lg font-bold">Alertas registrados</h2>
                    <p class="text-xs opacity-75">
                        @if(isset($alertas) && method_exists($alertas, 'total'))
                            Mostrando {{ $alertas->count() }} de {{ $alertas->total() }} alertas
                        @else
                            Registros de ocorrências do sistema
                        @endif
                    </p>
                </div>

                @if(Route::has('historico.pdf'))
                    <a href="{{ route('historico.pdf', request()->query()) }}" class="btn-inogas-secondary">
                        Exportar PDF
                    </a>
                @endif
            </div>

            <div class="overflow-x-auto">
                <table class="w-full text-left border-collapse text-sm">
                    <thead>
                        <tr class="border-b border-current/15 text-xs uppercase opacity-75">
                            <th class="py-3 px-3">Início</th>
                            <th class="py-3 px-3">Duração</th>
                            <th class="py-3 px-3">Local</th>
                            <th class="py-3 px-3">Pico (sinal bruto)</th>
                            <th class="py-3 px-3">Nível</th>
                            <th class="py-3 px-3">Confirmações</th>
                            <th class="py-3 px-3">Silenciado</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-current/10">
                        @forelse($alertas ?? [] as $alerta)
                            <tr>
                                <td class="py-3.5 px-3 font-medium">
                                    {{ optional($alerta->iniciado_em ?? $alerta->created_at)->format('d/m/Y H:i:s') }}
                                </td>
                                <td class="py-3.5 px-3">
                                    {{ $alerta->duracao_formatada ?? ($alerta->encerrado_em ? $alerta->iniciado_em->diffForHumans($alerta->encerrado_em, true) : 'Em andamento') }}
                                </td>
                                <td class="py-3.5 px-3">
                                    {{ $alerta->local->nome ?? $alerta->dispositivo->local->nome ?? 'Cozinha' }}
                                </td>
                                <td class="py-3.5 px-3 font-bold">
                                    {{ $alerta->pico_valor ?? $alerta->valor_pico ?? '—' }}
                                </td>
                                <td class="py-3.5 px-3">
                                    @php $nivel = strtolower($alerta->nivel ?? 'teste'); @endphp
                                    <span class="inogas-badge {{ $nivel === 'risco' ? 'badge-danger' : ($nivel === 'atencao' ? 'badge-warn' : 'badge-ok') }}">
                                        ● {{ ucfirst($alerta->nivel ?? 'Teste') }}
                                    </span>
                                </td>
                                <td class="py-3.5 px-3">{{ $alerta->confirmacoes_count ?? 0 }}</td>
                                <td class="py-3.5 px-3">{{ $alerta->silenciado_por ?? '—' }}</td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="7" class="py-8 text-center opacity-75">
                                    Nenhum alerta registrado no período selecionado.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            @if(isset($alertas) && method_exists($alertas, 'links'))
                <div class="mt-4">
                    {{ $alertas->links('vendor.pagination.inogas') }}
                </div>
            @endif
        </div>
    </section>

    {{-- Caixa 3: Gráfico por Período --}}
    <section class="inogas-outer-box">
        <div class="inogas-inner-box">
            <div class="flex flex-wrap items-center justify-between gap-4 mb-6">
                <div>
                    <h2 class="text-lg font-bold">Alertas por período</h2>
                    <p class="text-xs opacity-75">Média das leituras do sensor em cada intervalo.</p>
                </div>
                <div class="flex flex-wrap gap-2">
                    @foreach(['1h' => '1 hora', '24h' => '24 horas', '7d' => '7 dias', '30d' => '30 dias', '12m' => '12 meses'] as $chave => $rotulo)
                        <a href="{{ route('historico', array_merge(request()->query(), ['janela' => $chave])) }}"
                           class="btn-inogas-secondary {{ request('janela', '24h') === $chave ? '!border-[#5EBF2C] !bg-[#5EBF2C]/30 font-bold' : '' }}">
                            {{ $rotulo }}
                        </a>
                    @endforeach
                </div>
            </div>

            <div class="flex flex-wrap gap-3 text-xs">
                <span class="inogas-badge badge-ok">● Até o limite de atenção</span>
                <span class="inogas-badge badge-warn">▲ Atenção</span>
                <span class="inogas-badge badge-danger">■ Risco</span>
            </div>
        </div>
    </section>
</x-app-layout>