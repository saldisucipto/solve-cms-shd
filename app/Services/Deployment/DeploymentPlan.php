<?php

namespace App\Services\Deployment;

final readonly class DeploymentPlan
{
    public function __construct(
        public string $basePath,
        public string $sourcePublic,
        public string $destination,
        public string $indexFile,
        public ?string $symlinkPath = null,
        public ?string $symlinkTarget = null,
    ) {}
}
