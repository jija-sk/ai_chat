<?php

namespace extend\jwt;

use Firebase\JWT\JWTExceptionWithPayloadInterface;

class ExporedException extends \UnexpectedValueException implements JWTExceptionWithPayloadInterface{
    private object $payload;

    public function setPayload(object $payload): void{
        $this->payload = $payload;
    }

    public function getPayload(): object{
        return $this->payload;
    }
}