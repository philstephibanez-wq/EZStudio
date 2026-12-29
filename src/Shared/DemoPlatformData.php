<?php

declare(strict_types=1);

namespace App\Shared;

final class DemoPlatformData
{
    /**
     * Fixtures visuelles basées sur les concepts et états observés dans EZStudio.
     * Ces données ne représentent pas la base réelle de la plateforme.
     *
     * @return array<string, mixed>
     */
    public function snapshot(): array
    {
        return [
            'queue' => [
                [
                    'id' => 'JOB-2026-0042',
                    'module' => 'Lab',
                    'kind' => 'PROFILE',
                    'song' => 'Dirty Old Town',
                    'artist' => 'The Pogues',
                    'status' => 'progressing',
                    'progress' => 64,
                    'created' => '29/12/2026 09:14',
                ],
                [
                    'id' => 'JOB-2026-0043',
                    'module' => 'Lab',
                    'kind' => 'STEMS',
                    'song' => 'Aline',
                    'artist' => 'Christophe',
                    'status' => 'waiting',
                    'progress' => 0,
                    'created' => '29/12/2026 09:16',
                ],
                [
                    'id' => 'JOB-2026-0041',
                    'module' => 'Lab',
                    'kind' => 'CHORDS',
                    'song' => 'My Sweet Lord',
                    'artist' => 'George Harrison',
                    'status' => 'ended',
                    'progress' => 100,
                    'created' => '29/12/2026 08:42',
                    'has_error' => false,
                ],
                [
                    'id' => 'JOB-2026-0040',
                    'module' => 'Lab',
                    'kind' => 'LYRICS',
                    'song' => 'La bohème',
                    'artist' => 'Charles Aznavour',
                    'status' => 'ended',
                    'progress' => 100,
                    'created' => '29/12/2026 08:20',
                    'has_error' => true,
                ],
            ],
            'songs' => [
                [
                    'title' => 'Aline',
                    'artist' => 'Christophe',
                    'profile' => 'Prêt',
                    'stems' => 'En attente',
                    'chords' => 'À traiter',
                    'lyrics' => 'À traiter',
                ],
                [
                    'title' => 'Dirty Old Town',
                    'artist' => 'The Pogues',
                    'profile' => 'En cours',
                    'stems' => 'À traiter',
                    'chords' => 'À traiter',
                    'lyrics' => 'À traiter',
                ],
                [
                    'title' => 'My Sweet Lord',
                    'artist' => 'George Harrison',
                    'profile' => 'Prêt',
                    'stems' => 'Prêt',
                    'chords' => 'Prêt',
                    'lyrics' => 'À traiter',
                ],
                [
                    'title' => 'La bohème',
                    'artist' => 'Charles Aznavour',
                    'profile' => 'Prêt',
                    'stems' => 'Prêt',
                    'chords' => 'À traiter',
                    'lyrics' => 'À traiter',
                ],
            ],
            'metrics' => [
                'waiting' => 1,
                'progressing' => 1,
                'ended' => 2,
                'active' => 1,
            ],
        ];
    }
}
