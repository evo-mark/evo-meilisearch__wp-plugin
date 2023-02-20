<?php

namespace ScwMeilisearch;

use Env\Env;
use GuzzleHttp\Client;
use ScwMeilisearch\Traits\Singleton;

class Meilisearch
{
    use Singleton;

    public $client;

    private function __construct()
    {
        $this->client = new Client([
            'base_uri' => $this->getClientUrl(),
            'timeout' => 3.0
        ]);
    }

    private function request($method, $path, $data = [])
    {
        $data['headers'] = $this->getHeaders();
        $response = $this->client->request($method, $path, $data);
        $body = $response->getBody();

        return json_decode($body->getContents());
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
        return "https://" . get_option(SCW_MEILISEARCH_OPTION_PREFIX . 'host');
    }

    private function getAdminKey()
    {
        return get_option(SCW_MEILISEARCH_OPTION_PREFIX . 'admin_key');
    }
}
