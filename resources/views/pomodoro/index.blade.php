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
        <!-- atenção: agora cada option possui data-break, data-long e data-cycles -->
        <select id="preset" class="border p-2 w-full mb-2">
            @foreach($presets as $p)
                <option
                    value="{{ $p->id }}"
                    data-work="{{ $p->work_minutes }}"
                    data-break="{{ $p->break_minutes }}"
                    data-long="{{ $p->long_break_minutes }}"
                    data-cycles="{{ $p->cycles_before_long }}"
                >
                    {{ $p->name }} — {{ $p->work_minutes }} min
                </option>
            @endforeach
        </select>

        <div id="sequence" class="text-sm text-gray-700 mb-4">
            <!-- sequência será preenchida via JS -->
        </div>

        <div class="flex items-center space-x-2 mb-4">
            <button id="startBtn" class="px-4 py-2 bg-green-500 text-white rounded">Iniciar</button>
            <button id="pauseBtn" class="px-4 py-2 bg-yellow-500 text-white rounded">Pausar</button>
            <button id="stopBtn" class="px-4 py-2 bg-red-500 text-white rounded">Encerrar</button>

            <!-- Toggle de som -->
            <label class="flex items-center space-x-2 ml-4 text-sm">
                <input type="checkbox" id="soundToggle" checked>
                <span>Som de descanso</span>
            </label>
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
