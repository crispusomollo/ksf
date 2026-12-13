<?php

namespace App\Jobs;

use App\Services\LedgerPostingService;
use Illuminate\Contracts\Queue\ShouldBeUnique;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\Log;

class RecordExternalJournalEntry implements ShouldQueue, ShouldBeUnique
{
    use Queueable;

    public int $tries = 5;
    public int $backoff = 10;

    /**
     * @param array<int, array{account_code: string, debit?: float|string, credit?: float|string}> $lines
     */
    public function __construct(
        public string $entityCode,
        public string $referenceNumber,
        public string $description,
        public string $entryDate,
        public array $lines,
        public string $sourceModule
    ) {}

    public function uniqueId(): string
    {
        return $this->referenceNumber;
    }

    public function handle(LedgerPostingService $ledger): void
    {
        $ledger->postEntry(
            entityCode: $this->entityCode,
            referenceNumber: $this->referenceNumber,
            description: $this->description,
            entryDate: $this->entryDate,
            lines: $this->lines,
            sourceModule: $this->sourceModule
        );

        Log::info("Ledger entry {$this->referenceNumber} posted from {$this->sourceModule} for {$this->entityCode}.");
    }
}
