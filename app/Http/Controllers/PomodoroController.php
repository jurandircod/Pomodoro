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
            'theme_id' => 'nullable|exists:themes,id',
            'preset_id' => 'nullable|exists:presets,id',
            'started_at' => 'required|date',
            'ended_at' => 'nullable|date',
            'duration_minutes' => 'required|integer|min:0',
            'type' => 'nullable|in:work,break',
        ]);

        $session = StudySession::create([
            'theme_id' => $r->theme_id,
            'preset_id' => $r->preset_id,
            'started_at' => new Carbon($r->started_at),
            'ended_at' => $r->ended_at ? new Carbon($r->ended_at) : null,
            'duration_minutes' => $r->duration_minutes,
            'type' => $r->type ?? 'work',
        ]);

        return response()->json(['success' => true, 'session' => $session]);
    }
}
