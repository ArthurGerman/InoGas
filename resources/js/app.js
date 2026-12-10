import Chart from 'chart.js/auto';

window.Chart = Chart;

// Controle de Tema Claro / Escuro (InoGas)
(function initInoGasTheme() {
    const savedTheme = localStorage.getItem('inogas-theme') || 'light';
    document.documentElement.setAttribute('data-theme', savedTheme);

    window.toggleInoGasTheme = function () {
        const current = document.documentElement.getAttribute('data-theme') === 'dark' ? 'dark' : 'light';
        const next = current === 'dark' ? 'light' : 'dark';
        document.documentElement.setAttribute('data-theme', next);
        localStorage.setItem('inogas-theme', next);
        updateThemeIcon(next);
    };

    function updateThemeIcon(theme) {
        const sunIcon = document.getElementById('theme-icon-sun');
        const moonIcon = document.getElementById('theme-icon-moon');
        if (!sunIcon || !moonIcon) return;

        // No modo escuro exibe o ícone de Sol (para trocar pro claro); no modo claro exibe Lua (para trocar pro escuro)
        if (theme === 'dark') {
            sunIcon.classList.remove('hidden');
            moonIcon.classList.add('hidden');
        } else {
            sunIcon.classList.add('hidden');
            moonIcon.classList.remove('hidden');
        }
    }

    document.addEventListener('DOMContentLoaded', () => {
        updateThemeIcon(document.documentElement.getAttribute('data-theme') || 'light');
    });
})();

// Perfil de visualização.
// O papel (responsável ou morador) vem da CONTA e chega pelo atributo data-papel da tag <html>.
// O responsável pode PRÉ-VISUALIZAR como morador com o botão "Ver como morador". Isso só esconde
// blocos na tela, vale só nesta aba e não muda nada na conta.
// Blocos marcados com data-so="responsavel" ou data-so="morador" aparecem só para aquela visão
// (a regra está em resources/css/app.css).
const CHAVE_PREVIEW = 'inogas:preview-morador';

function papelDaConta() {
    return document.documentElement.dataset.papel === 'morador' ? 'morador' : 'responsavel';
}

function lerPreview() {
    try {
        return sessionStorage.getItem(CHAVE_PREVIEW) === '1';
    } catch (e) {
        return false;
    }
}

function aplicar() {
    const papel = papelDaConta();
    const preview = papel === 'responsavel' && lerPreview();
    document.documentElement.dataset.perfil = papel === 'morador' || preview ? 'morador' : 'responsavel';
    document.querySelectorAll('[data-preview-btn]').forEach((botao) => {
        botao.setAttribute('aria-pressed', preview ? 'true' : 'false');
    });
}

// Limpezas: ao abrir login ou cadastro, apaga a pré-visualização; e apaga a chave antiga do seletor provisório.
try {
    const caminho = location.pathname.replace(/\/+$/, '');
    if (['/login', '/cadastro'].includes(caminho)) sessionStorage.removeItem(CHAVE_PREVIEW);
    localStorage.removeItem('inogas:perfil');
} catch (e) {
    /* sem armazenamento: nada a apagar */
}

aplicar();

document.addEventListener('DOMContentLoaded', () => {
    aplicar();

    document.querySelectorAll('[data-preview-btn]').forEach((botao) => {
        botao.addEventListener('click', () => {
            try {
                if (lerPreview()) sessionStorage.removeItem(CHAVE_PREVIEW);
                else sessionStorage.setItem(CHAVE_PREVIEW, '1');
            } catch (e) {
                /* sem armazenamento: a pré-visualização não dura */
            }
            aplicar();
        });
    });
});

// Ajudante para as telas enviarem dados ao servidor (POST em JSON, com o token CSRF do Laravel).
// Devolve { ok, status, corpo }. Nunca lança erro por resposta 4xx ou 5xx.
window.inogasEnviar = async function (url, dados = {}) {
    const meta = document.querySelector('meta[name="csrf-token"]');
    const resposta = await fetch(url, {
        method: 'POST',
        headers: {
            'Content-Type': 'application/json',
            'Accept': 'application/json',
            'X-CSRF-TOKEN': meta ? meta.content : '',
        },
        body: JSON.stringify(dados),
    });
    let corpo = null;
    try {
        corpo = await resposta.json();
    } catch (e) {
        /* resposta sem JSON */
    }
    return { ok: resposta.ok, status: resposta.status, corpo };
};

// ---------------------------------------------------------------------------
// Janelas do InoGas (no lugar dos pop-ups feios do navegador).
//
//   await window.inogasConfirmar({ titulo, texto, confirmar, cancelar, perigo })   -> true ou false
//   await window.inogasPerguntar({ titulo, texto, rotulo, valor, confirmar })      -> texto digitado ou null
//   await window.inogasAviso({ titulo, texto, destaque, confirmar, naoFecharFora }) -> quando a pessoa fecha
//
// "destaque" mostra um texto em caixa própria, com botão Copiar (ex.: senha temporária ou token).
// "naoFecharFora" impede fechar com Esc ou clicando fora (para coisas que aparecem uma única vez).
// Usa o elemento nativo <dialog>: o foco fica preso na janela e o Esc fecha.
// ---------------------------------------------------------------------------
function criarJanela(opcoes) {
    const {
        titulo = '',
        texto = '',
        rotulo = '',
        valor = '',
        destaque = '',
        confirmar = 'OK',
        cancelar = 'Cancelar',
        perigo = false,
        comCampo = false,
        comCancelar = true,
        naoFecharFora = false,
    } = opcoes;

    return new Promise((resolve) => {
        const idTitulo = 'janela-titulo-' + Math.random().toString(36).slice(2);
        const dialogo = document.createElement('dialog');
        dialogo.className = 'm-auto rounded-xl border border-line bg-panel p-0 text-ink shadow-2xl backdrop:bg-black/60';
        dialogo.setAttribute('aria-labelledby', idTitulo);

        const caixa = document.createElement('form');
        caixa.method = 'dialog';
        caixa.className = 'w-[min(28rem,calc(100vw-2rem))] p-6';

        const h = document.createElement('h2');
        h.id = idTitulo;
        h.className = 'text-lg font-semibold';
        h.textContent = titulo;
        caixa.append(h);

        if (texto) {
            const p = document.createElement('p');
            p.className = 'mt-2 text-sm text-soft';
            p.textContent = texto;
            caixa.append(p);
        }

        let campo = null;
        if (comCampo) {
            const r = document.createElement('label');
            r.className = 'mt-4 block text-sm font-medium';
            r.textContent = rotulo;
            campo = document.createElement('input');
            campo.type = 'text';
            campo.value = valor;
            campo.autocomplete = 'off';
            campo.className = 'mt-1.5 w-full rounded-lg border border-line bg-canvas px-3.5 py-2.5 text-sm text-ink';
            r.append(campo);
            caixa.append(r);
        }

        if (destaque) {
            const linha = document.createElement('div');
            linha.className = 'mt-4 flex items-center gap-2';
            const caixaTexto = document.createElement('code');
            caixaTexto.className = 'min-w-0 flex-1 rounded-lg border border-line bg-canvas px-3 py-2.5 text-sm break-all select-all';
            caixaTexto.textContent = destaque;
            const copiar = document.createElement('button');
            copiar.type = 'button';
            copiar.className = 'shrink-0 rounded-lg border border-line px-3 py-2 text-xs font-medium transition-colors hover:border-brand/40';
            copiar.textContent = 'Copiar';
            copiar.addEventListener('click', async () => {
                try {
                    await navigator.clipboard.writeText(destaque);
                    copiar.textContent = 'Copiado';
                } catch (e) {
                    const faixa = document.createRange();
                    faixa.selectNodeContents(caixaTexto);
                    const selecao = window.getSelection();
                    selecao.removeAllRanges();
                    selecao.addRange(faixa);
                }
            });
            linha.append(caixaTexto, copiar);
            caixa.append(linha);
        }

        const rodape = document.createElement('div');
        rodape.className = 'mt-6 flex flex-wrap justify-end gap-3';

        let botaoCancelar = null;
        if (comCancelar) {
            botaoCancelar = document.createElement('button');
            botaoCancelar.type = 'button';
            botaoCancelar.className = 'rounded-lg border border-line px-4 py-2.5 text-sm font-medium text-soft transition-colors hover:text-ink';
            botaoCancelar.textContent = cancelar;
            rodape.append(botaoCancelar);
        }

        const botaoConfirmar = document.createElement('button');
        botaoConfirmar.type = 'submit';
        botaoConfirmar.className = perigo
            ? 'rounded-lg bg-risk px-4 py-2.5 text-sm font-semibold text-white transition-colors hover:bg-risk/90'
            : 'rounded-lg bg-brand px-4 py-2.5 text-sm font-semibold text-brand-ink transition-colors hover:bg-brand/90';
        botaoConfirmar.textContent = confirmar;
        rodape.append(botaoConfirmar);

        caixa.append(rodape);
        dialogo.append(caixa);

        let resultado = null;
        const fechar = (v) => {
            resultado = v;
            dialogo.close();
        };

        caixa.addEventListener('submit', (e) => {
            e.preventDefault();
            fechar(comCampo ? campo.value : true);
        });
        if (botaoCancelar) botaoCancelar.addEventListener('click', () => fechar(null));

        dialogo.addEventListener('cancel', (e) => {
            if (naoFecharFora) e.preventDefault();
        });
        dialogo.addEventListener('click', (e) => {
            if (e.target === dialogo && !naoFecharFora) fechar(null);
        });
        dialogo.addEventListener('close', () => {
            dialogo.remove();
            resolve(resultado);
        });

        document.body.append(dialogo);
        dialogo.showModal();

        // Foco: em ações perigosas começa no "Cancelar", para um Enter sem querer não apagar nada.
        if (campo) {
            campo.focus();
            campo.select();
        } else if (perigo && botaoCancelar) {
            botaoCancelar.focus();
        } else {
            botaoConfirmar.focus();
        }
    });
}

window.inogasConfirmar = async (opcoes) => (await criarJanela({ ...opcoes })) === true;
window.inogasPerguntar = (opcoes) => criarJanela({ ...opcoes, comCampo: true });
window.inogasAviso = (opcoes) => criarJanela({ ...opcoes, comCancelar: false });

// ---------------------------------------------------------------------------
// Monitoramento em tempo real do Botijão Animado + Painel InoGas
// ---------------------------------------------------------------------------
(function initPainelBotijao() {
    const NIVEL_CONFIG = {
        baixo: {
            cor: '#22c55e',
            rotulo: 'Baixo',
            resumo: 'Nível de gás baixo (seguro)',
            badgeClass: 'badge-ok',
            mascote: 'Tudo seguro por aqui.',
        },
        medio: {
            cor: '#f59e0b',
            rotulo: 'Médio',
            resumo: 'Atenção: nível de gás médio',
            badgeClass: 'badge-warn',
            mascote: 'Atenção! Detectei aumento de gás.',
        },
        alto: {
            cor: '#dc2626',
            rotulo: 'Alto',
            resumo: 'PERIGO: vazamento alto detectado!',
            badgeClass: 'badge-danger',
            mascote: 'Perigo! Vazamento alto de gás!',
        },
        offline: {
            cor: '#64748b',
            rotulo: 'Sem sinal',
            resumo: 'Sem comunicação com o sensor',
            badgeClass: 'badge-neutral',
            mascote: 'Sensor sem sinal no momento.',
        },
    };

    const NUVENS_MEDIO = [
        { tamanho: 34, dx: -34, dy: -54, escala: 2.2, duracao: 7, atraso: 0 },
        { tamanho: 28, dx: -58, dy: -40, escala: 2.4, duracao: 7, atraso: 1.8 },
        { tamanho: 38, dx: -20, dy: -66, escala: 2.1, duracao: 7, atraso: 3.5 },
        { tamanho: 30, dx: -46, dy: -58, escala: 2.3, duracao: 7, atraso: 5.2 },
    ];

    const NUVENS_ALTO = [
        { tamanho: 48, dx: -44, dy: -62, escala: 3.1, duracao: 3.4, atraso: 0 },
        { tamanho: 40, dx: -80, dy: -44, escala: 3.3, duracao: 3.4, atraso: 0.45 },
        { tamanho: 52, dx: -26, dy: -78, escala: 2.9, duracao: 3.4, atraso: 0.9 },
        { tamanho: 44, dx: -66, dy: -70, escala: 3.2, duracao: 3.4, atraso: 1.35 },
        { tamanho: 38, dx: -96, dy: -36, escala: 3.4, duracao: 3.4, atraso: 1.8 },
        { tamanho: 50, dx: -38, dy: -88, escala: 3.0, duracao: 3.4, atraso: 2.25 },
        { tamanho: 42, dx: -58, dy: -56, escala: 3.2, duracao: 3.4, atraso: 2.7 },
        { tamanho: 46, dx: -12, dy: -70, escala: 2.8, duracao: 3.4, atraso: 3.1 },
    ];

    let estadoEfeitoAtual = null;
    let somAtivo = false;
    let audioCtx = null;
    let chartInstancia = null;

    function tocarAlertaSonoro(nivel) {
        if (!somAtivo || (nivel !== 'medio' && nivel !== 'alto')) return;
        try {
            if (!audioCtx) audioCtx = new (window.AudioContext || window.webkitAudioContext)();
            const osc = audioCtx.createOscillator();
            const gain = audioCtx.createGain();
            osc.type = nivel === 'alto' ? 'sawtooth' : 'sine';
            osc.frequency.value = nivel === 'alto' ? 880 : 520;
            gain.gain.setValueAtTime(0.12, audioCtx.currentTime);
            gain.gain.exponentialRampToValueAtTime(0.001, audioCtx.currentTime + 0.35);
            osc.connect(gain);
            gain.connect(audioCtx.destination);
            osc.start();
            osc.stop(audioCtx.currentTime + 0.35);
        } catch (e) {
            /* áudio bloqueado pelo navegador */
        }
    }

    function renderizarEfeitosBotijao(container, nivel) {
        if (!container || estadoEfeitoAtual === nivel) return;
        estadoEfeitoAtual = nivel;

        if (nivel === 'offline') {
            container.innerHTML = `
                <div class="gas-offline-pulse absolute inset-x-3 top-[42%] rounded-xl bg-slate-900/85 border border-slate-500/40 px-3 py-2 text-center shadow-lg">
                    <span class="block text-xs font-bold uppercase tracking-wider text-slate-200">Sem sinal</span>
                    <span class="block text-[11px] text-slate-400">Aguardando ESP32</span>
                </div>
            `;
            return;
        }

        if (nivel === 'baixo') {
            container.innerHTML = `
                <div class="gas-base-glow absolute bottom-[-2%] left-1/2 h-[10%] w-[95%] -translate-x-1/2"
                     style="background: radial-gradient(ellipse at center, rgba(34,197,94,0.55) 0%, rgba(34,197,94,0.18) 45%, transparent 72%);">
                </div>
            `;
            return;
        }

        const isAlto = nivel === 'alto';
        const rgb = isAlto ? '239, 68, 68' : '245, 158, 11';
        const opacidade = isAlto ? 0.7 : 0.5;
        const nuvens = isAlto ? NUVENS_ALTO : NUVENS_MEDIO;

        const pulsoHtml = isAlto
            ? `<div class="gas-alert-pulse absolute inset-[-6%]" style="background: radial-gradient(ellipse at 50% 58%, rgba(220,38,38,0.32) 0%, rgba(220,38,38,0.12) 45%, transparent 70%);"></div>`
            : '';

        const puffsHtml = nuvens
            .map(
                (n) => `
                <span class="gas-puff" style="
                    width: ${n.tamanho}px;
                    height: ${n.tamanho}px;
                    margin-left: ${-n.tamanho / 2}px;
                    margin-top: ${-n.tamanho / 2}px;
                    background: radial-gradient(circle, rgba(${rgb}, 0.85) 0%, rgba(${rgb}, 0.4) 45%, rgba(${rgb}, 0) 72%);
                    filter: blur(3px);
                    --dx: ${n.dx}px;
                    --dy: ${n.dy}px;
                    --s: ${n.escala};
                    --dur: ${n.duracao}s;
                    --delay: ${n.atraso}s;
                    --puff-opacity: ${opacidade};
                "></span>`
            )
            .join('');

        container.innerHTML = `${pulsoHtml}<div class="absolute top-[17.7%] left-[35%]">${puffsHtml}</div>`;
    }

    function calcularNivel(valor, offline, limiteMedio, limiteAlto, statusTexto) {
        if (offline || valor === null || valor === undefined || Number.isNaN(Number(valor))) {
            return 'offline';
        }
        const s = String(statusTexto || '').toLowerCase();
        if (s.includes('alto') || s.includes('perigo') || s.includes('critico') || s.includes('crítico')) return 'alto';
        if (s.includes('medio') || s.includes('médio') || s.includes('atencao') || s.includes('atenção')) return 'medio';

        const num = Number(valor);
        if (num > limiteAlto) return 'alto';
        if (num >= limiteMedio) return 'medio';
        return 'baixo';
    }

    function atualizarInterfaceBotijao(dados, limiteMedio, limiteAlto) {
        const valor = dados?.valor ?? null;
        const offline = Boolean(dados?.offline);
        const nivel = calcularNivel(valor, offline, limiteMedio, limiteAlto, dados?.status);
        const cfg = NIVEL_CONFIG[nivel];
        const isOffline = nivel === 'offline';

        // Escala visual (0 a 1) baseada no limiteAlto * 1.6 (mesma fórmula do GasSafe)
        const escalaMax = limiteAlto * 1.6;
        const posicao = isOffline ? 0 : Math.min(Math.max(Number(valor) / escalaMax, 0), 1);

        // SVG do botijão
        const svg = document.getElementById('inogas-cylinder-svg');
        const stopTop = document.getElementById('inogas-nivel-stop-top');
        const stopBot = document.getElementById('inogas-nivel-stop-bot');
        const chaoStop = document.getElementById('inogas-chao-stop');
        const baseRing = document.getElementById('inogas-base-ring');
        const barra = document.getElementById('inogas-nivel-barra');
        const setaGrupo = document.getElementById('inogas-seta-grupo');
        const setaPoligono = document.getElementById('inogas-seta-poligono');
        const ponteiro = document.getElementById('inogas-manometro-ponteiro');

        if (svg) svg.classList.toggle('cylinder-offline-svg', isOffline);
        if (stopTop) stopTop.setAttribute('stop-color', cfg.cor);
        if (stopBot) stopBot.setAttribute('stop-color', cfg.cor);
        if (chaoStop) chaoStop.setAttribute('stop-color', cfg.cor);
        if (baseRing) baseRing.setAttribute('stroke', cfg.cor);
        if (barra) barra.style.transform = `scaleY(${posicao})`;

        if (setaGrupo && setaPoligono) {
            setaPoligono.setAttribute('fill', cfg.cor);
            setaGrupo.style.opacity = isOffline ? '0' : '1';
            setaGrupo.style.transform = `translateY(${-posicao * 198}px)`;
        }

        // Ponteiro do manômetro gira conforme concentração
        if (ponteiro) {
            const angulo = isOffline ? -45 : -45 + posicao * 135;
            ponteiro.setAttribute('transform', `rotate(${angulo} 208 77)`);
        }

        // Efeitos de fumaça / brilho / sem sinal
        renderizarEfeitosBotijao(document.getElementById('inogas-gas-effects'), nivel);

        // Textos de concentração e status
        const elValor = document.getElementById('leitura-valor-principal');
        const elUnidade = document.getElementById('leitura-unidade-texto');
        const elResumo = document.getElementById('leitura-status-resumo');

        if (elValor) {
            elValor.textContent = isOffline ? '—' : valor;
            elValor.style.color = cfg.cor;
        }
        if (elUnidade) {
            elUnidade.textContent = isOffline && valor !== null ? `última: ${valor} ppm` : 'ppm';
        }
        if (elResumo) {
            elResumo.textContent = cfg.resumo;
            elResumo.style.color = isOffline ? '' : cfg.cor;
        }

        // Legenda lateral (Baixo / Médio / Alto)
        document.querySelectorAll('[data-legenda-nivel]').forEach((li) => {
            const itemNivel = li.getAttribute('data-legenda-nivel');
            const ativo = itemNivel === nivel;
            const dot = li.querySelector('[data-legenda-dot]');
            const titulo = li.querySelector('[data-legenda-titulo]');
            const corItem = NIVEL_CONFIG[itemNivel]?.cor || '#22c55e';

            li.classList.toggle('opacity-55', !ativo);
            li.classList.toggle('opacity-100', ativo);
            if (titulo) titulo.classList.toggle('font-bold', ativo);
            if (dot) {
                dot.style.boxShadow = ativo ? `0 0 0 3px var(--box-inner-bg), 0 0 0 5px ${corItem}` : 'none';
            }
        });

        // Badge superior, mascote e card de última atualização
        const badge = document.getElementById('painel-status-badge');
        if (badge) {
            badge.className = `inogas-badge ${cfg.badgeClass}`;
            badge.textContent = `Status: ${cfg.rotulo}`;
        }

        const mascoteSub = document.getElementById('mascote-subtitulo');
        if (mascoteSub) mascoteSub.textContent = cfg.mascote;

        const connDot = document.getElementById('status-conexao-dot');
        const connTitulo = document.getElementById('status-conexao-titulo');
        const connSub = document.getElementById('status-conexao-sub');
        if (connDot) connDot.style.backgroundColor = isOffline ? '#64748b' : '#5EBF2C';
        if (connTitulo) connTitulo.textContent = isOffline ? 'Sem sinal do sensor' : 'Sensor conectado';
        if (connSub) {
            connSub.textContent = isOffline
                ? 'Sem novas leituras nos últimos 30 segundos.'
                : 'Leituras chegando normalmente.';
        }

        if (dados?.hora) {
            const elHora = document.getElementById('leitura-hora');
            if (elHora) elHora.textContent = dados.hora;
        }
        if (dados?.tempo_atras) {
            const elTempo = document.getElementById('leitura-tempo-atras');
            if (elTempo) elTempo.textContent = dados.tempo_atras;
        }
        if (dados?.status) {
            const elStatusSensor = document.getElementById('leitura-status-sensor');
            if (elStatusSensor) elStatusSensor.textContent = dados.status;
        }

        tocarAlertaSonoro(nivel);
    }

    function atualizarGrafico(historico) {
        const canvas = document.getElementById('graficoLeituras');
        if (!canvas || !window.Chart || !Array.isArray(historico)) return;

        const labels = historico.map((item) => item.hora || '');
        const valores = historico.map((item) => Number(item.valor || 0));

        if (!chartInstancia) {
            chartInstancia = new window.Chart(canvas, {
                type: 'line',
                data: {
                    labels,
                    datasets: [
                        {
                            label: 'Concentração (ppm)',
                            data: valores,
                            borderColor: '#5EBF2C',
                            backgroundColor: 'rgba(94, 191, 44, 0.18)',
                            fill: true,
                            tension: 0.35,
                            pointRadius: 3,
                        },
                    ],
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    plugins: { legend: { display: false } },
                    scales: { y: { beginAtZero: true } },
                },
            });
        } else {
            chartInstancia.data.labels = labels;
            chartInstancia.data.datasets[0].data = valores;
            chartInstancia.update('none');
        }
    }

    document.addEventListener('DOMContentLoaded', () => {
        const painel = document.querySelector('[data-painel-monitoramento]');
        if (!painel) return;

        const endpoint = painel.dataset.endpoint;
        const dispositivoId = painel.dataset.dispositivoId;
        const limiteMedio = Number(painel.dataset.limiteMedio || 200);
        const limiteAlto = Number(painel.dataset.limiteAlto || 500);

        const btnSom = document.getElementById('btn-ativar-som');
        if (btnSom) {
            btnSom.addEventListener('click', () => {
                somAtivo = !somAtivo;
                btnSom.textContent = somAtivo ? 'Avisos sonoros ativados' : 'Ativar avisos sonoros';
                if (somAtivo && !audioCtx) {
                    audioCtx = new (window.AudioContext || window.webkitAudioContext)();
                }
            });
        }

        async function buscarDados() {
            if (!endpoint) return;
            try {
                const url = new URL(endpoint, window.location.origin);
                if (dispositivoId) url.searchParams.set('dispositivo_id', dispositivoId);

                const res = await fetch(url.toString(), {
                    headers: { Accept: 'application/json' },
                });
                if (!res.ok) return;

                const json = await res.json();
                const leitura = json.ultima_leitura || json.leitura || json;

                // Verifica se passou de 30s sem leitura (caso o backend envie timestamp ou flag offline)
                let isOffline = Boolean(leitura?.offline || json?.offline);
                if (!isOffline && leitura?.timestamp) {
                    const diffSeg = (Date.now() - new Date(leitura.timestamp).getTime()) / 1000;
                    if (diffSeg > 30) isOffline = true;
                }
                if (leitura?.valor === undefined || leitura?.valor === null) {
                    isOffline = true;
                }

                atualizarInterfaceBotijao(
                    {
                        valor: leitura?.valor ?? null,
                        offline: isOffline,
                        status: leitura?.status ?? null,
                        hora: leitura?.hora ?? null,
                        tempo_atras: leitura?.tempo_atras ?? null,
                    },
                    limiteMedio,
                    limiteAlto
                );

                if (json.historico) {
                    atualizarGrafico(json.historico);
                }
            } catch (e) {
                atualizarInterfaceBotijao({ valor: null, offline: true }, limiteMedio, limiteAlto);
            }
        }

        buscarDados();
        setInterval(buscarDados, 3000);
    });
})();