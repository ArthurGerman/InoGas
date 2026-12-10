<x-app-layout titulo="Moradores" secao="moradores">
    @if(session('visao_papel') === 'morador')
        <x-area-restrita />
    @else
        {{-- Caixa 1: Cabeçalho e Cadastro de Morador --}}
        <section class="inogas-outer-box">
            <div class="mb-5">
                <h1 class="text-2xl font-bold">Moradores</h1>
                <p class="text-sm opacity-80 mt-1">Quem você adiciona aqui acompanha apenas os locais liberados para ele.</p>
            </div>

            @if(Route::has('moradores.store'))
                <form method="POST" action="{{ route('moradores.store') }}" class="inogas-inner-box">
                    <h2 class="text-base font-bold mb-4">Adicionar novo morador</h2>
                    @csrf
                    <div class="grid grid-cols-1 md:grid-cols-3 gap-4 mb-4">
                        <div>
                            <label class="block text-xs font-semibold mb-1.5">Nome</label>
                            <input type="text" name="name" required placeholder="Nome do morador" class="inogas-input">
                        </div>
                        <div>
                            <label class="block text-xs font-semibold mb-1.5">E-mail</label>
                            <input type="email" name="email" required placeholder="morador@inogas.com" class="inogas-input">
                        </div>
                        <div>
                            <label class="block text-xs font-semibold mb-1.5">Senha inicial</label>
                            <input type="password" name="password" required placeholder="Senha de acesso" class="inogas-input">
                        </div>
                    </div>

                    @if(isset($locais) && count($locais))
                        <div class="mb-4">
                            <p class="text-xs font-semibold mb-2">Locais liberados:</p>
                            <div class="flex flex-wrap gap-3">
                                @foreach($locais as $local)
                                    <label class="inline-flex items-center gap-2 text-xs px-3 py-2 rounded-xl border border-current/15 cursor-pointer">
                                        <input type="checkbox" name="locais[]" value="{{ $local->id }}" class="accent-[#5EBF2C]">
                                        <span>{{ $local->nome }}</span>
                                    </label>
                                @endforeach
                            </div>
                        </div>
                    @endif

                    <button type="submit" class="btn-inogas-primary">Adicionar morador</button>
                </form>
            @endif
        </section>

        {{-- Caixa 2: Moradores Cadastrados --}}
        <section class="inogas-outer-box">
            <div class="inogas-inner-box">
                <h2 class="text-lg font-bold mb-4">Moradores cadastrados</h2>

                <div class="overflow-x-auto">
                    <table class="w-full text-left border-collapse text-sm">
                        <thead>
                            <tr class="border-b border-current/15 text-xs uppercase opacity-75">
                                <th class="py-3 px-3">Morador</th>
                                <th class="py-3 px-3">Locais liberados</th>
                                <th class="py-3 px-3">Situação</th>
                                <th class="py-3 px-3">Ações</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-current/10">
                            @forelse($moradores ?? [] as $morador)
                                <tr>
                                    <td class="py-3.5 px-3">
                                        <div class="font-bold">{{ $morador->name }}</div>
                                        <div class="text-xs opacity-75">{{ $morador->email }}</div>
                                    </td>
                                    <td class="py-3.5 px-3 text-xs">
                                        @forelse($morador->locais ?? [] as $l)
                                            <div>{{ $l->nome }}</div>
                                        @empty
                                            <span class="opacity-65">Todos / Padrão</span>
                                        @endforelse
                                    </td>
                                    <td class="py-3.5 px-3">
                                        <span class="inogas-badge {{ ($morador->ativo ?? true) ? 'badge-ok' : 'badge-neutral' }}">
                                            ● {{ ($morador->ativo ?? true) ? 'Ativo' : 'Desativado' }}
                                        </span>
                                    </td>
                                    <td class="py-3.5 px-3">
                                        @if(Route::has('moradores.alternar'))
                                            <form method="POST" action="{{ route('moradores.alternar', $morador) }}">
                                                @csrf
                                                <button type="submit" class="btn-inogas-secondary">
                                                    {{ ($morador->ativo ?? true) ? 'Desativar' : 'Reativar' }}
                                                </button>
                                            </form>
                                        @endif
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="4" class="py-8 text-center opacity-75">
                                        Nenhum morador cadastrado ainda.
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </section>
    @endif
</x-app-layout>