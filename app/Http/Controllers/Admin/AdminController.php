<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Evaluado;
use App\Models\InviteLink;
use App\Models\ReportePsicometrico;
use App\Models\SesionEvaluacion;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class AdminController extends Controller
{
    public function dashboard()
    {
        return view('admin.dashboard', [
            'totalEvaluados'   => Evaluado::count(),
            'totalCompletadas' => SesionEvaluacion::where('estado', 'completada')->count(),
            'totalInvites'     => InviteLink::count(),
            'totalReportes'    => ReportePsicometrico::where('estado', 'completed')->count(),
        ]);
    }

    public function invites()
    {
        $invites = InviteLink::with('creator')->latest()->paginate(20);
        return view('admin.invites.index', compact('invites'));
    }

    public function createInvite()
    {
        return view('admin.invites.create');
    }

    public function storeInvite(Request $request)
    {
        $data = $request->validate([
            'cargo'             => 'required|string|max:100',
            'area'              => 'required|string|max:100',
            'ruta'              => 'required|in:A,B',
            'nombre_evaluacion' => 'nullable|string|max:200',
            'max_uses'          => 'required|integer|min:1|max:500',
            'expires_at'        => 'nullable|date|after:now',
        ]);

        $invite = InviteLink::create(array_merge($data, [
            'created_by' => auth()->id(),
            'token'      => Str::random(48),
        ]));

        return redirect()->route('admin.invites')->with('success', 'Enlace creado. URL: ' . $invite->url());
    }

    public function evaluados()
    {
        $evaluados = Evaluado::with(['user', 'sesiones' => fn($q) => $q->latest()->with('reporte')])
            ->latest()
            ->paginate(20);
        return view('admin.evaluados.index', compact('evaluados'));
    }

    public function descargarDoc(Evaluado $evaluado, string $tipo)
    {
        $campo = match($tipo) {
            'cv'     => 'cv_path',
            'cedula' => 'cedula_path',
            'foto'   => 'foto_path',
            default  => null,
        };

        if (! $campo || ! $evaluado->$campo) {
            abort(404);
        }

        $path = $evaluado->$campo;
        if (! Storage::disk('local')->exists($path)) {
            abort(404);
        }

        return Storage::disk('local')->download($path, $tipo . '_' . $evaluado->cedula . '.' . pathinfo($path, PATHINFO_EXTENSION));
    }

    public function reportes()
    {
        $reportes = ReportePsicometrico::with(['sesion.evaluado.user'])
            ->where('estado', 'completed')
            ->latest()
            ->paginate(20);
        return view('admin.reportes.index', compact('reportes'));
    }

    public function reporte(ReportePsicometrico $reporte)
    {
        $reporte->load(['sesion.evaluado.user', 'sesion.cognitivoSesion', 'sesion.discScore']);
        return view('admin.reportes.show', compact('reporte'));
    }
}
