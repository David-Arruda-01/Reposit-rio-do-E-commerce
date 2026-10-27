<?php

namespace App\Services;

use Illuminate\Pagination\LengthAwarePaginator;

class AdminLogReader
{
    private const MAX_ENTRIES = 5000;

    public function __construct(private readonly ?string $logDirectory = null) {}

    public function paginate(array $filters): LengthAwarePaginator
    {
        $entries = $this->entries($filters);
        $page = max(1, (int) ($filters['page'] ?? 1));
        $perPage = 50;

        return new LengthAwarePaginator(
            array_slice($entries, ($page - 1) * $perPage, $perPage),
            count($entries),
            $perPage,
            $page,
            ['path' => request()->url(), 'query' => request()->query()]
        );
    }

    public function recentErrors(int $limit = 8): array
    {
        return array_slice($this->entries(['level' => 'ERROR']), 0, $limit);
    }

    private function entries(array $filters): array
    {
        $directory = $this->logDirectory ?? storage_path('logs');
        $files = glob($directory . DIRECTORY_SEPARATOR . 'laravel*.log') ?: [];
        sort($files);
        $entries = [];
        $level = strtoupper((string) ($filters['level'] ?? ''));

        foreach ($files as $file) {
            $stream = new \SplFileObject($file, 'r');

            while (! $stream->eof()) {
                $line = $stream->fgets();

                if (! preg_match('/^\[(?<timestamp>\d{4}-\d{2}-\d{2} [^\]]+)\]\s+[^\s.]+\.(?<level>DEBUG|INFO|NOTICE|WARNING|ERROR|CRITICAL|ALERT|EMERGENCY):\s*(?<message>.*)$/i', $line, $matches)) {
                    continue;
                }

                $entryLevel = strtoupper($matches['level']);
                $date = substr($matches['timestamp'], 0, 10);

                if ($level !== '' && $entryLevel !== $level) {
                    continue;
                }

                if (! empty($filters['from']) && $date < $filters['from']) {
                    continue;
                }

                if (! empty($filters['to']) && $date > $filters['to']) {
                    continue;
                }

                $message = preg_replace('/\s+\{.*$/s', '', trim($matches['message'])) ?? '';
                $entries[] = [
                    'timestamp' => $matches['timestamp'],
                    'level' => $entryLevel,
                    'message' => $this->redact($message),
                ];

                if (count($entries) > self::MAX_ENTRIES) {
                    array_shift($entries);
                }
            }
        }

        return array_reverse($entries);
    }

    private function redact(string $message): string
    {
        $message = preg_replace('/([?&](?:phone|email|token|access_token|api_key|authorization)=)[^&\s]+/i', '$1[redigido]', $message) ?? $message;
        $message = preg_replace('/\b(?:password|secret|token|api[_-]?key|access[_-]?token|authorization)\b\s*[:=]\s*["\']?[^"\'\s,}]+/i', '[dado sensível redigido]', $message) ?? $message;
        $message = preg_replace('/\b[A-Z0-9._%+-]+@[A-Z0-9.-]+\.[A-Z]{2,}\b/i', '[e-mail redigido]', $message) ?? $message;
        $message = preg_replace('/\b\d{3}\.?\d{3}\.?\d{3}-?\d{2}\b/', '[CPF redigido]', $message) ?? $message;
        $message = preg_replace('/(?<!\d)(?:\+?55\s*)?\(?\d{2}\)?[\s.-]*\d{4,5}[\s.-]*\d{4}(?!\d)/', '[telefone redigido]', $message) ?? $message;

        return mb_substr($message, 0, 600);
    }
}
