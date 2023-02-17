<?php

namespace ScwMeilisearch;

use Meilisearch\Client;
use Roots\WPConfig\Config;
use ScwMeilisearch\Traits\Singleton;

class Meilisearch
{
    use Singleton;

    public $client;

    private function __construct()
    {
        $this->client = new Client($this->getClientUrl(), $this->getMasterKey());
    }

    private function getClientUrl()
    {
        $host = Config::get('meilisearch_host');
        $port = Config::get('meilisearch_port');
        return $host . ":" . $port;
    }

    private function getMasterKey()
    {
        $key = Config::get('meilisearch_master_key');

        return $key;
    }
}
