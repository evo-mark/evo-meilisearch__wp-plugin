<?php

namespace EvoMark\WpMeilisearch;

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

    public function getMessage(): string
    {
        return (string) (((array) $this->payload)['message'] ?? 'Unknown error');
    }
}
