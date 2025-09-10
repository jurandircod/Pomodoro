@extends('layouts.app')

@section('content')
<div class="flex items-center justify-between mb-4">
    <h1 class="text-2xl font-bold">Dashboard</h1>

    <form method="GET" action="{{ url('/dashboard') }}" class="flex items-center space-x-2">
        <label class="text-sm text-gray-600">Período:</label>
        <select name="range" onchange="this.form.submit()" class="border p-2 rounded bg-white">
            <option value="7days" {{ ($range ?? '7days') === '7days' ? 'selected' : '' }}>Últimos 7 dias</option>
            <option value="month" {{ ($range ?? '') === 'month' ? 'selected' : '' }}>Último mês</option>
            <option value="total" {{ ($range ?? '') === 'total' ? 'selected' : '' }}>Total acumulado</option>
        </select>
    </form>
</div>

<h2 class="text-sm text-gray-500 mb-4">{{ $label ?? 'Últimos 7 dias' }}</h2>

<div class="grid gap-4">
    @if(empty($data) || $data->isEmpty())
        <div class="bg-white p-4 rounded shadow">Nenhuma sessão registrada para o período selecionado.</div>
    @else
        @foreach($data as $d)
            @php
                $width = $maxMinutes ? round(($d['minutes'] / $maxMinutes) * 100) : 0;
            @endphp
            <div class="bg-white p-4 rounded shadow">
                <div class="flex justify-between items-center">
                    <div class="font-semibold">{{ $d['theme'] }}</div>
                    <div class="text-sm">{{ intdiv($d['minutes'],60) }}h {{ $d['minutes'] % 60 }}m</div>
                </div>

                <div class="w-full bg-gray-200 h-3 rounded mt-3">
                    <div style="width: {{ $width }}%" class="h-3 rounded bg-green-500"></div>
                </div>
            </div>
        @endforeach
    @endif
</div>
@endsection
