
@extends('layouts.principal')

@section('content')

<div class="min-h-screen bg-mesh py-12 px-6 relative overflow-hidden">
    <div class="max-w-5xl mx-auto relative z-10">

        {{-- ENCABEZADO --}}
        <header class="mb-8">
            <span class="px-3 py-1 rounded-full bg-indigo-500/10 border border-indigo-500/20 text-indigo-400 text-[10px] font-black uppercase tracking-[0.2em] mb-3 inline-block">
                Gestión de Planillas
            </span>

            <h1 class="text-4xl font-black text-white tracking-tighter">
                Reportes de Planillas
            </h1>

            <p class="text-slate-400 text-sm mt-2">
                Consulta y genera reportes de pago por período.
            </p>
        </header>

        {{-- SELECCIÓN DEL REPORTE --}}
        <div class="bg-white/5 backdrop-blur-2xl border border-white/10 rounded-[2rem] p-6 md:p-8 shadow-2xl">

            <div class="mb-6 pb-4 border-b border-white/5">
                <h2 class="text-lg font-bold text-white">
                    Parámetros del reporte
                </h2>
                <p class="text-xs text-slate-400 mt-1">
                    Selecciona el año, mes y período que deseas consultar.
                </p>
            </div>

            <form method="GET" action="{{ route('planillas.reportes') }}">

                <div class="grid grid-cols-1 md:grid-cols-3 gap-6">

                    {{-- AÑO --}}
                    <div>
                        <label class="block text-xs font-black uppercase tracking-wider text-slate-400 mb-2">
                            Año
                        </label>

                        <select name="anio"
                            class="w-full bg-slate-950/60 border border-white/10 p-3.5 rounded-xl text-white outline-none focus:border-indigo-500">
                           @for($a = now()->year; $a >= now()->year - 1; $a--)
                                <option value="{{ $a }}" class="bg-slate-900"
                                    {{ $a == $anio ? 'selected' : '' }}>
                                    {{ $a }}
                                </option>
                            @endfor
                        </select>
                    </div>

                    {{-- MES --}}
                    <div>
                        <label class="block text-xs font-black uppercase tracking-wider text-slate-400 mb-2">
                            Mes
                        </label>

                        <select name="mes"
                            class="w-full bg-slate-950/60 border border-white/10 p-3.5 rounded-xl text-white outline-none focus:border-indigo-500">

                            @foreach([
                                1 => 'Enero',
                                2 => 'Febrero',
                                3 => 'Marzo',
                                4 => 'Abril',
                                5 => 'Mayo',
                                6 => 'Junio',
                                7 => 'Julio',
                                8 => 'Agosto',
                                9 => 'Septiembre',
                                10 => 'Octubre',
                                11 => 'Noviembre',
                                12 => 'Diciembre'
                            ] as $numero => $nombre)
                               <option value="{{ $numero }}" class="bg-slate-900"
                                    {{ $numero == $mes ? 'selected' : '' }}>
                                    {{ $nombre }}
                               </option>
                            @endforeach

                        </select>
                    </div>

                    {{-- PERÍODO --}}
                    <div>
                        <label class="block text-xs font-black uppercase tracking-wider text-slate-400 mb-2">
                            Período
                        </label>

                        <select name="periodo"
                            class="w-full bg-slate-950/60 border border-white/10 p-3.5 rounded-xl text-white outline-none focus:border-indigo-500">

                            <option value="mensual" class="bg-slate-900"
                                {{ $periodo == 'mensual' ? 'selected' : '' }}>
                                Mensual
                            </option>

                            <option value="primera_quincena" class="bg-slate-900"
                                {{ $periodo == 'primera_quincena' ? 'selected' : '' }}>
                                Primera quincena
                            </option>

                            <option value="segunda_quincena" class="bg-slate-900"
                                {{ $periodo == 'segunda_quincena' ? 'selected' : '' }}>
                                Segunda quincena
                            </option>

                        </select>
                    </div>

                </div>

                {{-- BOTÓN --}}
                <div class="flex justify-end mt-8">
                    <button type="submit"
                        class="w-full md:w-auto bg-gradient-to-r from-indigo-600 to-fuchsia-600 hover:from-indigo-500 hover:to-fuchsia-500 text-white font-bold px-10 py-4 rounded-2xl shadow-xl transition-all uppercase tracking-wider text-xs">
                        Consultar reporte
                    </button>
                </div>

            </form>

            {{-- ESTADO DEL REPORTE --}}
            <div class="mt-8 pt-6 border-t border-white/5">

                <h3 class="text-sm font-black uppercase tracking-wider text-slate-300 mb-4">
                    Estado de la consulta
                </h3>

                @if($periodo === 'mensual')

                    @if($reporteDisponible)
                        <div class="rounded-xl border border-emerald-500/20 bg-emerald-500/10 p-5">
                            <p class="text-emerald-400 font-bold">
                                Reporte mensual disponible
                            </p>
                            <p class="text-sm text-slate-300 mt-1">
                                Ambas quincenas están cerradas y pueden consolidarse.
                            </p>
                        </div>

                    @elseif(!$primeraPlanilla || !$segundaPlanilla)
                        <div class="rounded-xl border border-amber-500/20 bg-amber-500/10 p-5">
                            <p class="text-amber-400 font-bold">
                                Período mensual incompleto
                            </p>
                            <p class="text-sm text-slate-300 mt-1">
                                No se encontraron las dos quincenas correspondientes a este mes.
                            </p>
                        </div>

                    @else
                        <div class="rounded-xl border border-amber-500/20 bg-amber-500/10 p-5">
                            <p class="text-amber-400 font-bold">
                                Pendiente de cierre
                            </p>
                            <p class="text-sm text-slate-300 mt-1">
                                Una o ambas quincenas todavía están abiertas.
                            </p>
                        </div>
                    @endif

                @else

                    @php
                        $planillaSeleccionada = $periodo === 'primera_quincena'
                            ? $primeraPlanilla
                            : $segundaPlanilla;
                    @endphp

                    @if(!$planillaSeleccionada)
                        <div class="rounded-xl border border-amber-500/20 bg-amber-500/10 p-5">
                            <p class="text-amber-400 font-bold">
                                Planilla no encontrada
                            </p>
                            <p class="text-sm text-slate-300 mt-1">
                                No existe una planilla para la quincena seleccionada.
                            </p>
                        </div>

                    @elseif($planillaSeleccionada->estado !== 'cerrada')
                        <div class="rounded-xl border border-amber-500/20 bg-amber-500/10 p-5">
                            <p class="text-amber-400 font-bold">
                                Pendiente de cierre
                            </p>
                            <p class="text-sm text-slate-300 mt-1">
                                La planilla seleccionada todavía está abierta.
                            </p>
                        </div>

                    @else
                        <div class="rounded-xl border border-emerald-500/20 bg-emerald-500/10 p-5">
                            <p class="text-emerald-400 font-bold">
                                Reporte disponible
                            </p>
                            <p class="text-sm text-slate-300 mt-1">
                                La planilla seleccionada está cerrada y puede generar su reporte.
                            </p>
                        </div>
                    @endif

                @endif

            </div>

            <div class="flex justify-end mt-8">
                @if($reporteDisponible)
                    <a href="{{ route('planillas.reportes.pdf', [
                        'anio' => $anio,
                        'mes' => $mes,
                        'periodo' => $periodo
                    ]) }}"
                    class="inline-flex items-center px-4 py-2 bg-blue-600 text-white rounded-lg hover:bg-blue-700">
                        Descargar PDF
                    </a>
                @endif
            </div>
        </div>

    </div>
</div>

@endsection
