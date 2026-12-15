<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;
use RuntimeException;

class AiTextService
{
    /**
     * Draft a mail subject + HTML body from a short German prompt.
     *
     * @return array{subject:string,body:string}
     */
    public function draftMail(string $prompt, string $tone = 'freundlich', ?string $context = null): array
    {
        $apiKey = config('services.openai.api_key');
        if (empty($apiKey)) {
            throw new RuntimeException('OPENAI_API_KEY ist nicht gesetzt. Bitte in der .env hinterlegen.');
        }

        $club = \App\Support\Branding::clubName();

        $system = <<<TXT
Du schreibst E-Mails im Namen des Vereins „{$club}“.
Antwort NUR als JSON-Objekt mit den Keys "subject" und "body".
- subject: kurzer Betreff auf Deutsch
- body: HTML-Absätze (<p>...</p>), höflich, klar, ohne Anrede-Platzhalter außer "Sehr geehrte Damen und Herren,"
Keine Markdown-Codeblöcke, kein zusätzlicher Text außerhalb des JSON.
TXT;

        $user = "Ton: {$tone}\n\nAuftrag:\n{$prompt}";
        if (!empty($context)) {
            $user .= "\n\nZusätzlicher Kontext:\n{$context}";
        }

        $baseUrl = rtrim((string) config('services.openai.base_url'), '/');
        $model = (string) config('services.openai.model', 'gpt-4o-mini');

        $response = Http::withToken($apiKey)
            ->timeout(45)
            ->acceptJson()
            ->post($baseUrl.'/chat/completions', [
                'model' => $model,
                'temperature' => 0.4,
                'response_format' => ['type' => 'json_object'],
                'messages' => [
                    ['role' => 'system', 'content' => $system],
                    ['role' => 'user', 'content' => $user],
                ],
            ]);

        if (!$response->successful()) {
            throw new RuntimeException('OpenAI-Anfrage fehlgeschlagen: HTTP '.$response->status().' – '.$response->body());
        }

        $content = data_get($response->json(), 'choices.0.message.content');
        if (!is_string($content) || $content === '') {
            throw new RuntimeException('Leere Antwort von OpenAI.');
        }

        $decoded = json_decode($content, true);
        if (!is_array($decoded) || empty($decoded['subject']) || empty($decoded['body'])) {
            throw new RuntimeException('Ungültiges JSON von OpenAI.');
        }

        return [
            'subject' => trim((string) $decoded['subject']),
            'body' => trim((string) $decoded['body']),
        ];
    }

    public function isConfigured(): bool
    {
        return !empty(config('services.openai.api_key'));
    }
}
