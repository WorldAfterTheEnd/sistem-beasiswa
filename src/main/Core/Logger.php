<?php
declare(strict_types=1);

namespace App\Core;

final class Logger
{
    private string $traceId;

    public function __construct(?string $traceId = null, private ?string $file = null)
    {
        $this->traceId = $traceId ?: bin2hex(random_bytes(16));
    }

    public function traceId(): string
    {
        return $this->traceId;
    }

    public function info(string $message, array $context = []): void
    {
        $this->write('info', $message, $context);
    }

    public function warn(string $message, array $context = []): void
    {
        $this->write('warn', $message, $context);
    }

    public function error(string $message, array $context = []): void
    {
        $this->write('error', $message, $context);
    }

    private function write(string $level, string $message, array $context): void
    {
        $safeContext = $this->sanitize($context);
        $record = [
            'timestamp' => gmdate('c'),
            'level' => $level,
            'message' => $message,
            'trace_id' => $this->traceId,
            'context' => $safeContext,
        ];
        $line = json_encode($record, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE);
        if ($line === false) {
            return;
        }
        if ($this->file !== null) {
            file_put_contents($this->file, $line . PHP_EOL, FILE_APPEND | LOCK_EX);
            return;
        }
        error_log($line);
    }

    private function sanitize(array $context): array
    {
        $result = [];
        foreach ($context as $key => $value) {
            if (preg_match('/password|token|secret|credential|authorization|cookie|\\.env|db_pass/i', (string) $key)) {
                $result[$key] = '[REDACTED]';
            } elseif (is_array($value)) {
                $result[$key] = $this->sanitize($value);
            } elseif (is_scalar($value) || $value === null) {
                $result[$key] = $value;
            } else {
                $result[$key] = get_debug_type($value);
            }
        }
        return $result;
    }
}
