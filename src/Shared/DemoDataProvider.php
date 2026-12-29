<?php

declare(strict_types=1);

namespace App\Shared;

final class DemoDataProvider
{
    /** @return list<array<string, string|int|bool>> */
    public function songs(): array
    {
        return [
            ['title' => 'Aline', 'artist' => 'Christophe', 'profile' => 'ready', 'stems' => 'waiting', 'chords' => 'todo', 'lyrics' => 'todo'],
            ['title' => 'Dirty Old Town', 'artist' => 'The Pogues', 'profile' => 'progressing', 'stems' => 'todo', 'chords' => 'todo', 'lyrics' => 'todo'],
            ['title' => 'My Sweet Lord', 'artist' => 'George Harrison', 'profile' => 'ready', 'stems' => 'ready', 'chords' => 'ready', 'lyrics' => 'todo'],
            ['title' => 'La bohème', 'artist' => 'Charles Aznavour', 'profile' => 'ready', 'stems' => 'ready', 'chords' => 'todo', 'lyrics' => 'todo'],
        ];
    }

    /** @return list<array<string, string|int|bool>> */
    public function queue(): array
    {
        return [
            ['id' => 'JOB-DEMO-0042', 'producer' => 'Lab', 'type' => 'PROFILE', 'song' => 'Dirty Old Town', 'artist' => 'The Pogues', 'status' => 'progressing', 'progress' => 64, 'has_error' => false],
            ['id' => 'JOB-DEMO-0043', 'producer' => 'Lab', 'type' => 'STEMS', 'song' => 'Aline', 'artist' => 'Christophe', 'status' => 'waiting', 'progress' => 0, 'has_error' => false],
            ['id' => 'JOB-DEMO-0041', 'producer' => 'Lab', 'type' => 'CHORDS', 'song' => 'My Sweet Lord', 'artist' => 'George Harrison', 'status' => 'ended', 'progress' => 100, 'has_error' => false],
            ['id' => 'JOB-DEMO-0040', 'producer' => 'Lab', 'type' => 'LYRICS', 'song' => 'La bohème', 'artist' => 'Charles Aznavour', 'status' => 'ended', 'progress' => 100, 'has_error' => true],
        ];
    }

    /** @return array{waiting: int, progressing: int, ended: int} */
    public function metrics(): array
    {
        return ['waiting' => 1, 'progressing' => 1, 'ended' => 2];
    }
}
