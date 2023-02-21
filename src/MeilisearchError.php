<?php

namespace ScwMeilisearch;

use Env\Env;
use GuzzleHttp\Client;
use ScwMeilisearch\PostResource;
use ScwMeilisearch\Traits\Singleton;

class MeilisearchError
{
    public $status;
    public $payload;
    public $responseCode;

    public function __construct(string $status, $payload, $responseCode)
    {
        $this->status = $status;
        $this->payload = $payload;
        $this->responseCode = $responseCode;
    }
}
