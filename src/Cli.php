<?php

namespace EvoMark\WpMeilisearch;

use WP_CLI;

/**
 * Manages your Meilisearch indexes.
 */
class Cli
{
    /**
     * Sends all posts to their indexes, and removes documents that shouldn't be there.
     *
     * ## OPTIONS
     *
     * [<type>...]
     * : Post types to sync, or "all" for the combined index. Defaults to everything that's selected in the settings.
     *
     * ## EXAMPLES
     *
     *     wp meilisearch sync
     *     wp meilisearch sync post page
     */
    public function sync($args): void
    {
        $this->checkConfigured();

        $selected = Options::indexableTypes();
        $types = $args ?: $selected;
        $unknown = array_diff($types, $selected);
        if (!empty($unknown)) WP_CLI::error('Not selected for indexing in the settings: ' . implode(', ', $unknown));

        $hasFailed = false;
        foreach ($types as $type) $hasFailed = !$this->syncType($type) || $hasFailed;

        if ($hasFailed) WP_CLI::halt(1);
    }

    /**
     * Shows the connection to your Meilisearch server and the state of each index.
     */
    public function status(): void
    {
        $status = Status::get();
        if (!$status['connection']['ok']) WP_CLI::error($status['connection']['message']);

        WP_CLI::log('Connected to Meilisearch ' . $status['connection']['version']);
        WP_CLI\Utils\format_items('table', array_map(fn ($index) => [
            'index' => $index['index'],
            'documents' => $index['documents'] ?? 'missing',
            'posts' => $index['posts'],
            'last sync' => $this->describeSync($index['sync']),
        ], $status['indexes']), ['index', 'documents', 'posts', 'last sync']);
        WP_CLI::log('Posts waiting to be sent again: ' . $status['pending']);
    }

    /**
     * Sends changes that failed earlier again.
     */
    public function retry(): void
    {
        $this->checkConfigured();
        $remaining = ModelSync::retryNow();
        if ($remaining > 0) WP_CLI::error($remaining . ' posts could not be sent: ' . RetryQueue::lastError());

        WP_CLI::success('Nothing is waiting to be sent.');
    }

    private function checkConfigured(): void
    {
        if (!Meilisearch::getInstance()->isConfigured()) WP_CLI::error('Please set your Meilisearch URL');
        if (empty(Options::indexableTypes())) WP_CLI::error('No post types are selected for indexing');
    }

    private function syncType(string $type): bool
    {
        $state = IndexSync::start($type);
        $progress = WP_CLI\Utils\make_progress_bar('Syncing ' . $state['index'], $state['total']);
        $progress->tick($state['processed']);
        $shown = $state['processed'];
        $hasWarned = false;

        while ($state['status'] === 'running') {
            $isWorking = IndexSync::run(60.0, function ($new) use ($type, $progress, &$shown) {
                if ($new['type'] !== $type) return;
                $progress->tick($new['processed'] - $shown);
                $shown = $new['processed'];
            });
            $state = IndexSync::get($type);

            if ($state['status'] === 'running' && (!$isWorking || $state['retry_at'] > time())) {
                if (!$hasWarned) WP_CLI::warning($isWorking ? $state['error'] . '. Trying again shortly' : 'Waiting for a sync that is already running');
                $hasWarned = true;
                sleep(2);
            }
        }
        $progress->finish();

        if ($state['status'] === 'failed') {
            WP_CLI::error($state['index'] . ': ' . $state['error'], false);
            return false;
        }

        WP_CLI::success(sprintf('%s: %d indexed, %d removed', $state['index'], $state['indexed'], $state['removed']));
        if ($state['skipped'] > 0) WP_CLI::warning($state['skipped'] . ' posts could not be prepared, see the error log');
        if (!$state['confirmed']) WP_CLI::warning('The API key is not allowed to view tasks, so the result could not be confirmed');

        return true;
    }

    private function describeSync(?array $sync): string
    {
        if (!$sync) return 'never';
        if ($sync['status'] === 'running') return 'running, ' . $sync['processed'] . '/' . $sync['total'];

        return $sync['status'] . ' ' . wp_date('Y-m-d H:i', $sync['finished_at']);
    }
}
