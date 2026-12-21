<?php

namespace App\Services\Inspector;

use App\Models\User;

final readonly class InspectorAuditContext
{
    public function __construct(
        public User $actor,
        public ?string $ip,
    ) {}
}
