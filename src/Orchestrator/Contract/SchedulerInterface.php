<?php

declare(strict_types=1);

namespace App\Orchestrator\Contract;

interface SchedulerInterface
{
    /** @param array<string, scalar|null> $technicalEnvelope */
    public function submit(array $technicalEnvelope): string;

    /** @return array<string, scalar|null> */
    public function status(string $jobId): array;

    public function requestCancellation(string $jobId): void;
}
