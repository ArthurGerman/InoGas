<x-app-layout titulo="Configurações" secao="configuracoes">
    @php $usuario = auth()->user(); @endphp

    {{-- Caixa 1: Dados da Conta e Segurança --}}
    <section class="inogas-outer-box space-y-6">
        <div>
            <h1 class="text-2xl font-bold">Configurações</h1>
            <p class="text-sm opacity-80 mt-1">Sua conta, segurança e preferências de aviso do InoGas.</p>
        </div>

        <div class="inogas-inner-box">
            <p class="text-[11px] font-bold uppercase tracking-wider opacity-70">Minha conta</p>
            <h2 class="text-lg font-bold mb-4">Seus dados</h2>

            <form method="POST" action="{{ Route::has('conta.atualizar') ? route('conta.atualizar') : '#' }}" class="space-y-4">
                @csrf
                @method('PUT')
                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                    <div>
                        <label class="block text-xs font-semibold mb-1.5">Nome</label>
                        <input type="text" name="name" value="{{ old('name', $usuario->name ?? 'Gabriel Luna') }}" required class="inogas-input">
                    </div>
                    <div>
                        <label class="block text-xs font-semibold mb-1.5">E-mail</label>
                        <input type="email" name="email" value="{{ old('email', $usuario->email ?? '') }}" required class="inogas-input">
                    </div>
                </div>
                <button type="submit" class="btn-inogas-primary">Salvar alterações</button>
            </form>
        </div>

        <div class="inogas-inner-box">
            <p class="text-[11px] font-bold uppercase tracking-wider opacity-70">Segurança</p>
            <h2 class="text-lg font-bold mb-4">Trocar senha</h2>

            <form method="POST" action="{{ Route::has('conta.senha') ? route('conta.senha') : '#' }}" class="space-y-4">
                @csrf
                @method('PUT')
                <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                    <div>
                        <label class="block text-xs font-semibold mb-1.5">Senha atual</label>
                        <input type="password" name="senha_atual" required class="inogas-input">
                    </div>
                    <div>
                        <label class="block text-xs font-semibold mb-1.5">Nova senha</label>
                        <input type="password" name="nova_senha" required class="inogas-input">
                    </div>
                    <div>
                        <label class="block text-xs font-semibold mb-1.5">Confirmar nova senha</label>
                        <input type="password" name="nova_senha_confirmation" required class="inogas-input">
                    </div>
                </div>
                <button type="submit" class="btn-inogas-secondary">Trocar senha</button>
            </form>
        </div>
    </section>

    {{-- Caixa 2: Como o InoGas avisa --}}
    @php
        $locaisAviso = collect($locais ?? []);
        $localAvisoAtual = $locaisAviso->first();
    @endphp
    <section class="inogas-outer-box">
        <div class="inogas-inner-box">
            <p class="text-[11px] font-bold uppercase tracking-wider opacity-70">Avisos</p>
            <h2 class="text-lg font-bold mb-4">Como o InoGas avisa</h2>

            @if($localAvisoAtual && Route::has('avisos.salvar'))
                <form id="form-avisos"
                      method="POST"
                      action="{{ route('avisos.salvar', $localAvisoAtual) }}"
                      data-action-template="{{ url('/avisos/__LOCAL__') }}"
                      class="space-y-5">
                    @csrf
                    <div>
                        <label class="block text-xs font-semibold mb-1.5">Local</label>
                        <select name="local_id"
                                class="inogas-select"
                                onchange="const f = document.getElementById('form-avisos'); f.action = f.dataset.actionTemplate.replace('__LOCAL__', this.value);">
                            @foreach($locaisAviso as $local)
                                <option value="{{ $local->id }}">{{ $local->nome }}</option>
                            @endforeach
                        </select>
                    </div>

                    <div class="flex flex-wrap items-center justify-between gap-4 pt-3 border-t border-current/10">
                        <label class="inline-flex items-center gap-3 cursor-pointer">
                            <input type="checkbox" name="voz_ativa" value="1" checked class="w-4 h-4 accent-[#5EBF2C]">
                            <span class="text-sm font-semibold">Alerta por voz no Painel</span>
                        </label>

                        <div class="flex items-center gap-3">
                            <span class="text-xs opacity-75">Volume</span>
                            <input type="range" name="volume" min="0" max="100" value="80" class="accent-[#5EBF2C]">
                        </div>
                    </div>

                    <div class="pt-3 border-t border-current/10">
                        <label class="inline-flex items-center gap-3 cursor-pointer">
                            <input type="checkbox" name="telegram_ativo" value="1" class="w-4 h-4 accent-[#5EBF2C]">
                            <span class="text-sm font-semibold">Mensagem no Telegram</span>
                        </label>
                    </div>

                    <button type="submit" class="btn-inogas-primary">Salvar preferências</button>
                </form>
            @else
                <p class="text-sm opacity-75">Cadastre um local em "Minha casa e sensores" para configurar os avisos.</p>
            @endif
        </div>
    </section>
</x-app-layout>