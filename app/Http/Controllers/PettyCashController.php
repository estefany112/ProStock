<?php

namespace App\Http\Controllers;

use App\Models\PettyCash;
use Illuminate\Http\Request;
use Carbon\Carbon;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Support\Facades\Mail;
use App\Mail\PettyCashReportMail;
use App\Models\EmpresaConfig;

class PettyCashController extends Controller
{
    public function index()
    {
        if (!auth()->user()->hasPermission('caja.view')) {
            abort(403);
        }

         $cash = PettyCash::where('status', 'open')->first();
        return view('caja.index', compact('cash'));
    }

    public function open(Request $request)
    {
        if (!auth()->user()->hasPermission('caja.open')) {
            abort(403);
        }

        $request->validate([
            'amount' => 'required|numeric|min:1'
        ]);

        // No permitir dos cajas abiertas
        if (PettyCash::where('status', 'open')->exists()) {
            return back()->with('error', 'Ya existe una caja abierta');
        }

        $start = Carbon::now()->startOfWeek();
        $end   = Carbon::now()->endOfWeek();

        PettyCash::create([
            'initial_balance' => $request->amount,
            'current_balance' => $request->amount,
            'opened_by'       => auth()->id(),
            'status'          => 'open',
            'period_start'    => $start,
            'period_end'      => $end,
        ]);

        return redirect()->route('caja.index')
            ->with('success', 'Caja semanal abierta correctamente');
    }

    public function storeMovement(Request $request)
    {
        if (!auth()->user()->hasPermission('caja.move')) {
            abort(403);
        }

        $request->validate([
            'movement_category' => 'required|in:income,expense,advance',
            'amount' => 'required|numeric|min:1',
            'concept' => 'required|string|max:255',
            'responsible' => $request->movement_category !== 'income'
                ? 'required|string|max:255'
                : 'nullable',
        ]);

        $cash = PettyCash::where('status', 'open')->firstOrFail();
        
        // Obtener saldo actual
        $saldoActual = $cash->current_balance;

        // No permitir gastar más de lo disponible
        if ($request->movement_category !== 'income' && $request->amount > $saldoActual) {
                return back()->with('error', 'No hay suficiente dinero en caja chica.');
            }

        // Crear movimiento
        $movement = $cash->movements()->create([
            'type' => $request->movement_category === 'income' ? 'income' : 'expense',
            'movement_category' => $request->movement_category,
            'amount' => $request->amount,
            'concept' => $request->concept,
            'responsible' => $request->responsible,
            'status' => $request->movement_category === 'advance' ? 'pending' : null,
            'user_id' => auth()->id(),
        ]);

        // Recalcular saldo 
        $cash->recalculateBalance();

        return back()->with('success', 'Movimiento registrado correctamente');
    }

    public function close()
    {
        if (!auth()->user()->hasPermission('caja.close')) {
            abort(403);
        }

        $cash = PettyCash::where('status', 'open')->first();

        if (!$cash) {
            return back()->with('error', 'No hay caja abierta');
        }
        
        $cash->update([
            'status'   => 'closed',
            'closed_at' => now(),
        ]);

        return redirect()->route('caja.index')
            ->with('success', 'Caja semanal cerrada correctamente');
    }

    public function history()
    {
        if (!auth()->user()->hasPermission('caja.history')) {
            abort(403);
        }

        $cajas = PettyCash::where('status', 'closed')
            ->orderByDesc('period_start')
            ->paginate(10);

        return view('caja.history', compact('cajas'));
    }

    public function generateReport()
    {
            if (!auth()->user()->hasPermission('caja.report')) {
                abort(403);
            }

        $cash = PettyCash::where('status','open')->first();

        if(!$cash){
            return back()->with('error','No hay caja chica abierta.');
        }
        
        $movements = $cash->movements()->orderBy('created_at')->get();

        $empresa = EmpresaConfig::first();

        $pdf = Pdf::loadView('reportes.petty_cash_report', [
            'cash'=>$cash,
            'movements'=>$movements,
            'empresa'=>$empresa
        ]);

        $inicio = $cash->period_start->format('Y-m-d');
        $fin = $cash->period_end->format('Y-m-d');

        return $pdf->download("reporte_caja_chica_{$inicio}_a_{$fin}.pdf");
    }

    public function sendReport()
    {
            if (!auth()->user()->hasPermission('caja.report')) {
            abort(403);
        }

        Mail::to(env('REPORT_EMAIL'))->send(new PettyCashReportMail());

        return back()->with('success', 'Reporte enviado correctamente');
    }

}
