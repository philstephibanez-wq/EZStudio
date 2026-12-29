<?php

declare(strict_types=1);

namespace App\Laboratory\Contract;

interface LabJobExecutorInterface
{
    /**
     * Le détail métier/scientifique est interprété uniquement par Lab.
     *
     * @param array<string, mixed> $payload
     * @return array<string, mixed>
     */
    public function execute(array $payload): array;
}
