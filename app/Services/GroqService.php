<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;

class GroqService
{
    public function recomendarPeliculas($estado, $plataforma)
    {
        $apiKey = env('GROQ_API_KEY');

        $prompt = "
        Recomienda un top 6 de películas según estos datos:

        Estado de ánimo: {$estado}
        Plataforma: {$plataforma}
        Elige automáticamente el género más adecuado según el estado de ánimo del usuario.

        Responde únicamente con un arreglo JSON válido.
        No incluyas texto adicional, no uses markdown, no uses ```json.

        Formato exacto:
        [
            {
                \"titulo\": \"Nombre de la película\",
                \"anio\": \"2020\",
                \"descripcion\": \"Breve justificación de por qué encaja con el estado de ánimo del usuario.\",
                \"genero\": \"Comedia\",
                \"mood\": \"divertido y relajante\",
                \"plataforma\": \"Netflix\"
            }
        ]
        ";

        $response = Http::withHeaders([
            'Authorization' => 'Bearer ' . $apiKey,
            'Content-Type' => 'application/json'
        ])->post('https://api.groq.com/openai/v1/chat/completions', [
            //'model' => 'llama-3.3-70b-versatile',
            'model' => 'openai/gpt-oss-120b',
            'messages' => [
                [
                    'role' => 'user',
                    'content' => $prompt
                ]
            ]
        ]);

        $resultado = $response->json();

        $texto = $resultado['choices'][0]['message']['content'] ?? '[]';

        $peliculas = json_decode($texto, true);

        if (!is_array($peliculas)) {
            return [];
        }

        $tmdb = new TmdbService();

        foreach ($peliculas as &$pelicula) {
            $pelicula['poster_url'] = $tmdb->obtenerPoster(
                $pelicula['titulo'] ?? '',
                $pelicula['anio'] ?? null
            );
        }

        return $peliculas;
    }
}