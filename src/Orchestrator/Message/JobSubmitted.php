<?php

declare(strict_types=1);

namespace App\Orchestrator\Message;

/**
 * Message technique opaque pour Orchestrator.
 * Le payload scientifique reste sous la responsabilité de Lab.
 */
final readonly class JobSubmitted
{
    public function __construct(
        public string $jobId,
        public string $producer,
        public string $kind,
        public string $correlationId,
        public int $schemaVersion = 1,
    ) {
    }
}
