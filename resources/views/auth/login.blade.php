<x-auth-layout titulo="Entrar">
    <p class="text-xs font-semibold uppercase tracking-wider text-[#5EBF2C] mb-1">Acesso ao InoGas</p>
    <h1 class="text-2xl font-bold mb-1">Entre para acompanhar</h1>
    <p class="text-sm opacity-80 mb-6">Use seu e-mail e sua senha para acessar o monitoramento.</p>

    @if($errors->any())
        <div class="rounded-xl p-3 mb-4 text-xs bg-red-500/20 border border-red-500/40">
            @foreach($errors->all() as $erro)
                <p>{{ $erro }}</p>
            @endforeach
        </div>
    @endif

    <form method="POST" action="{{ route('login') }}" class="space-y-4">
        @csrf
        <div>
            <label class="block text-xs font-semibold mb-1.5" for="email">E-mail</label>
            <input id="email" type="email" name="email" value="{{ old('email') }}" required autofocus class="inogas-input" placeholder="seu@email.com">
        </div>

        <div>
            <label class="block text-xs font-semibold mb-1.5" for="password">Senha</label>
            <input id="password" type="password" name="password" required class="inogas-input" placeholder="••••••••">
        </div>

        <button type="submit" class="btn-inogas-primary w-full h-11 text-base mt-2">
            Entrar →
        </button>
    </form>

    @if(Route::has('cadastro'))
        <p class="text-xs text-center mt-6 opacity-80">
            Ainda não tem conta?
            <a href="{{ route('cadastro') }}" class="font-bold underline">Criar conta</a>
        </p>
    @endif
</x-auth-layout>