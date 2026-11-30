<?php

namespace App\Reports;

use Carbon\Carbon;

/**
 * ABSTRACTION: the report page and print view work with any generator; each
 * report decides its own query, columns and summary.
 */
interface ReportGeneratorInterface
{
    public function key(): string;

    public function title(): string;

    /** @return list<string> */
    public function columns(): array;

    /** @return list<list<string>> table rows, already formatted for display */
    public function rows(Carbon $from, Carbon $to): array;

    /** @return array<string, string> label => value */
    public function summary(Carbon $from, Carbon $to): array;
}
