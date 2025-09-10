@extends('layouts.app')

@section('content')
<div class="bg-white p-6 rounded shadow max-w-lg">
    <h1 class="text-xl font-bold mb-4">Editar Tema</h1>

    @if ($errors->any())
        <div class="mb-4 p-3 bg-red-100 text-red-700 rounded">
            <ul class="list-disc pl-5">
                @foreach ($errors->all() as $error)
                    <li class="text-sm">{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <form action="{{ route('themes.update', $theme->id) }}" method="POST">
        @csrf
        @method('PUT')

        <div class="mb-4">
            <label class="block mb-1">Nome</label>
            <input type="text" name="name" value="{{ old('name', $theme->name) }}" class="w-full border p-2 rounded" required>
        </div>

        <div class="mb-4">
            <label class="block mb-1">Cor (hex, ex: #34d399)</label>
            <input type="text" name="color" value="{{ old('color', $theme->color) }}" class="w-full border p-2 rounded" placeholder="#34d399">
        </div>

        <div class="flex space-x-2">
            <button class="px-4 py-2 bg-blue-500 text-white rounded">Atualizar</button>
            <a href="{{ route('themes.index') }}" class="px-4 py-2 bg-gray-200 rounded">Cancelar</a>
        </div>
    </form>
</div>
@endsection
