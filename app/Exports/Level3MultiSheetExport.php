<?php

namespace App\Exports;

use Illuminate\Support\Collection;
use Maatwebsite\Excel\Concerns\WithMultipleSheets;

class Level3MultiSheetExport implements WithMultipleSheets
{
    protected Collection $submissions;

    public function __construct(Collection $submissions)
    {
        $this->submissions = $submissions;
    }

    public function sheets(): array
    {
        $naikTurunPlafon = $this->submissions
            ->filter(fn ($submission) => $submission->plafon_type === 'rubah')
            ->values();

        $overOd = $this->submissions
            ->filter(fn ($submission) => $submission->plafon_type === 'open')
            ->values();

        return [
            new Level3DoneExport($naikTurunPlafon, 'Naik Turun Plafon'),
            new Level3DoneExport($overOd, 'Over & OD'),
        ];
    }
}
