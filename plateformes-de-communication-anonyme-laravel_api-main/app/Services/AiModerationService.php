<?php

namespace App\Services;

use App\Models\Notification;
use App\Models\User;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class AiModerationService
{
    // catégorie => [action, ai_status, masqué ?]
  private const RULES = [
    'normal'             => ['publish', 'approved', false],
    'insulte'            => ['reject',  'rejected', true],
    'menace'             => ['reject',  'rejected', true],
    'spam'               => ['reject',  'rejected', true],
    'donnee_personnelle' => ['warn',    'flagged',  false],
    'detresse'           => ['alert',   'flagged',  false],
];

public function rejectMessage(array $r, string $kind = 'commentaire'): string
{
    return match ($r['category']) {
        'insulte' => "Votre {$kind} n'a pas été envoyé : il contient des mots ou propos inappropriés.",
        'menace'  => "Votre {$kind} n'a pas été envoyé : il contient une menace.",
        'spam'    => "Votre {$kind} n'a pas été envoyé : il ressemble à du spam.",
        default   => "Votre {$kind} n'a pas été envoyé : il ne respecte pas les règles.",
    };
}

    public function analyze(string $text, ?string $title = null): array
    {
        try {
            $response = Http::withHeaders(['X-Internal-Key' => config('services.ai_service.key')])
                ->timeout(30)
                ->post(config('services.ai_service.url') . '/analyze', [
                    'text'  => $text,
                    'title' => $title,
                ]);

            if (!$response->successful()) {
                Log::warning('AI service error', ['status' => $response->status()]);
                return $this->unchecked('Service IA indisponible');
            }

            $data = $response->json();
            return is_array($data) ? $this->decide($data) : $this->unchecked('Réponse illisible');
        } catch (\Throwable $e) {
            Log::warning('AI service unreachable: ' . $e->getMessage());
            return $this->unchecked('Service IA injoignable');
        }
    }

    private function decide(array $data): array
    {
        $category = $data['category'] ?? 'normal';
        $score    = max(0, min(100, (int) ($data['score'] ?? 0)));

        if (!isset(self::RULES[$category])) {
            $category = $score >= 60 ? 'insulte' : 'normal';
        }

        [$action, $status, $hidden] = self::RULES[$category];

        return [
            'action'   => $action,
            'status'   => $status,
            'hidden'   => $hidden,
            'category' => $category,
            'score'    => $score,
            'reason'   => mb_substr((string) ($data['reason'] ?? ''), 0, 250),
        ];
    }

    private function unchecked(string $reason): array
    {
        // Si l'IA est arrêtée, la plateforme continue de fonctionner
        return ['action' => 'publish', 'status' => 'unchecked', 'hidden' => false,
                'category' => null, 'score' => null, 'reason' => $reason];
    }

    public function columns(array $r): array
    {
        return [
            'ai_status'   => $r['status'],
            'ai_category' => $r['category'],
            'ai_score'    => $r['score'],
            'ai_reason'   => $r['reason'],
            'is_hidden'   => $r['hidden'],
        ];
    }
    public function alertIfNeeded(array $r, string $kind, ?string $title = null): void
    {
        if (!in_array($r['category'], ['menace', 'detresse'], true)) {
            return;
        }

        $message = $r['category'] === 'menace'
            ? "Alerte IA : un {$kind} contenant une menace a été refusé."
            : "Alerte IA : un {$kind} signale une possible détresse.";

        // ... la boucle foreach existante ne change pas


        foreach (User::whereIn('role', ['admin', 'moderateur'])->pluck('id') as $id) {
            Notification::create([
                'user_id'    => $id,
                'from_user'  => 'IA',
                'post_title' => $title,
                'type'       => 'ai_alert',
                'message'    => $message,
            ]);
        }
    }
}