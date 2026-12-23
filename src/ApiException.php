<?php
declare(strict_types=1);

namespace CoolApp\Otp;

final class ApiException extends \RuntimeException
{
    public function __construct(int $status, public readonly array $response)
    {
        parent::__construct("CoolApp Verify returned HTTP $status", $status);
    }
}
