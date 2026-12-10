<x-auth-layout titulo="Criar conta">
    <p class="text-xs font-semibold uppercase tracking-wider text-[#5EBF2C] mb-1">Novo cadastro</p>
    <h1 class="text-2xl font-bold mb-1">Crie sua conta InoGas</h1>
    <p class="text-sm opacity-80 mb-5">Cadastre-se como responsável para configurar sensores.</p>

    @if($errors->any())
        <div class="rounded-xl p-3 mb-4 text-xs bg-red-500/20 border border-red-500/40">
            @foreach($errors->all() as $erro)
                <p>{{ $erro }}</p>
            @endforeach
        </div>
    @endif

    <form method="POST" action="{{ route('cadastro') }}" class="space-y-3">
        @csrf
        <div>
            <label class="block text-xs font-semibold mb-1" for="name">Nome completo</label>
            <input id="name" type="text" name="name" value="{{ old('name') }}" required class="inogas-input" placeholder="Gabriel Luna">
        </div>

        <div>
            <label class="block text-xs font-semibold mb-1" for="email">E-mail</label>
            <input id="email" type="email" name="email" value="{{ old('email') }}" required class="inogas-input" placeholder="gabriel@inogas.com">
        </div>

        <div>
            <label class="block text-xs font-semibold mb-1" for="password">Senha</label>
            <input id="password" type="password" name="password" required class="inogas-input" placeholder="Mínimo 6 caracteres">
        </div>

        <div>
            <label class="block text-xs font-semibold mb-1" for="password_confirmation">Confirmar senha</label>
            <input id="password_confirmation" type="password" name="password_confirmation" required class="inogas-input" placeholder="Repita a senha">
        </div>

        <button type="submit" class="btn-inogas-primary w-full h-11 text-base mt-2">
            Cadastrar →
        </button>
    </form>

    <p class="text-xs text-center mt-5 opacity-80">
        Já possui conta?
        <a href="{{ route('login') }}" class="font-bold underline">Entrar</a>
    </p>
</x-auth-layout>