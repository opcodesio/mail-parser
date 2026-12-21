<?php

namespace Opcodes\MailParser;

class Utils
{
    public static function cleanUntilFirstHeader(string $content): string
    {
        $headerPatterns = [
            // Any valid header format
            '/^[\w-]+: \S/m'
        ];

        foreach ($headerPatterns as $pattern) {
            if (preg_match($pattern, $content, $matches, PREG_OFFSET_CAPTURE)) {
                $content = substr($content, $matches[0][1]);
                break;
            }
        }

        return $content;
    }

    public static function normaliseLineEndings(string $content, bool $useCrLfEndings = false): string
    {
        $content = str_replace("\r\n", "\n", $content);

        if ($useCrLfEndings) {
            $content = str_replace("\n", "\r\n", $content);
        }

        return $content;
    }

    public static function parseHeaders(array|string $lines): array
    {
        if (is_string($lines)) {
            $lines = explode("\r\n", $lines);
        }

        $currentHeader = null;
        $headers = [];

        foreach ($lines as $line) {
            // If line starts with whitespace, it's a continuation of the previous header
            if (preg_match('/^[ \t]/', $line)) {
                if ($currentHeader) {
                    $headers[$currentHeader] .= ' ' . trim($line);
                }
                continue;
            }

            // New header
            if (preg_match('/^([\w-]+):\s*(.*)$/', $line, $matches)) {
                $currentHeader = $matches[1];
                $headers[$currentHeader] = $matches[2];
            }
        }

        return $headers;
    }

    public static function decodeHeaders(array $headers): array
    {
        $decodedHeaders = [];

        foreach ($headers as $key => $value) {
            if (str_contains($value, '=?')) {
                $decodedHeaders[$key] = self::decodeHeader($value);
            } else {
                $decodedHeaders[$key] = $value;
            }
        }

        return $decodedHeaders;
    }

    public static function decodeHeader(string $header): string
    {
        return preg_replace_callback('/=\?([^?]+)\?([BQ])\?([^?]+)\?=/i', static function (array $match) {
            if (strtoupper($match[2]) === 'B') {
                return base64_decode($match[3]);
            }

            // Only literal underscores represent spaces in Q-encoded words.
            return quoted_printable_decode(str_replace('_', ' ', $match[3]));
        }, $header) ?? $header;
    }
}
