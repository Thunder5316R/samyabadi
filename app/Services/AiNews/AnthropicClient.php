<?php

namespace App\Services\AiNews;

use Illuminate\Support\Facades\Http;
use RuntimeException;
use Throwable;

/** Minimal server-side client for the Anthropic Messages API. The key is read from config and never returned or logged. */
class AnthropicClient
{
    private const BASE = 'https://api.anthropic.com/v1';

    public function configured(): bool
    {
        return config('samyabadi.ai.provider') === 'anthropic' && strlen((string) config('samyabadi.ai.anthropic_key')) > 20;
    }

    public function model(): string
    {
        return (string) config('samyabadi.ai.model');
    }

    /** @return array{ok: bool, message: string, models: string[]} — free call, no tokens used */
    public function check(): array
    {
        if (! $this->configured()) {
            return ['ok' => false, 'message' => 'AI_PROVIDER=anthropic and ANTHROPIC_API_KEY are not set in .env', 'models' => []];
        }
        try {
            $res = $this->http(20)->get(self::BASE.'/models', ['limit' => 50]);
        } catch (Throwable $e) {
            return ['ok' => false, 'message' => 'Connection failed: '.mb_substr($e->getMessage(), 0, 150), 'models' => []];
        }
        if (! $res->successful()) {
            return ['ok' => false, 'message' => 'HTTP '.$res->status().': '.mb_substr((string) $res->json('error.message', 'no details'), 0, 200), 'models' => []];
        }
        $ids = array_column((array) $res->json('data'), 'id');
        $has = in_array($this->model(), $ids, true);

        return ['ok' => $has, 'message' => $has ? 'Key works; model '.$this->model().' is available' : 'Key works, but model "'.$this->model().'" is not in your account. Set AI_MODEL to one of the listed models.', 'models' => $ids];
    }

    /**
     * Calls the model and forces it to answer through one tool, so the result is structured JSON.
     *
     * @return array{input: array, input_tokens: int, output_tokens: int, model: string}
     */
    public function structured(string $system, string $user, array $tool, int $maxTokens = 6000): array
    {
        if (! $this->configured()) {
            throw new RuntimeException('AI is not configured');
        }
        $res = $this->http(170)->post(self::BASE.'/messages', [
            'model' => $this->model(),
            'max_tokens' => $maxTokens,
            'system' => $system,
            'tools' => [$tool],
            // Newer models reject forced tool_choice ("tool"/"any"); "auto" plus a clear instruction works on all of them.
            'tool_choice' => ['type' => 'auto'],
            'messages' => [['role' => 'user', 'content' => $user]],
        ]);
        if (! $res->successful()) {
            throw new RuntimeException('AI request failed: HTTP '.$res->status().' '.mb_substr((string) $res->json('error.message', ''), 0, 200));
        }
        $content = collect((array) $res->json('content'));
        $block = $content->first(fn ($b) => ($b['type'] ?? '') === 'tool_use' && ($b['name'] ?? '') === $tool['name']);
        $input = is_array($block['input'] ?? null) ? $block['input'] : $this->jsonFromText($content->where('type', 'text')->pluck('text')->implode("\n"));
        if (! $input) {
            throw new RuntimeException('AI returned no structured answer (stop reason: '.$res->json('stop_reason').')');
        }

        return ['input' => $input, 'input_tokens' => (int) $res->json('usage.input_tokens'), 'output_tokens' => (int) $res->json('usage.output_tokens'), 'model' => (string) $res->json('model', $this->model())];
    }

    private function http(int $timeout)
    {
        return Http::timeout($timeout)->connectTimeout(10)->acceptJson()->withHeaders([
            'x-api-key' => (string) config('samyabadi.ai.anthropic_key'),
            'anthropic-version' => '2023-06-01',
        ]);
    }

    /** Fallback when the model answers in text: take the outermost JSON object. */
    private function jsonFromText(string $text): ?array
    {
        $start = strpos($text, '{');
        $end = strrpos($text, '}');
        if ($start === false || $end === false || $end <= $start) {
            return null;
        }
        $data = json_decode(substr($text, $start, $end - $start + 1), true);

        return is_array($data) ? $data : null;
    }
}
