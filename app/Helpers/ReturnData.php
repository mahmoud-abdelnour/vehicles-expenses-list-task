<?php

namespace App\Helpers;

class ReturnData{

    public function create(array $errors, int $code, $data = null, array $message = [], array $meta = []): array{
        return [
            'errors' => $errors,
            'code' => $code,
            'data' => $data,
            'messages' => $message,
            'meta' => $meta,
        ];
    }
}
