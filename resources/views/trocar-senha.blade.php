<x-auth-layout titulo="Trocar senha">
    <h1 class="text-2xl font-bold mb-1">Atualize sua senha</h1>
    <p class="text-sm opacity-80 mb-6">Defina uma nova senha antes de continuar para o painel.</p>

    <form method="POST" action="{{ Route::has('conta.senha') ? route('conta.senha') : '#' }}" class="space-y-4">
        @csrf
        @method('PUT')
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
        <button type="submit" class="btn-inogas-primary w-full h-11">Salvar nova senha</button>
    </form>
</x-auth-layout>