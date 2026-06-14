@extends('layouts.protaper')
@section('title', 'Fase 2 — DISC')
@push('styles')
<style>
    .disc-bloque { background:#fff; border-radius:10px; padding:1.5rem; margin-bottom:1rem; box-shadow:0 1px 6px rgba(0,0,0,.05); }
    .disc-bloque.completado { border-left:4px solid #FFE000; }
    .disc-palabras { display:grid; gap:.5rem; margin-top:1rem; }
    .disc-palabra-row { display:flex; align-items:center; gap:1rem; padding:.5rem .75rem; border:1px solid #e5e7eb; border-radius:6px; }
    .disc-selector { display:flex; gap:.5rem; }
    .disc-selector label { cursor:pointer; }
    .disc-selector input { display:none; }
    .disc-selector span {
        display:inline-block; width:32px; height:32px; border-radius:50%;
        border:2px solid #ddd; line-height:28px; text-align:center;
        font-weight:700; font-size:.85rem; transition:all .12s;
    }
    .disc-selector input[value="+"] + span { border-color:#16a34a; color:#16a34a; }
    .disc-selector input[value="+"] + span:hover { background:#16a34a; color:#fff; }
    .disc-selector input[value="-"] + span { border-color:#dc2626; color:#dc2626; }
    .disc-selector input[value="-"] + span:hover { background:#dc2626; color:#fff; }
    .disc-selector input:checked[value="+"] + span { background:#16a34a; color:#fff; }
    .disc-selector input:checked[value="-"] + span { background:#dc2626; color:#fff; }
    .progreso-bar { height:8px; background:#e5e7eb; border-radius:4px; overflow:hidden; margin-bottom:1.5rem; }
    .progreso-fill { height:100%; background:#FFE000; transition:width .3s; }
</style>
@endpush
@section('content')
<div x-data="discForm()" x-init="init()">
    <!-- Header -->
    <div class="pt-card" style="margin-bottom:1.5rem;">
        <div class="pt-badge pt-badge-black">Fase 2 de 3</div>
        <h1 style="margin:.5rem 0 .25rem; font-size:1.4rem; font-weight:900;">Perfil de Comportamiento</h1>
        <p style="color:#666; font-size:.9rem; margin-bottom:.75rem;">
            Para cada grupo de 4 palabras, selecciona la que <strong style="color:#16a34a;">más</strong> (+) te describe y la que <strong style="color:#dc2626;">menos</strong> (-) te describe.
        </p>
        <div class="progreso-bar">
            <div class="progreso-fill" :style="'width:' + progreso + '%'"></div>
        </div>
        <p style="font-size:.8rem; color:#888;" x-text="bloqueCompletados + ' de {{ $bloques->count() }} bloques completados'"></p>
    </div>

    <form method="POST" action="{{ route('evaluacion.fase2.submit') }}" id="form-disc">
        @csrf

        @foreach($bloques as $bloque)
        <div class="disc-bloque" :class="{ 'completado': bloques[{{ $bloque->id }}]?.completo }"
             x-data="{ bloque_id: {{ $bloque->id }} }">
            <div style="display:flex; justify-content:space-between; align-items:center;">
                <strong style="font-size:.9rem; color:#888;">Bloque {{ $loop->iteration }}</strong>
                <span x-show="bloques[{{ $bloque->id }}]?.completo" class="pt-badge pt-badge-yellow">✓</span>
            </div>
            <div class="disc-palabras">
                @foreach($bloque->palabras as $palabra)
                <div class="disc-palabra-row">
                    <div class="disc-selector">
                        <!-- + -->
                        <label>
                            <input type="radio" name="bloques[{{ $loop->parent->index }}][mas_{{ $bloque->id }}]"
                                   value="{{ $palabra->id }}"
                                   @change="setMas({{ $bloque->id }}, {{ $palabra->id }})">
                            <span>+</span>
                        </label>
                        <!-- - -->
                        <label>
                            <input type="radio" name="bloques[{{ $loop->parent->index }}][menos_{{ $bloque->id }}]"
                                   value="{{ $palabra->id }}"
                                   @change="setMenos({{ $bloque->id }}, {{ $palabra->id }})">
                            <span>-</span>
                        </label>
                    </div>
                    <span style="font-weight:500;">{{ $palabra->palabra }}</span>
                </div>
                @endforeach
            </div>
            <!-- hidden fields for structured submission -->
            <input type="hidden" :name="'bloques[{{ $loop->index }}][bloque_id]'" value="{{ $bloque->id }}">
            <input type="hidden" :name="'bloques[{{ $loop->index }}][mas_id]'" :value="bloques[{{ $bloque->id }}]?.mas_id ?? ''">
            <input type="hidden" :name="'bloques[{{ $loop->index }}][menos_id]'" :value="bloques[{{ $bloque->id }}]?.menos_id ?? ''">
        </div>
        @endforeach

        <div style="text-align:center; margin-top:1.5rem;">
            <button type="submit" class="pt-btn-primary" style="font-size:1rem; padding:.8rem 2rem;"
                    :disabled="bloqueCompletados < {{ $bloques->count() }}"
                    :style="bloqueCompletados < {{ $bloques->count() }} ? 'opacity:.4;cursor:not-allowed' : ''">
                Continuar →
            </button>
            <p x-show="bloqueCompletados < {{ $bloques->count() }}" style="color:#888; font-size:.8rem; margin-top:.5rem;">
                Completa todos los bloques para continuar
            </p>
        </div>
    </form>
</div>
@endsection
@push('scripts')
<script>
function discForm() {
    return {
        bloques: {},
        get bloqueCompletados() {
            return Object.values(this.bloques).filter(b => b.completo).length;
        },
        get progreso() {
            return Math.round((this.bloqueCompletados / {{ $bloques->count() }}) * 100);
        },
        init() {},
        setMas(bloqueId, palabraId) {
            if (!this.bloques[bloqueId]) this.bloques[bloqueId] = {};
            // no se puede elegir la misma para + y -
            if (this.bloques[bloqueId].menos_id === palabraId) {
                this.bloques[bloqueId].menos_id = null;
            }
            this.bloques[bloqueId].mas_id = palabraId;
            this.checkCompleto(bloqueId);
        },
        setMenos(bloqueId, palabraId) {
            if (!this.bloques[bloqueId]) this.bloques[bloqueId] = {};
            if (this.bloques[bloqueId].mas_id === palabraId) {
                this.bloques[bloqueId].mas_id = null;
            }
            this.bloques[bloqueId].menos_id = palabraId;
            this.checkCompleto(bloqueId);
        },
        checkCompleto(bloqueId) {
            const b = this.bloques[bloqueId];
            this.bloques[bloqueId].completo = !!(b.mas_id && b.menos_id && b.mas_id !== b.menos_id);
            this.bloques = { ...this.bloques }; // trigger reactivity
        },
    }
}
</script>
@endpush
