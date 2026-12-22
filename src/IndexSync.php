<?php

namespace EvoMark\WpMeilisearch;

/**
 * Sends every post to an index in batches, then removes any documents that shouldn't be there
 *
 * Progress is saved after each step, so a sync can be continued by another request. WP-Cron does most of the work, helped
 * by the settings page if WP-Cron isn't running.
 */
class IndexSync
{
    public const HOOK = 'evo_meilisearch_sync';

    private const BATCH_SIZE = 100;
    private const CLEAN_BATCH_SIZE = 200;
    private const UPLOAD_TIMEOUT = 30.0;
    private const MAX_ATTEMPTS = 5;
    private const RETRY_DELAY = MINUTE_IN_SECONDS;

    /** How long until a sync that stopped without cleaning up can be continued by another request */
    private const LOCK_TIMEOUT = 3 * MINUTE_IN_SECONDS;

    private const LOCK_OPTION = WP_MEILISEARCH_OPTION_PREFIX . 'sync_lock';
    private const STATE_PREFIX = WP_MEILISEARCH_OPTION_PREFIX . 'sync_state_';

    private static ?string $lock = null;

    /**
     * Start syncing the index for a post type (or "all"), unless it's already being synced
     */
    public static function start(string $type): array
    {
        $state = self::get($type);
        if ($state && $state['status'] === 'running') return $state;

        $state = [
            'type' => $type,
            'index' => IndexName::fromType($type),
            'status' => 'running',
            'phase' => 'upload',
            'total' => self::countCandidates($type),
            'processed' => 0,
            'indexed' => 0,
            'skipped' => 0,
            'removed' => 0,
            'last_id' => 0,
            'offset' => 0,
            'stale' => [],
            'tasks' => [],
            'attempts' => 0,
            'retry_at' => 0,
            'confirmed' => true,
            'error' => '',
            'started_at' => time(),
            'updated_at' => time(),
            'finished_at' => 0,
        ];
        self::save($state);

        return $state;
    }

    /**
     * Continue in the background as soon as possible
     */
    public static function startInBackground(array $types): array
    {
        $states = array_map([__CLASS__, 'start'], array_values($types));
        self::schedule(0);
        spawn_cron();

        return $states;
    }

    public static function get(string $type): ?array
    {
        $option = self::STATE_PREFIX . IndexName::fromType($type);

        // Another request may have changed it since this one started
        wp_cache_delete($option, 'options');
        $state = get_option($option);

        return is_array($state) ? $state : null;
    }

    /**
     * Get the latest sync of each selected post type, if it has been synced
     */
    public static function all(): array
    {
        return array_values(array_filter(array_map([__CLASS__, 'get'], Options::indexableTypes())));
    }

    /**
     * The parts of a sync's state that are useful to a person
     */
    public static function summarise(?array $state): ?array
    {
        if (!$state) return null;

        return array_intersect_key($state, array_flip([
            'type', 'index', 'status', 'phase', 'total', 'processed', 'indexed', 'skipped',
            'removed', 'confirmed', 'error', 'started_at', 'updated_at', 'finished_at',
        ]));
    }

    public static function runFromCron(): void
    {
        self::run(25.0);
    }

    /**
     * WP-Cron can be disabled or blocked, so take over from it when nothing has happened for a while
     */
    public static function help(): void
    {
        foreach (self::all() as $state) {
            if ($state['status'] === 'running' && max($state['updated_at'] + 10, $state['retry_at']) <= time()) {
                self::run(5.0);
                return;
            }
        }
    }

    /**
     * Work on the syncs that are running until they finish or the time runs out
     *
     * @param callable|null $onProgress Called with the state after each step
     * @return bool False if another request is already working on them
     */
    public static function run(float $seconds, ?callable $onProgress = null): bool
    {
        if (!self::lock()) return false;

        // Continue even if this request is killed before it finishes
        self::schedule(self::LOCK_TIMEOUT);
        $deadline = microtime(true) + $seconds;

        try {
            foreach (self::all() as $state) {
                while ($state['status'] === 'running' && $state['retry_at'] <= time() && microtime(true) < $deadline) {
                    if (!self::refreshLock()) return true;

                    $pending = count($state['tasks']);
                    $phase = $state['phase'];
                    $state = self::step($state);
                    $state['updated_at'] = time();
                    self::save($state);
                    if ($onProgress) $onProgress($state);

                    $isWaiting = str_starts_with($phase, 'confirm') && $state['phase'] === $phase && count($state['tasks']) === $pending;
                    if ($isWaiting && $state['status'] === 'running') usleep(500000);
                }
            }
        } finally {
            if (self::$lock !== null) {
                self::unlock();
                $running = array_filter(self::all(), fn ($state) => $state['status'] === 'running');
                if (empty($running)) wp_clear_scheduled_hook(self::HOOK);
                else self::schedule(max(0, min(array_column($running, 'retry_at')) - time()));
            }
        }

        return true;
    }

    private static function step(array $state): array
    {
        try {
            return match ($state['phase']) {
                'upload' => self::upload($state),
                'confirm_upload' => self::confirm($state, 'clean'),
                'clean' => self::clean($state),
                'confirm_clean' => self::confirm($state, null),
            };
        } catch (\Throwable $e) {
            return self::fail($state, new MeilisearchError('failed', ['message' => $e->getMessage()], 400));
        }
    }

    private static function upload(array $state): array
    {
        $postIds = self::getCandidates($state['type'], $state['last_id']);
        if (empty($postIds)) return ['phase' => 'confirm_upload'] + $state;

        _prime_post_caches($postIds);
        $documents = [];
        $skipped = 0;
        foreach ($postIds as $postId) {
            $post = get_post($postId);
            if (!$post) continue;
            try {
                if (Visibility::isSearchable($post)) $documents[] = PostResource::single($post);
            } catch (\Throwable $e) {
                // One broken post shouldn't stop the others from being indexed
                $skipped++;
                error_log('WP Meilisearch: Unable to index post ' . $postId . ': ' . $e->getMessage());
            }
        }

        if (!empty($documents)) {
            $response = Meilisearch::getInstance()->post(
                'indexes/' . $state['index'] . '/documents?primaryKey=id',
                $documents,
                self::UPLOAD_TIMEOUT
            );
            if ($response instanceof MeilisearchError) return self::fail($state, $response);
            $state = self::addTask($state, $response);
        }

        $state['attempts'] = 0;
        $state['last_id'] = (int) end($postIds);
        $state['processed'] += count($postIds);
        $state['indexed'] += count($documents);
        $state['skipped'] += $skipped;

        // Otherwise every post would stay in memory until the end
        if ((wp_doing_cron() || defined('WP_CLI')) && function_exists('wp_cache_flush_runtime')) wp_cache_flush_runtime();

        return $state;
    }

    /**
     * Wait for Meilisearch to apply the changes so far
     *
     * @param string|null $nextPhase Null if this is the last phase
     */
    private static function confirm(array $state, ?string $nextPhase): array
    {
        $pending = Meilisearch::getInstance()->getPendingTasks($state['tasks']);

        if ($pending instanceof MeilisearchError) {
            // The changes were accepted, but the API key isn't allowed to view tasks
            if (in_array($pending->responseCode, [401, 403], true)) {
                $state['confirmed'] = false;
                $pending = [];
            } else {
                return self::fail($state, $pending);
            }
        }

        $state['attempts'] = 0;
        $state['tasks'] = $pending;
        if (!empty($pending)) return $state;
        if ($nextPhase !== null) return ['phase' => $nextPhase] + $state;

        return ['status' => 'done', 'finished_at' => time(), 'stale' => []] + $state;
    }

    /**
     * Look for documents that shouldn't be in the index, and remove them once they've all been checked
     */
    private static function clean(array $state): array
    {
        $mei = Meilisearch::getInstance();
        $response = $mei->get('indexes/' . $state['index'] . '/documents', [
            'fields' => 'id',
            'limit' => self::CLEAN_BATCH_SIZE,
            'offset' => $state['offset'],
        ]);

        // There won't be an index if there was nothing to put in it
        $isMissing = $response instanceof MeilisearchError && $response->responseCode === 404;
        if ($response instanceof MeilisearchError && !$isMissing) return self::fail($state, $response);

        $ids = $isMissing ? [] : array_column($response->results, 'id');
        $types = Options::typesInIndex($state['type']);
        _prime_post_caches(array_filter($ids, 'is_int'));
        foreach ($ids as $id) {
            $post = is_numeric($id) ? get_post((int) $id) : null;
            if (!$post || !in_array($post->post_type, $types, true) || !Visibility::isSearchable($post)) {
                $state['stale'][] = $id;
            }
        }

        $state['attempts'] = 0;
        $state['offset'] += count($ids);
        if (count($ids) === self::CLEAN_BATCH_SIZE) return $state;

        if (!empty($state['stale'])) {
            $response = $mei->post('indexes/' . $state['index'] . '/documents/delete-batch', $state['stale'], self::UPLOAD_TIMEOUT);
            if ($response instanceof MeilisearchError) {
                // Check this page again next time
                $state['offset'] -= count($ids);
                $state['stale'] = array_values(array_diff($state['stale'], $ids));
                return self::fail($state, $response);
            }
            $state = self::addTask($state, $response);
            $state['removed'] = count($state['stale']);
        }

        return ['phase' => 'confirm_clean'] + $state;
    }

    private static function addTask(array $state, $response): array
    {
        if (isset($response->taskUid)) $state['tasks'][] = $response->taskUid;
        else $state['confirmed'] = false;

        return $state;
    }

    /**
     * Try again later if the server had a problem, otherwise stop
     */
    private static function fail(array $state, MeilisearchError $error): array
    {
        $state['error'] = $error->getMessage();
        $state['attempts']++;
        error_log('WP Meilisearch: Unable to sync ' . $state['index'] . ': ' . $state['error']);

        $isTemporary = $error->responseCode >= 500 || $error->responseCode === 429;
        if ($isTemporary && $state['attempts'] < self::MAX_ATTEMPTS) {
            $state['retry_at'] = time() + self::RETRY_DELAY;
            return $state;
        }

        return ['status' => 'failed', 'finished_at' => time(), 'tasks' => [], 'stale' => []] + $state;
    }

    private static function save(array $state): void
    {
        if ($state['status'] === 'done' && $state['attempts'] === 0) $state['error'] = '';
        update_option(self::STATE_PREFIX . $state['index'], $state, false);
    }

    /**
     * Posts that might be searchable. Visibility decides which of them are
     */
    private static function candidatesSql(string $type): ?string
    {
        global $wpdb;

        $types = Options::typesInIndex($type);
        if (empty($types)) return null;

        return $wpdb->prepare(
            "FROM {$wpdb->posts} WHERE post_type IN (" . implode(', ', array_fill(0, count($types), '%s')) . ")
            AND post_status IN ('publish', 'inherit') AND post_password = ''",
            $types
        );
    }

    private static function countCandidates(string $type): int
    {
        global $wpdb;
        $sql = self::candidatesSql($type);

        return $sql ? (int) $wpdb->get_var("SELECT COUNT(*) $sql") : 0;
    }

    private static function getCandidates(string $type, int $afterId): array
    {
        global $wpdb;
        $sql = self::candidatesSql($type);
        if (!$sql) return [];

        return array_map('intval', $wpdb->get_col(
            "SELECT ID $sql" . $wpdb->prepare(' AND ID > %d ORDER BY ID ASC LIMIT %d', $afterId, self::BATCH_SIZE)
        ));
    }

    private static function schedule(int $delay): void
    {
        wp_clear_scheduled_hook(self::HOOK);
        wp_schedule_single_event(time() + $delay, self::HOOK);
    }

    /**
     * Uses the database directly, because options are cached and can't be changed atomically
     */
    private static function lock(): bool
    {
        global $wpdb;

        $lock = time() . ':' . wp_generate_password(12, false);
        $isLocked = $wpdb->query($wpdb->prepare(
            "INSERT IGNORE INTO {$wpdb->options} (option_name, option_value, autoload) VALUES (%s, %s, 'no')",
            self::LOCK_OPTION,
            $lock
        ));

        if (!$isLocked) {
            $current = (string) $wpdb->get_var($wpdb->prepare(
                "SELECT option_value FROM {$wpdb->options} WHERE option_name = %s",
                self::LOCK_OPTION
            ));
            if ((int) $current > time() - self::LOCK_TIMEOUT) return false;

            $isLocked = self::replaceLock($current, $lock);
        }

        self::$lock = $isLocked ? $lock : null;

        return (bool) $isLocked;
    }

    /**
     * @return bool False if another request has taken over
     */
    private static function refreshLock(): bool
    {
        $lock = time() . ':' . wp_generate_password(12, false);
        self::$lock = self::replaceLock(self::$lock, $lock) ? $lock : null;

        return self::$lock !== null;
    }

    private static function replaceLock(string $old, string $new): bool
    {
        global $wpdb;

        return (bool) $wpdb->update(
            $wpdb->options,
            ['option_value' => $new],
            ['option_name' => self::LOCK_OPTION, 'option_value' => $old]
        );
    }

    private static function unlock(): void
    {
        global $wpdb;

        $wpdb->delete($wpdb->options, ['option_name' => self::LOCK_OPTION, 'option_value' => self::$lock]);
        self::$lock = null;
    }
}
