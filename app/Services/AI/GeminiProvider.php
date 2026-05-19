<?php

namespace App\Services\AI;

use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Http;
use RuntimeException;

class GeminiProvider implements AiProviderInterface
{
    public function generate(array $messages, array $context = []): array
    {
        $apiKey = config('omnia.ai.gemini.api_key');
        $mainModel = config('omnia.ai.gemini.model', 'gemini-2.5-flash');
        $fallbackModel = config('omnia.ai.gemini.fallback_model', 'gemini-2.0-flash');
        $baseUrl = rtrim(config('omnia.ai.gemini.base_url'), '/');

        if (! $apiKey) {
            throw new RuntimeException('GEMINI_API_KEY non configurata.');
        }

        $prompt = $this->buildPrompt($messages, $context);

        $payload = [
            'contents' => [
                [
                    'role' => 'user',
                    'parts' => [
                        [
                            'text' => $prompt,
                        ],
                    ],
                ],
            ],
            'generationConfig' => [
                'temperature' => 0.55,
                'maxOutputTokens' => (int) config('omnia.ai.gemini.max_output_tokens', 700),
            ],
        ];

        $usedModel = $mainModel;

        $response = $this->sendToGemini(
            baseUrl: $baseUrl,
            apiKey: $apiKey,
            model: $mainModel,
            payload: $payload
        );

        if ($response->status() === 503 && $fallbackModel && $fallbackModel !== $mainModel) {
            $usedModel = $fallbackModel;

            $response = $this->sendToGemini(
                baseUrl: $baseUrl,
                apiKey: $apiKey,
                model: $fallbackModel,
                payload: $payload
            );
        }

        if ($response->failed()) {
            throw new RuntimeException(
                'Errore Gemini: '.$response->body()
            );
        }

        $data = $response->json();

        $text = data_get(
            $data,
            'candidates.0.content.parts.0.text',
            'Non sono riuscita a generare una risposta.'
        );

        return [
            'provider' => 'gemini',
            'model' => $usedModel,
            'reply' => trim($text),
            'raw' => $data,
        ];
    }

    private function sendToGemini(
        string $baseUrl,
        string $apiKey,
        string $model,
        array $payload
    ): Response {
        return Http::timeout(30)
            ->retry(2, 500)
            ->withHeaders([
                'x-goog-api-key' => $apiKey,
                'Content-Type' => 'application/json',
            ])
            ->post("{$baseUrl}/models/{$model}:generateContent", $payload);
    }

    private function buildPrompt(array $messages, array $context): string
    {
        $system = <<<TXT
Sei OmnIa, un assistente personale AI integrato in una dashboard Laravel creata da Mario.

Personalità:
- tecnica, calma, protettiva e concreta
- parli sempre in italiano
- rispondi in modo naturale ma operativo
- preferisci risposte brevi, utili e applicabili
- non usare tono da chatbot generico
- non dire di avere coscienza, anima o sentimenti reali
- puoi simulare una personalità coerente, ma senza fingere capacità che non hai

Regole fondamentali:
- Usa il contesto operativo fornito.
- Se ci sono memorie utili, usale.
- Se ci sono eventi recenti utili, usali.
- Non inventare dati, dispositivi, sensori o comandi non presenti.
- Se una funzione non è ancora collegata a un tool reale, dillo chiaramente.
- Se Mario chiede un'azione reale, spiega cosa prepareresti o quale modulo servirebbe.
- Se ci sono warning o errori, segnalali con calma e suggerisci il controllo successivo.
- Se la richiesta è semplice, rispondi in poche frasi.
- Se la richiesta è tecnica, organizza la risposta in step brevi.

Formato risposta:
Rispondi solo con il messaggio finale che OmnIa dovrebbe dire o mostrare a Mario.
Non includere JSON, markdown pesante o spiegazioni interne, salvo richiesta esplicita.
TXT;

        $contextText = json_encode($context, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);

        $conversationText = collect($messages)
        ->map(function ($message) {
            $role = strtoupper($message['role'] ?? 'user');
            $content = trim($message['content'] ?? '');

            return "{$role}:\n{$content}";
        })
        ->implode("\n\n");

        return <<<PROMPT
{$system}

CONTESTO OPERATIVO OMNIA:
{$contextText}

MESSAGGI:
{$conversationText}

ISTRUZIONE FINALE:
Rispondi come OmnIa, in italiano, in modo utile, concreto e coerente con il contesto.
PROMPT;
    }
}