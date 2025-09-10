# Laravel Pomodoro — Projeto completo

Este repositório contém um projeto Laravel simples para um aplicativo Pomodoro que:

- Permite escolher presets (25/5, 50/10, 15/5, etc.)
- Permite escolher um tema (assunto) para cada sessão
- Inicia/pausa/encerra o temporizador no frontend (Blade + JS)
- Salva sessões de estudo no banco (com timestamps e duração)
- Exibe um dashboard com totais por tema na última semana

> Observação: este projeto foi escrito para Laravel 8+ / 9+ (sintaxe compatível com Eloquent/Controllers). Não inclui autenticação pronta — o app funciona por usuário único. Se quiser, adiciono autenticação (Laravel Breeze) depois.

---

## Estrutura (arquivos principais fornecidos abaixo)

- database/migrations/2025_09_09_000001_create_themes_table.php
- database/migrations/2025_09_09_000002_create_presets_table.php
- database/migrations/2025_09_09_000003_create_study_sessions_table.php
- app/Models/Theme.php
- app/Models/Preset.php
- app/Models/StudySession.php
- app/Http/Controllers/PomodoroController.php
- app/Http/Controllers/DashboardController.php
- routes/web.php
- resources/views/layouts/app.blade.php
- resources/views/pomodoro/index.blade.php
- resources/views/dashboard/index.blade.php
- public/js/pomodoro.js
- README: instruções de instalação

---

## README — Como instalar (resumo)

1. Crie projeto Laravel (se ainda não):

```bash
composer create-project laravel/laravel pomodoro
cd pomodoro
```

2. Copie os arquivos do conteúdo deste texto para as pastas correspondentes.
3. Configure `.env` (DB_CONNECTION, DB_DATABASE, DB_USERNAME, DB_PASSWORD).
4. Rode migrations:

```bash
php artisan migrate
php artisan db:seed --class=PomodoroSeeder
```

5. Inicie o servidor:

```bash
php artisan serve
```

Abra `http://127.0.0.1:8000`.

---

## Migrations

### database/migrations/2025_09_09_000001_create_themes_table.php

```php
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up() {
        Schema::create('themes', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('color')->nullable();
            $table->timestamps();
        });
    }

    public function down() {
        Schema::dropIfExists('themes');
    }
};
```

### database/migrations/2025_09_09_000002_create_presets_table.php

```php
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up() {
        Schema::create('presets', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->integer('work_minutes');
            $table->integer('break_minutes');
            $table->integer('long_break_minutes')->default(15);
            $table->integer('cycles_before_long')->default(4);
            $table->timestamps();
        });
    }

    public function down() {
        Schema::dropIfExists('presets');
    }
};
```

### database/migrations/2025_09_09_000003_create_study_sessions_table.php

```php
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up() {
        Schema::create('study_sessions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('theme_id')->constrained('themes')->onDelete('cascade');
            $table->foreignId('preset_id')->constrained('presets')->onDelete('cascade');
            $table->timestamp('started_at');
            $table->timestamp('ended_at')->nullable();
            $table->integer('duration_minutes')->nullable();
            $table->timestamps();
        });
    }

    public function down() {
        Schema::dropIfExists('study_sessions');
    }
};
```

---

## Models

### app/Models/Theme.php

```php
<?php
namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Theme extends Model {
    protected $fillable = ['name','color'];

    public function sessions() {
        return $this->hasMany(StudySession::class);
    }
}
```

### app/Models/Preset.php

```php
<?php
namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Preset extends Model {
    protected $fillable = ['name','work_minutes','break_minutes','long_break_minutes','cycles_before_long'];

    public function sessions() {
        return $this->hasMany(StudySession::class);
    }
}
```

### app/Models/StudySession.php

```php
<?php
namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class StudySession extends Model {
    protected $fillable = ['theme_id','preset_id','started_at','ended_at','duration_minutes'];

    protected $dates = ['started_at','ended_at'];

    public function theme() { return $this->belongsTo(Theme::class); }
    public function preset() { return $this->belongsTo(Preset::class); }
}
```

---

## Controllers

### app/Http/Controllers/PomodoroController.php

```php
<?php
namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\Theme;
use App\Models\Preset;
use App\Models\StudySession;
use Carbon\Carbon;

class PomodoroController extends Controller {
    public function index() {
        $themes = Theme::orderBy('name')->get();
        $presets = Preset::orderBy('work_minutes','desc')->get();
        return view('pomodoro.index', compact('themes','presets'));
    }

    public function storeSession(Request $r) {
        $r->validate([
            'theme_id' => 'required|exists:themes,id',
            'preset_id' => 'required|exists:presets,id',
            'started_at' => 'required|date',
            'ended_at' => 'nullable|date',
            'duration_minutes' => 'nullable|integer',
        ]);

        $session = StudySession::create([
            'theme_id' => $r->theme_id,
            'preset_id' => $r->preset_id,
            'started_at' => new Carbon($r->started_at),
            'ended_at' => $r->ended_at ? new Carbon($r->ended_at) : null,
            'duration_minutes' => $r->duration_minutes,
        ]);

        return response()->json(['success' => true, 'session' => $session]);
    }
}
```

### app/Http/Controllers/DashboardController.php

```php
<?php
namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\Theme;
use App\Models\StudySession;
use Carbon\Carbon;
use DB;

class DashboardController extends Controller {
    public function index() {
        $from = Carbon::now()->subDays(6)->startOfDay(); // últimos 7 dias
        $to = Carbon::now()->endOfDay();

        // total por tema na última semana (minutos)
        $totals = StudySession::select('theme_id', DB::raw('SUM(duration_minutes) as minutes'))
            ->whereBetween('started_at', [$from, $to])
            ->groupBy('theme_id')
            ->with('theme')
            ->get();

        // transformar em array legível
        $data = $totals->map(function($t){
            return [
                'theme' => $t->theme ? $t->theme->name : 'Sem tema',
                'minutes' => (int) $t->minutes,
            ];
        });

        return view('dashboard.index', ['data' => $data]);
    }
}
```

---

## Rotas

### routes/web.php

```php
<?php
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\PomodoroController;
use App\Http\Controllers\DashboardController;

Route::get('/', [PomodoroController::class, 'index']);
Route::post('/sessions', [PomodoroController::class, 'storeSession']);
Route::get('/dashboard', [DashboardController::class, 'index']);
```

---

## Views

### resources/views/layouts/app.blade.php

```blade
<!doctype html>
<html>
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width,initial-scale=1">
    <title>Pomodoro - Study Tracker</title>
    <link href="https://cdn.jsdelivr.net/npm/tailwindcss@2.2.19/dist/tailwind.min.css" rel="stylesheet">
</head>
<body class="bg-gray-100 text-gray-900">
<nav class="bg-white shadow p-4">
    <div class="container mx-auto flex justify-between">
        <a href="/" class="font-bold">Pomodoro</a>
        <div class="space-x-4">
            <a href="/" class="hover:underline">Timer</a>
            <a href="/dashboard" class="hover:underline">Dashboard</a>
        </div>
    </div>
</nav>
<main class="container mx-auto mt-6 p-4">
    @yield('content')
</main>
<script>
window.Laravel = { csrfToken: '{{ csrf_token() }}' };
</script>
<script src="/js/pomodoro.js"></script>
</body>
</html>
```

### resources/views/pomodoro/index.blade.php

```blade
@extends('layouts.app')

@section('content')
<div class="grid grid-cols-1 md:grid-cols-2 gap-6">
    <div class="bg-white p-6 rounded shadow">
        <h2 class="text-xl font-bold mb-4">Configurar Pomodoro</h2>

        <label class="block">Tema</label>
        <select id="theme" class="border p-2 w-full mb-4">
            @foreach($themes as $t)
                <option value="{{ $t->id }}">{{ $t->name }}</option>
            @endforeach
        </select>

        <label class="block">Preset</label>
        <select id="preset" class="border p-2 w-full mb-4">
            @foreach($presets as $p)
                <option value="{{ $p->id }}" data-work="{{ $p->work_minutes }}">{{ $p->name }} — {{ $p->work_minutes }} min</option>
            @endforeach
        </select>

        <div class="flex items-center space-x-2 mb-4">
            <button id="startBtn" class="px-4 py-2 bg-green-500 text-white rounded">Iniciar</button>
            <button id="pauseBtn" class="px-4 py-2 bg-yellow-500 text-white rounded">Pausar</button>
            <button id="stopBtn" class="px-4 py-2 bg-red-500 text-white rounded">Encerrar</button>
        </div>

        <div class="text-center">
            <div id="timer" class="text-4xl font-mono">25:00</div>
            <div id="status" class="mt-2 text-sm text-gray-600">Pronto</div>
        </div>
    </div>

    <div class="bg-white p-6 rounded shadow">
        <h2 class="text-xl font-bold mb-4">Sessões recentes</h2>
        <div id="recent">
            <!-- carregado via fetch -->
        </div>
    </div>
</div>
@endsection
```

### resources/views/dashboard/index.blade.php

```blade
@extends('layouts.app')

@section('content')
<h1 class="text-2xl font-bold mb-4">Dashboard — Últimos 7 dias</h1>
<div class="grid gap-4">
    @if($data->isEmpty())
        <div class="bg-white p-4 rounded shadow">Nenhuma sessão registrada nos últimos 7 dias.</div>
    @else
        @foreach($data as $d)
            <div class="bg-white p-4 rounded shadow">
                <div class="flex justify-between items-center">
                    <div class="font-semibold">{{ $d['theme'] }}</div>
                    <div class="text-sm">{{ intdiv($d['minutes'],60) }}h {{ $d['minutes'] % 60 }}m</div>
                </div>
                <div class="w-full bg-gray-200 h-3 rounded mt-3">
                    <div style="width: {{ min(100, $d['minutes']) }}%" class="h-3 rounded bg-green-500"></div>
                </div>
            </div>
        @endforeach
    @endif
</div>
@endsection
```

---

## Frontend JS

### public/js/pomodoro.js

```javascript
// simples timer Pomodoro
(function(){
    let timerEl = document.getElementById('timer');
    let statusEl = document.getElementById('status');
    let startBtn = document.getElementById('startBtn');
    let pauseBtn = document.getElementById('pauseBtn');
    let stopBtn = document.getElementById('stopBtn');
    let presetSelect = document.getElementById('preset');
    let themeSelect = document.getElementById('theme');

    if(!timerEl) return; // página diferente

    let interval = null;
    let remaining = 25*60; // segundos
    let startedAt = null;

    function formatTime(s) {
        let m = Math.floor(s/60).toString().padStart(2,'0');
        let ss = (s % 60).toString().padStart(2,'0');
        return `${m}:${ss}`;
    }

    function setFromPreset(){
        let opt = presetSelect.options[presetSelect.selectedIndex];
        let work = parseInt(opt.getAttribute('data-work') || '25');
        remaining = work * 60;
        timerEl.textContent = formatTime(remaining);
    }

    presetSelect.addEventListener('change', setFromPreset);
    setFromPreset();

    startBtn.addEventListener('click', function(){
        if(interval) return; // já rodando
        startedAt = new Date().toISOString();
        statusEl.textContent = 'Em estudo';
        interval = setInterval(function(){
            remaining -= 1;
            if(remaining <= 0){
                clearInterval(interval); interval = null;
                timerEl.textContent = '00:00';
                statusEl.textContent = 'Terminado';
                // automaticamente salvar como sessão
                saveSession(startedAt, new Date().toISOString());
                setFromPreset();
                return;
            }
            timerEl.textContent = formatTime(remaining);
        }, 1000);
    });

    pauseBtn.addEventListener('click', function(){
        if(!interval) return;
        clearInterval(interval); interval = null;
        statusEl.textContent = 'Pausado';
    });

    stopBtn.addEventListener('click', function(){
        if(!startedAt) return;
        let ended = new Date().toISOString();
        // calcula duração em minutos (arredondar para cima)
        let durSec = (new Date(ended) - new Date(startedAt)) / 1000;
        let minutes = Math.max(1, Math.round(durSec/60));
        saveSession(startedAt, ended, minutes);
        if(interval) { clearInterval(interval); interval = null; }
        startedAt = null;
        statusEl.textContent = 'Pronto';
        setFromPreset();
    });

    function saveSession(startedAtIso, endedAtIso, minutes){
        // coletar tema e preset
        let themeId = themeSelect.value;
        let presetId = presetSelect.value;

        fetch('/sessions', {
            method:'POST',
            headers: {
                'Content-Type':'application/json',
                'X-CSRF-TOKEN': window.Laravel.csrfToken
            },
            body: JSON.stringify({ theme_id: themeId, preset_id: presetId, started_at: startedAtIso, ended_at: endedAtIso, duration_minutes: minutes })
        }).then(r => r.json()).then(data => {
            console.log('salvo', data);
            loadRecent();
        }).catch(e => console.error(e));
    }

    function loadRecent(){
        fetch('/api/recent-sessions').then(r => r.json()).then(json => {
            let el = document.getElementById('recent');
            if(!el) return;
            if(!json.length) el.innerHTML = '<div>Nenhuma sessão ainda.</div>';
            else {
                el.innerHTML = json.map(s => `<div class="mb-2 p-2 border rounded"><b>${s.theme}</b> — ${s.minutes} min — ${s.started_at}</div>`).join('');
            }
        }).catch(e => console.error(e));
    }

    loadRecent();
})();
```

---

## Endpoints auxiliares (opcional)

Se quiser listar sessões recentes via API (usado pelo JS):

Adicione rota em `web.php`:

```php
Route::get('/api/recent-sessions', function(){
    return App\Models\StudySession::with('theme')
        ->orderBy('started_at','desc')
        ->limit(10)
        ->get()
        ->map(function($s){
            return [
                'id' => $s->id,
                'theme' => $s->theme ? $s->theme->name : 'Sem tema',
                'minutes' => $s->duration_minutes,
                'started_at' => $s->started_at->toDateTimeString(),
            ];
        });
});
```

---

## Seeder (opcional)

Crie `database/seeders/PomodoroSeeder.php` com temas e presets iniciais:

```php
<?php
namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\Theme;
use App\Models\Preset;

class PomodoroSeeder extends Seeder {
    public function run(){
        Theme::insert([
            ['name'=>'Matemática','color'=>'#f87171'],
            ['name'=>'Direito','color'=>'#60a5fa'],
            ['name'=>'Programação','color'=>'#34d399'],
            ['name'=>'Português','color'=>'#fbbf24'],
        ]);

        Preset::insert([
            ['name'=>'Pomodoro clássico','work_minutes'=>25,'break_minutes'=>5,'long_break_minutes'=>15,'cycles_before_long'=>4],
            ['name'=>'Sessão longa','work_minutes'=>50,'break_minutes'=>10,'long_break_minutes'=>20,'cycles_before_long'=>4],
            ['name'=>'Micro Pomodoro','work_minutes'=>15,'break_minutes'=>5,'long_break_minutes'=>10,'cycles_before_long'=>4],
        ]);
    }
}
```

Rode `php artisan db:seed --class=PomodoroSeeder`.

---

## Observações e melhorias possíveis

- Adicionar autenticação (Breeze/Jetstream) para múltiplos usuários.
- Melhorar frontend com gráficos (Chart.js) no dashboard.
- Notificações sonoras/desktop quando o tempo terminar.
- Armazenar cada ciclo (work/break) como registro separado, se desejar análises mais detalhadas.

---

Se quiser, eu adapto o projeto para incluir autenticação, gráficos no dashboard (Chart.js), notificações e export CSV. Diga qual dessas melhorias prefere que eu implemente em seguida.


---

## Adição: CRUD para Themes e Presets (resumo)

Implementei um CRUD completo para gerenciar temas (themes) e presets pelo próprio sistema. O objetivo foi permitir que você crie, edite, liste e apague temas e presets diretamente pela interface, sem precisar alterar seeders ou o banco manualmente.

### O que foi adicionado (arquivos e rotas)

- Rotas resource para temas e presets em routes/web.php
  - routes: /themes e /presets
- Controllers:
  - app/Http/Controllers/ThemeController.php
  - app/Http/Controllers/PresetController.php
- Views Blade:
  - resources/views/themes/index.blade.php
  - resources/views/themes/create.blade.php
  - resources/views/themes/edit.blade.php
  - resources/views/presets/index.blade.php
  - resources/views/presets/create.blade.php
  - resources/views/presets/edit.blade.php

### Validação e UX

- Formulários com validação server-side (mensagens de erro exibidas nas views).
- Mensagens de sucesso via session flash após criar/atualizar/deletar.
- As listas possuem botão para criar novo item e ações de editar/excluir.

### Integração com o timer

A página do Pomodoro já consome os registros de Theme e Preset. Assim que você criar um tema ou preset pela interface, ele aparecerá no select do temporizador automaticamente.

### Como testar rapidamente

1. Rode php artisan migrate caso não tenha rodado as migrations.
2. Acesse http://127.0.0.1:8000/themes para gerenciar temas.
3. Acesse http://127.0.0.1:8000/presets para gerenciar presets.
4. Volte à raiz (/) e verifique se os novos itens aparecem nos selects do timer.

---

Se preferir, eu posso agora:

- adicionar autenticação para que cada usuário tenha seus próprios temas e presets; ou
- adicionar pesquisa e paginação nas listagens; ou
- estilizar melhor as telas com Tailwind e adicionar confirmações JS antes de deletar.

Diga qual você prefere que eu implemente em seguida.
