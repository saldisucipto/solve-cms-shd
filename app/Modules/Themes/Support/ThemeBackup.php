<?php

namespace App\Modules\Themes\Support;

use DateTimeImmutable;

final readonly class ThemeBackup
{
    public function __construct(
        public string $name,
        public string $path,
        public DateTimeImmutable $createdAt,
    ) {}
}
