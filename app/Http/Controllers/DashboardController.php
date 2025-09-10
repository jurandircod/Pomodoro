<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\Theme;
use App\Models\StudySession;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

class DashboardController extends Controller
{
    /**
     * Exibe o dashboard com opção de range:
     * - total
     * - 7days (últimos 7 dias) (padrão)
     * - month (último mês)
     */
    public function index(Request $request)
    {
        $range = $request->get('range', '7days'); // 'total' | '7days' | 'month'
        $now = Carbon::now();

        if ($range === 'total') {
            $label = 'Total acumulado';
            $query = StudySession::select('theme_id', DB::raw('SUM(duration_minutes) as minutes'))
                ->groupBy('theme_id')
                ->with('theme')
                ->orderByDesc('minutes');
            $totals = $query->get();
        } else {
            if ($range === 'month') {
                $from = $now->copy()->subMonth()->startOfDay();
                $label = 'Último mês';
            } else { // 7days
                $from = $now->copy()->subDays(6)->startOfDay(); // últimos 7 dias
                $label = 'Últimos 7 dias';
            }
            $to = $now->copy()->endOfDay();

            $totals = StudySession::select('theme_id', DB::raw('SUM(duration_minutes) as minutes'))
                ->whereBetween('started_at', [$from, $to])
                ->groupBy('theme_id')
                ->with('theme')
                ->orderByDesc('minutes')
                ->get();
        }

        // montar array legível
        $data = $totals->map(function ($t) {
            return [
                'theme' => $t->theme ? $t->theme->name : 'Sem tema',
                'minutes' => (int) $t->minutes,
            ];
        });

        // para escala das barras (evita divisão por zero)
        $maxMinutes = $data->max('minutes') ?? 1;

        return view('dashboard.index', [
            'data' => $data,
            'range' => $range,
            'label' => $label,
            'maxMinutes' => $maxMinutes,
        ]);
    }
}
