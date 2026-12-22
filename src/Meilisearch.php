<?php

namespace EvoMark\WpMeilisearch;

use GuzzleHttp\Client;
use EvoMark\WpMeilisearch\Traits\Singleton;
use GuzzleHttp\Exception\BadResponseException;
use GuzzleHttp\Exception\GuzzleException;
use GuzzleHttp\Exception\InvalidArgumentException;

class Meilisearch
{
    use Singleton;

    public $client;

    private function __construct(private string $keyOption = 'admin_key')
    {
        $baseUrl = self::getClientUrl();
        if (empty($baseUrl)) return;

        $this->client = new Client([
            'base_uri' => $baseUrl,
            'timeout' => 3.0
        ]);
    }

    /**
     * Get a client that uses the Site API Key, so that it can't change anything
     */
    public static function forSearch(): self
    {
        return new self('site_key');
    }

    public function isConfigured(): bool
    {
        return !empty($this->client);
    }

    /**
     * @return mixed The decoded response, or a MeilisearchError if the request failed for any reason
     */
    private function request($method, $path, $data = [])
    {
        if (!$this->isConfigured()) {
            return new MeilisearchError('failed', ['message' => 'Please set your Meilisearch URL'], 400);
        }

        $data['headers'] = $this->getHeaders();

        // Uploads are allowed to take a while, but finding out that the server is down shouldn't
        $data['connect_timeout'] = 3.0;

        try {
            $response = $this->client->request($method, $path, $data);
            return json_decode((string) $response->getBody());
        } catch (BadResponseException $e) {
            $response = $e->getResponse();
            $status = $response->getStatusCode();
            $json = $status < 500 ? json_decode((string) $response->getBody()) : null;

            return new MeilisearchError('failed', $json ?? ['message' => 'Meilisearch server error (' . $status . ')'], $status);
        } catch (InvalidArgumentException $e) {
            // The data couldn't be encoded, so nothing was sent
            return new MeilisearchError('failed', ['message' => $e->getMessage()], 400);
        } catch (GuzzleException $e) {
            return new MeilisearchError('failed', ['message' => 'Unable to connect to your Meilisearch server'], 503);
        }
    }

    public function get($path, array $query = [])
    {
        return $this->request("GET", $path, [
            'query' => $query
        ]);
    }

    public function post($path, array $json = [], float $timeout = 3.0)
    {
        return $this->request("POST", $path, [
            'json' => $json,
            'timeout' => $timeout
        ]);
    }

    public function patch($path, array $json = [])
    {
        return $this->request("PATCH", $path, [
            'json' => $json
        ]);
    }

    public function delete($path)
    {
        return $this->request("DELETE", $path);
    }

    /**
     * Meilisearch queues all changes and applies them later, so wait to find out if they worked
     *
     * @param array $responses The responses from the requests that made the changes
     * @return bool|MeilisearchError True if all of the changes were applied, false if that couldn't be confirmed in time
     */
    public function waitForTasks(array $responses, float $timeout = 20.0): bool|MeilisearchError
    {
        $pending = array_values(array_filter(
            array_map(fn ($response) => $response->taskUid ?? null, $responses),
            'is_int'
        ));
        $confirmed = count($pending) === count($responses);
        $deadline = microtime(true) + $timeout;

        while (!empty($pending)) {
            $remaining = $this->getPendingTasks($pending);

            // The changes were accepted, but the API key may not be allowed to view tasks
            if ($remaining instanceof MeilisearchError) return $remaining->responseCode === 422 ? $remaining : false;

            if (empty($remaining)) break;
            if (microtime(true) >= $deadline) return false;
            if (count($remaining) === count($pending)) usleep(250000);
            $pending = $remaining;
        }

        return $confirmed;
    }

    /**
     * Get the tasks that haven't finished yet, checking the 100 oldest
     *
     * @return array|MeilisearchError An error with the code 422 if any of the tasks failed
     */
    public function getPendingTasks(array $uids): array|MeilisearchError
    {
        if (empty($uids)) return [];

        $checked = array_slice($uids, 0, 100);
        $response = $this->get('tasks', ['uids' => implode(',', $checked), 'limit' => count($checked)]);
        if ($response instanceof MeilisearchError) return $response;

        $finished = [];
        foreach ($response->results as $task) {
            if (in_array($task->status, ['failed', 'canceled'], true)) {
                return new MeilisearchError('failed', [
                    'message' => $task->error->message ?? 'Meilisearch cancelled the update'
                ], 422);
            }
            if ($task->status === 'succeeded') $finished[] = $task->uid;
        }

        return array_values(array_diff($uids, $finished));
    }

    private function getHeaders()
    {
        return [
            'Accept' => 'application/json',
            'Content-Type' => 'application/json',
            'Authorization' => 'Bearer ' . $this->getKey()
        ];
    }

    public static function getClientUrl(): ?string
    {
        $host = get_option(WP_MEILISEARCH_OPTION_PREFIX . 'host');
        return !empty($host) ? "https://" . $host : null;
    }

    private function getKey()
    {
        return get_option(WP_MEILISEARCH_OPTION_PREFIX . $this->keyOption);
    }
}
