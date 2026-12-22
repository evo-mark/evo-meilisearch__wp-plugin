<?php

namespace EvoMark\WpMeilisearch;

/**
 * Compares what's on the Meilisearch server with what's in WordPress
 */
class Status
{
    public static function get(): array
    {
        $mei = Meilisearch::getInstance();
        $response = $mei->get('indexes', ['limit' => 1]);
        $isConnected = !$response instanceof MeilisearchError;

        // Only some API keys are allowed to see the version
        $version = $isConnected ? $mei->get('version') : null;

        return [
            'connection' => [
                'ok' => $isConnected,
                'message' => $isConnected ? '' : $response->getMessage(),
                'version' => $version->pkgVersion ?? '',
            ],
            'indexes' => array_map(fn ($type) => [
                'type' => $type,
                'index' => IndexName::fromType($type),
                'documents' => $isConnected ? self::countDocuments(IndexName::fromType($type)) : null,
                'posts' => Visibility::count(Options::typesInIndex($type)),
                'sync' => IndexSync::summarise(IndexSync::get($type)),
            ], array_values(Options::indexableTypes())),
            // Posts hidden by code can't be counted without loading every post
            'is_estimate' => has_filter(Visibility::FILTER) !== false,
            'pending' => count(RetryQueue::all()),
            'last_error' => RetryQueue::lastError(),
        ];
    }

    private static function countDocuments(string $index): ?int
    {
        $response = Meilisearch::getInstance()->get('indexes/' . $index . '/documents', ['limit' => 1, 'fields' => 'id']);

        return $response instanceof MeilisearchError ? null : (int) $response->total;
    }
}
