<?php

namespace ScwMeilisearch;

use Env\Env;
use GuzzleHttp\Psr7\Message;
use GuzzleHttp\Client;
use ScwMeilisearch\Traits\Singleton;
use GuzzleHttp\Exception\ClientException;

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

    private function request($method, $path, $data = [])
    {
        $data['headers'] = $this->getHeaders();

        try {
            $response = $this->client->request($method, $path, $data);
            $body = $response->getBody();
            return json_decode($body->getContents());
        } catch (ClientException $e) {
            $response = $e->getResponse();
            $status = $response->getStatusCode();
            $message = Message::parseMessage(Message::toString($response));
            $json = json_decode($message['body']);
            if ($status < 500) {
                return new MeilisearchError('failed', $json, $status);
            } else {
                return new MeilisearchError('failed', ['message' => 'Server error'], $status);
            }
        }
    }

    public function get($path, array $query = [])
    {
        return $this->request("GET", $path, [
            'query' => $query
        ]);
    }

    public function post($path, array $json = [])
    {
        return $this->request("POST", $path, [
            'json' => $json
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
        $host = get_option(SCW_MEILISEARCH_OPTION_PREFIX . 'host');
        return !empty($host) ? "https://" . $host : null;
    }

    private function getAdminKey()
    {
        return get_option(SCW_MEILISEARCH_OPTION_PREFIX . 'admin_key');
    }
}
