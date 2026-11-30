<?php

namespace App\Services;

class LexTrackKnowledgeBaseService
{
    /**
     * Return the first configured, readable regular file without modifying it.
     * An explicitly configured path is authoritative; the fallback paths are
     * used only when no environment override was supplied.
     */
    public function path(): ?string
    {
        $configuredPath = $this->configuredPath();
        $paths = $configuredPath !== null
            ? [$configuredPath]
            : [
                (string) config('chatbot.knowledge_base_local_path', storage_path('app/ai-knowledge/lextrack-guide.md')),
                (string) config('chatbot.knowledge_base_render_secret_path', '/etc/secrets/lextrack-guide.md'),
            ];

        foreach (array_values(array_unique($paths)) as $path) {
            if (is_file($path) && is_readable($path)) {
                return $path;
            }
        }

        return null;
    }

    public function approvedContent(): ?string
    {
        $path = $this->path();

        if ($path === null) {
            return null;
        }

        // Suppress filesystem warnings so a missing, unreadable, or
        // disappearing Secret File becomes a controlled unavailable state.
        $knowledge = @file_get_contents($path);

        if (! is_string($knowledge)
            || preg_match('/^Status:\s*APPROVED\b/im', $knowledge) !== 1) {
            return null;
        }

        return $knowledge;
    }

    private function configuredPath(): ?string
    {
        $path = config('chatbot.knowledge_base_path');

        if (! is_string($path) || trim($path) === '') {
            return null;
        }

        return trim($path);
    }
}
