<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

class FrontendLocalSeeder extends Seeder
{
    public function run(): void
    {
        // 1. Usuário Responsável (Admin da casa)
        $responsavelId = DB::table('usuarios')->insertGetId([
            'name' => 'Gabriel Luna',
            'email' => 'gabriel@inogas.com',
            'password' => Hash::make('123456'),
            'papel' => 'responsavel',
            'responsavel_id' => null,
            'ativo' => true,
            'precisa_trocar_senha' => false,
            'pin_hash' => Hash::make('1234'),
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        // 2. Usuário Morador vinculado ao responsável
        $moradorId = DB::table('usuarios')->insertGetId([
            'name' => 'Morador Teste',
            'email' => 'morador@inogas.com',
            'password' => Hash::make('123456'),
            'papel' => 'morador',
            'responsavel_id' => $responsavelId,
            'ativo' => true,
            'precisa_trocar_senha' => false,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        // 3. Locais (Residência e Cômodos)
        $residenciaId = DB::table('locais')->insertGetId([
            'responsavel_id' => $responsavelId,
            'parent_id' => null,
            'tipo' => 'residencia',
            'nome' => 'Residência Principal',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $cozinhaId = DB::table('locais')->insertGetId([
            'responsavel_id' => $responsavelId,
            'parent_id' => $residenciaId,
            'tipo' => 'comodo',
            'nome' => 'Cozinha',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $areaServicoId = DB::table('locais')->insertGetId([
            'responsavel_id' => $responsavelId,
            'parent_id' => $residenciaId,
            'tipo' => 'comodo',
            'nome' => 'Área de Serviço',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        // Vincula o morador aos cômodos
        DB::table('usuario_local')->insert([
            ['usuario_id' => $moradorId, 'local_id' => $cozinhaId, 'created_at' => now(), 'updated_at' => now()],
            ['usuario_id' => $moradorId, 'local_id' => $areaServicoId, 'created_at' => now(), 'updated_at' => now()],
        ]);

        // 4. Configurações de Aviso dos Locais
        DB::table('configuracoes_aviso')->insert([
            [
                'local_id' => $cozinhaId,
                'voz_ativa' => true,
                'volume' => 80,
                'telegram_ativo' => false,
                'minutos_para_escalar' => 5,
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'local_id' => $areaServicoId,
                'voz_ativa' => true,
                'volume' => 60,
                'telegram_ativo' => false,
                'minutos_para_escalar' => 5,
                'created_at' => now(),
                'updated_at' => now(),
            ],
        ]);

        // 5. Dispositivos (Sensores MQ-2 + ESP32)
        $sensorCozinhaId = DB::table('dispositivos')->insertGetId([
            'local_id' => $cozinhaId,
            'nome' => 'Sensor Fogão',
            'modelo' => 'MQ-2 + ESP32',
            'ultimo_envio_em' => now(),
            'ultima_calibracao_em' => now()->subDays(10),
            'limite_atencao' => 200,
            'limite_risco' => 500,
            'unidade' => 'ppm',
            'ativo' => true,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $sensorAreaId = DB::table('dispositivos')->insertGetId([
            'local_id' => $areaServicoId,
            'nome' => 'Sensor Aquecedor',
            'modelo' => 'MQ-2 + ESP32',
            'ultimo_envio_em' => now()->subMinutes(2),
            'ultima_calibracao_em' => now()->subDays(15),
            'limite_atencao' => 200,
            'limite_risco' => 500,
            'unidade' => 'ppm',
            'ativo' => true,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        // 6. Leituras recentes (para alimentar gráficos e dashboards)
        $valores = array(85, 92, 110, 145, 210, 240, 180, 120, 540, 310);
        foreach ($valores as $index => $val) {
            $status = $val >= 500 ? 'risco' : ($val >= 200 ? 'atencao' : 'normal');
            $tempo = now()->subMinutes((count($valores) - $index) * 5);

            DB::table('leituras')->insert([
                'valor' => $val,
                'status' => $status,
                'dispositivo_id' => $sensorCozinhaId,
                'valor_ppm' => $val * 1.15,
                'simulada' => true,
                'created_at' => $tempo,
                'updated_at' => $tempo,
            ]);
        }

        // 7. Alertas (1 encerrado e 1 ativo na tela)
        DB::table('alertas')->insert([
            [
                'dispositivo_id' => $sensorAreaId,
                'local_id' => $areaServicoId,
                'nivel' => 'atencao',
                'pico_bruto' => 260,
                'pico_ppm' => 299.00,
                'iniciado_em' => now()->subHours(2),
                'encerrado_em' => now()->subHour(),
                'simulado' => true,
                'created_at' => now()->subHours(2),
                'updated_at' => now()->subHour(),
            ],
            [
                'dispositivo_id' => $sensorCozinhaId,
                'local_id' => $cozinhaId,
                'nivel' => 'risco',
                'pico_bruto' => 540,
                'pico_ppm' => 621.00,
                'iniciado_em' => now()->subMinutes(10),
                'encerrado_em' => null, // Alerta ativo!
                'simulado' => true,
                'created_at' => now()->subMinutes(10),
                'updated_at' => now()->subMinutes(10),
            ],
        ]);
    }
}
