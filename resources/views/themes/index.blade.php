@extends('layouts.app')

@section('content')
<div class="bg-white p-6 rounded shadow">
    <div class="flex justify-between items-center mb-4">
        <h1 class="text-lg font-bold">Temas</h1>
        <a href="{{ route('themes.create') }}" class="px-3 py-2 bg-green-500 text-white rounded">Novo Tema</a>
    </div>

    @if(session('success'))
        <div class="mb-4 p-3 bg-green-100 text-green-800 rounded">{{ session('success') }}</div>
    @endif

    @if($themes->isEmpty())
        <div class="p-4 text-gray-600">Nenhum tema cadastrado.</div>
    @else
        <table class="w-full table-auto">
            <thead>
                <tr class="text-left">
                    <th class="p-2">Nome</th>
                    <th class="p-2">Cor</th>
                    <th class="p-2">Ações</th>
                </tr>
            </thead>
            <tbody>
                @foreach($themes as $t)
                    <tr class="border-t">
                        <td class="p-2">{{ $t->name }}</td>
                        <td class="p-2">
                            @if($t->color)
                                <span class="inline-block w-6 h-6 rounded" style="background: {{ $t->color }}"></span>
                                <span class="ml-2 text-sm">{{ $t->color }}</span>
                            @else
                                <span class="text-sm text-gray-600">—</span>
                            @endif
                        </td>
                        <td class="p-2">
                            <a href="{{ route('themes.edit', $t->id) }}" class="px-2 py-1 mr-2 bg-blue-500 text-white rounded text-sm">Editar</a>

                            <form action="{{ route('themes.destroy', $t->id) }}" method="POST" style="display:inline-block" onsubmit="return confirm('Confirma exclusão do tema?')">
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
