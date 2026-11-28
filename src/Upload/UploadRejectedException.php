<?php

declare(strict_types=1);

namespace App\Upload;

use RuntimeException;

final class UploadRejectedException extends RuntimeException
{
    /**
     * @param array<string, string|int> $params
     */
    public function __construct(
        public readonly string $messageKey,
        public readonly array $params = [],
    ) {
        parent::__construct($messageKey);
    }
}
