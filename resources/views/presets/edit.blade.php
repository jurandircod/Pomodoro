@extends('layouts.app')

@section('content')
<div class="bg-white p-6 rounded shadow max-w-lg">
    <h1 class="text-xl font-bold mb-4">Editar Preset</h1>

    @if ($errors->any())
        <div class="mb-4 p-3 bg-red-100 text-red-700 rounded">
            <ul class="list-disc pl-5">
                @foreach ($errors->all() as $error)
                    <li class="text-sm">{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <form action="{{ route('presets.update', $preset->id) }}" method="POST">
        @csrf
        @method('PUT')

        <div class="mb-4">
            <label class="block mb-1">Nome</label>
            <input type="text" name="name" value="{{ old('name', $preset->name) }}" class="w-full border p-2 rounded" required>
        </div>

        <div class="mb-4 grid grid-cols-2 gap-4">
            <div>
                <label class="block mb-1">Trabalho (min)</label>
                <input type="number" name="work_minutes" value="{{ old('work_minutes', $preset->work_minutes) }}" class="w-full border p-2 rounded" min="1" required>
            </div>
            <div>
                <label class="block mb-1">Pausa (min)</label>
                <input type="number" name="break_minutes" value="{{ old('break_minutes', $preset->break_minutes) }}" class="w-full border p-2 rounded" min="0" required>
            </div>
        </div>

        <div class="mb-4 grid grid-cols-2 gap-4">
            <div>
                <label class="block mb-1">Long Break (min)</label>
                <input type="number" name="long_break_minutes" value="{{ old('long_break_minutes', $preset->long_break_minutes) }}" class="w-full border p-2 rounded" min="0">
            </div>
            <div>
                <label class="block mb-1">Ciclos p/ Long Break</label>
                <input type="number" name="cycles_before_long" value="{{ old('cycles_before_long', $preset->cycles_before_long) }}" class="w-full border p-2 rounded" min="1">
            </div>
        </div>

        <div class="flex space-x-2">
            <button class="px-4 py-2 bg-blue-500 text-white rounded">Atualizar</button>
            <a href="{{ route('presets.index') }}" class="px-4 py-2 bg-gray-200 rounded">Cancelar</a>
        </div>
    </form>
</div>
@endsection
