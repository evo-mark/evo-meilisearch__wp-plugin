<?php

namespace EvoMark\WpMeilisearch;

use GuzzleHttp\Client;
use EvoMark\WpMeilisearch\Traits\Singleton;
use GuzzleHttp\Exception\BadResponseException;
use GuzzleHttp\Exception\GuzzleException;

class Meilisearch
{
    use Singleton;

    public $client;

    private function __construct()
    {
        $baseUrl = $this->getClientUrl();
        if (empty($baseUrl)) return;

        $this->client = new Client([
            'base_uri' => $baseUrl,
            'timeout' => 3.0
        ]);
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

        try {
            $response = $this->client->request($method, $path, $data);
            return json_decode((string) $response->getBody());
        } catch (BadResponseException $e) {
            $response = $e->getResponse();
            $status = $response->getStatusCode();
            $json = $status < 500 ? json_decode((string) $response->getBody()) : null;

            return new MeilisearchError('failed', $json ?? ['message' => 'Meilisearch server error (' . $status . ')'], $status);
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

    private function getHeaders()
    {
        return [
            'Accept' => 'application/json',
            'Content-Type' => 'application/json',
            'Authorization' => 'Bearer ' . $this->getAdminKey()
        ];
    }

    private function getClientUrl()
    {
        $host = get_option(WP_MEILISEARCH_OPTION_PREFIX . 'host');
        return !empty($host) ? "https://" . $host : null;
    }

    private function getAdminKey()
    {
        return get_option(WP_MEILISEARCH_OPTION_PREFIX . 'admin_key');
    }
}
