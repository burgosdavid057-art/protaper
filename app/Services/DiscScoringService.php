<?php

namespace App\Services;

use App\Models\SesionEvaluacion;

class DiscScoringService
{
    public function calcular(SesionEvaluacion $sesion): array
    {
        $respuestas = $sesion->discRespuestas()->with(['palabraMas', 'palabraMenos'])->get();

        $mas   = ['D' => 0, 'I' => 0, 'S' => 0, 'C' => 0];
        $menos = ['D' => 0, 'I' => 0, 'S' => 0, 'C' => 0];

        foreach ($respuestas as $r) {
            $ejeMas   = strtoupper($r->palabraMas->eje);
            $ejeMenos = strtoupper($r->palabraMenos->eje);
            if (isset($mas[$ejeMas]))   $mas[$ejeMas]++;
            if (isset($menos[$ejeMenos])) $menos[$ejeMenos]++;
        }

        // Perfil dominante: los ejes con puntuación + más alta
        $maxMas = max($mas);
        $dominantes = array_keys(array_filter($mas, fn($v) => $v === $maxMas));
        $perfil = implode('', $dominantes);

        return [
            'd_mas'  => $mas['D'],  'i_mas'  => $mas['I'],
            's_mas'  => $mas['S'],  'c_mas'  => $mas['C'],
            'd_menos' => $menos['D'], 'i_menos' => $menos['I'],
            's_menos' => $menos['S'], 'c_menos' => $menos['C'],
            'perfil_dominante' => $perfil,
        ];
    }
}
