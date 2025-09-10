@extends('layouts.app')

@section('content')
<div class="bg-white p-6 rounded shadow">
    <div class="flex justify-between items-center mb-4">
        <h1 class="text-lg font-bold">Presets</h1>
        <a href="{{ route('presets.create') }}" class="px-3 py-2 bg-green-500 text-white rounded">Novo Preset</a>
    </div>

    @if(session('success'))
        <div class="mb-4 p-3 bg-green-100 text-green-800 rounded">{{ session('success') }}</div>
    @endif

    @if($presets->isEmpty())
        <div class="p-4 text-gray-600">Nenhum preset cadastrado.</div>
    @else
        <table class="w-full table-auto">
            <thead>
                <tr class="text-left">
                    <th class="p-2">Nome</th>
                    <th class="p-2">Trabalho (min)</th>
                    <th class="p-2">Pausa (min)</th>
                    <th class="p-2">Long Break (min)</th>
                    <th class="p-2">Ciclos p/ Long</th>
                    <th class="p-2">Ações</th>
                </tr>
            </thead>
            <tbody>
                @foreach($presets as $p)
                    <tr class="border-t">
                        <td class="p-2">{{ $p->name }}</td>
                        <td class="p-2">{{ $p->work_minutes }}</td>
                        <td class="p-2">{{ $p->break_minutes }}</td>
                        <td class="p-2">{{ $p->long_break_minutes }}</td>
                        <td class="p-2">{{ $p->cycles_before_long }}</td>
                        <td class="p-2">
                            <a href="{{ route('presets.edit', $p->id) }}" class="px-2 py-1 mr-2 bg-blue-500 text-white rounded text-sm">Editar</a>

                            <form action="{{ route('presets.destroy', $p->id) }}" method="POST" style="display:inline-block" onsubmit="return confirm('Confirma exclusão do preset?')">
                                @csrf
                                @method('DELETE')
                                <button class="px-2 py-1 bg-red-500 text-white rounded text-sm">Excluir</button>
                            </form>
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    @endif
</div>
@endsection
