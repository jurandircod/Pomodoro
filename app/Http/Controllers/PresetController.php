<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\Preset;

class PresetController extends Controller
{
    public function index()
    {
        $presets = Preset::orderBy('work_minutes', 'desc')->get();
        return view('presets.index', compact('presets'));
    }

    public function create()
    {
        return view('presets.create');
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'name' => 'required|string|max:255',
            'work_minutes' => 'required|integer|min:1',
            'break_minutes' => 'required|integer|min:0',
            'long_break_minutes' => 'nullable|integer|min:0',
            'cycles_before_long' => 'nullable|integer|min:1',
        ]);

        // preencher defaults se necessário
        $data['long_break_minutes'] = $data['long_break_minutes'] ?? 15;
        $data['cycles_before_long'] = $data['cycles_before_long'] ?? 4;

        Preset::create($data);

        return redirect()->route('presets.index')->with('success', 'Preset criado com sucesso.');
    }

    public function edit(Preset $preset)
    {
        return view('presets.edit', compact('preset'));
    }

    public function update(Request $request, Preset $preset)
    {
        $data = $request->validate([
            'name' => 'required|string|max:255',
            'work_minutes' => 'required|integer|min:1',
            'break_minutes' => 'required|integer|min:0',
            'long_break_minutes' => 'nullable|integer|min:0',
            'cycles_before_long' => 'nullable|integer|min:1',
        ]);

        $data['long_break_minutes'] = $data['long_break_minutes'] ?? 15;
        $data['cycles_before_long'] = $data['cycles_before_long'] ?? 4;

        $preset->update($data);

        return redirect()->route('presets.index')->with('success', 'Preset atualizado com sucesso.');
    }

    public function destroy(Preset $preset)
    {
        $preset->delete();
        return redirect()->route('presets.index')->with('success', 'Preset excluído.');
    }
}
