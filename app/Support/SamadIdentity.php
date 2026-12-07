<?php

namespace App\Support;

final readonly class SamadIdentity
{
    public function __construct(
        public string $studentNumber,
        public string $nationalId,
        public ?string $firstName = null,
        public ?string $lastName = null,
    ) {}
}