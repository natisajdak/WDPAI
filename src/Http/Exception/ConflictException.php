<?php

declare(strict_types=1);

namespace App\Http\Exception;

final class ConflictException extends HttpException
{
    public function __construct(?string $messageKey = null)
    {
        parent::__construct(409, $messageKey);
    }
}
