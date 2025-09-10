// public/js/pomodoro.js
(function () {
    let timerEl = document.getElementById('timer');
    let statusEl = document.getElementById('status');
    let startBtn = document.getElementById('startBtn');
    let pauseBtn = document.getElementById('pauseBtn');
    let stopBtn = document.getElementById('stopBtn');
    let presetSelect = document.getElementById('preset');
    let themeSelect = document.getElementById('theme');
    let sequenceEl = document.getElementById('sequence');
    let soundToggle = document.getElementById('soundToggle');

    if (!timerEl) return;

    // Audio
    let audioCtx = null;
    function ensureAudioContext() {
        if (!audioCtx) audioCtx = new (window.AudioContext || window.webkitAudioContext)();
        if (audioCtx.state === 'suspended') audioCtx.resume().catch(()=>{});
        return audioCtx;
    }
    function playJingle() {
        if (soundToggle && !soundToggle.checked) return;
        const ctx = ensureAudioContext();
        if (!ctx) return;
        const now = ctx.currentTime;
        const notes = [{f:880,d:0.12},{f:988,d:0.12},{f:1318,d:0.24}];
        let t = now;
        notes.forEach(n => {
            const o = ctx.createOscillator();
            const g = ctx.createGain();
            o.type = 'sine';
            o.frequency.value = n.f;
            g.gain.setValueAtTime(0, t);
            g.gain.linearRampToValueAtTime(0.28, t + 0.01);
            g.gain.linearRampToValueAtTime(0.0001, t + n.d);
            o.connect(g); g.connect(ctx.destination);
            o.start(t); o.stop(t + n.d + 0.02);
            t += n.d + 0.03;
        });
    }

    // Estado do ciclo
    let interval = null;
    let remaining = 25*60;
    let currentPhase = null; // 'work' | 'break'
    let currentCycle = 1;
    let cyclesBeforeLong = 4;
    let presetData = null;
    let startedAtIso = null; // inicio do bloco atual

    function formatTime(s){ if(s<0) s=0; let m=Math.floor(s/60).toString().padStart(2,'0'); let ss=(s%60).toString().padStart(2,'0'); return `${m}:${ss}`; }

    function getPresetData(){
        const opt = presetSelect.options[presetSelect.selectedIndex];
        if(!opt) return null;
        return {
            work: parseInt(opt.getAttribute('data-work')||'25',10),
            brk: parseInt(opt.getAttribute('data-break')||'5',10),
            lng: parseInt(opt.getAttribute('data-long')||'15',10),
            cycles: parseInt(opt.getAttribute('data-cycles')||'4',10)
        };
    }

    function generateSequenceString(p){
        let parts = []; let n = Math.max(1,p.cycles);
        for(let i=1;i<=n;i++){
            parts.push(String(p.work));
            if(i < n) parts.push(String(p.brk));
            else parts.push(String(p.lng));
        }
        return parts.join(' - ');
    }

    function updateSequenceDisplay(){
        presetData = getPresetData();
        if(!presetData){ sequenceEl.textContent=''; return; }
        sequenceEl.innerHTML = `<div class="font-semibold mb-1">Sequência:</div>
            <div class="p-2 bg-gray-50 rounded border text-sm">${generateSequenceString(presetData)} (min)</div>
            <div class="text-xs text-gray-500 mt-1">Ciclos até long break: ${presetData.cycles}</div>`;
        cyclesBeforeLong = presetData.cycles;
    }

    function startPhase(phase){
        // phase: 'work' or 'break'
        currentPhase = phase;
        if(phase === 'work'){
            remaining = (presetData.work || 25) * 60;
            statusEl.textContent = `Estudo — ciclo ${currentCycle}/${cyclesBeforeLong}`;
        } else {
            // se for break, decide se é long ou short
            if(currentCycle >= cyclesBeforeLong){
                remaining = (presetData.lng || 15) * 60;
                statusEl.textContent = `Pausa longa`;
            } else {
                remaining = (presetData.brk || 5) * 60;
                statusEl.textContent = `Pausa curta`;
            }
        }
        timerEl.textContent = formatTime(remaining);
        startedAtIso = new Date().toISOString();

        // start interval
        if(interval) clearInterval(interval);
        interval = setInterval(tick, 1000);
    }

    function tick(){
        remaining -= 1;
        timerEl.textContent = formatTime(remaining);
        if(remaining <= 0){
            // salvar bloco completo
            if(startedAtIso){
                const ended = new Date().toISOString();
                const durSec = (new Date(ended) - new Date(startedAtIso))/1000;
                const minutes = Math.max(1, Math.round(durSec/60));
                saveSession(startedAtIso, ended, minutes, currentPhase);
            }

            clearInterval(interval); interval = null;

            if(currentPhase === 'work'){
                // entrada em pausa: tocar jingle e iniciar break automaticamente
                try{ playJingle(); }catch(e){ console.error(e); }
                startPhase('break');
            } else {
                // acabou uma pausa
                // se era long break (i.e., currentCycle >= cyclesBeforeLong), finaliza o ciclo todo e reseta
                if(currentCycle >= cyclesBeforeLong){
                    // opcional: tocar som diferente ou notificação
                    try{ playJingle(); }catch(e){}

                    // resetar para novo ciclo quando usuário iniciar novamente
                    currentCycle = 1;
                    currentPhase = null;
                    startedAtIso = null;
                    statusEl.textContent = 'Pronto';
                    updateSequenceDisplay();
                    // timer volta para work do preset (visual)
                    remaining = (presetData.work || 25) * 60;
                    timerEl.textContent = formatTime(remaining);
                } else {
                    // incrementar ciclo e voltar ao trabalho automaticamente
                    currentCycle++;
                    startPhase('work');
                }
            }
        }
    }

    // Start button: inicia ou resume
    startBtn.addEventListener('click', function(){
        ensureAudioContext(); // autoplay permission trigger
        // se já rodando, ignora
        if(interval) return;

        if(!presetData) { updateSequenceDisplay(); }
        presetData = getPresetData();
        if(!presetData) return;

        // se não estiver em nenhuma fase (primeiro start), inicializa para work
        if(!currentPhase){
            currentCycle = 1;
            startPhase('work');
            return;
        }

        // se estava pausado, retoma o interval (interval já limpo)
        if(!interval){
            interval = setInterval(tick, 1000);
            statusEl.textContent = currentPhase === 'work' ? `Em estudo — ciclo ${currentCycle}/${cyclesBeforeLong}` : (currentCycle >= cyclesBeforeLong ? 'Pausa longa' : 'Pausa curta');
        }
    });

    // Pause: apenas pausa o contador mantendo estado (não salva automaticamente)
    pauseBtn.addEventListener('click', function(){
        if(!interval) return;
        clearInterval(interval); interval = null;
        statusEl.textContent = 'Pausado';
    });

    // Stop: salva o bloco atual (parcial) e reseta tudo
    stopBtn.addEventListener('click', function(){
        if(!startedAtIso){
            // nada para salvar
            currentPhase = null;
            currentCycle = 1;
            updateSequenceDisplay();
            remaining = (presetData && presetData.work) ? presetData.work*60 : 25*60;
            timerEl.textContent = formatTime(remaining);
            statusEl.textContent = 'Pronto';
            return;
        }

        // calcula tempo estudado/pausado do bloco atual até agora
        const ended = new Date().toISOString();
        const durSec = (new Date(ended) - new Date(startedAtIso))/1000;
        const minutes = Math.max(1, Math.round(durSec/60));
        saveSession(startedAtIso, ended, minutes, currentPhase);

        if(interval){ clearInterval(interval); interval = null; }
        currentPhase = null;
        currentCycle = 1;
        startedAtIso = null;
        presetData = getPresetData();
        updateSequenceDisplay();
        remaining = (presetData && presetData.work) ? presetData.work*60 : 25*60;
        timerEl.textContent = formatTime(remaining);
        statusEl.textContent = 'Pronto';
    });

    function saveSession(started, ended, minutes, type){
        const themeId = themeSelect ? themeSelect.value : null;
        const presetId = presetSelect ? presetSelect.value : null;
        fetch('/sessions', {
            method:'POST',
            headers:{ 'Content-Type':'application/json','X-CSRF-TOKEN': window.Laravel && window.Laravel.csrfToken ? window.Laravel.csrfToken : '' },
            body: JSON.stringify({
                theme_id: themeId,
                preset_id: presetId,
                started_at: started,
                ended_at: ended,
                duration_minutes: minutes,
                type: type === 'break' ? 'break' : 'work'
            })
        }).then(r => r.json()).then(data => {
            // atualiza lista recente
            loadRecent();
        }).catch(e => console.error(e));
    }

    function loadRecent(){
        fetch('/api/recent-sessions').then(r=>r.json()).then(json=>{
            let el = document.getElementById('recent');
            if(!el) return;
            if(!json.length) el.innerHTML = '<div>Nenhuma sessão ainda.</div>';
            else {
                el.innerHTML = json.map(s => {
                    const kind = s.type === 'break' ? 'Pausa' : 'Estudo';
                    return `<div class="mb-2 p-2 border rounded"><b>${s.theme}</b> — ${s.minutes} min — ${kind} — ${s.started_at}</div>`;
                }).join('');
            }
        }).catch(e=>console.error(e));
    }

    // inicializa
    updateSequenceDisplay();
    loadRecent();
})();
