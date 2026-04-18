<?php

namespace App\Contracts;

use Illuminate\Http\UploadedFile;

interface CltImportContract
{
    /**
     * Parse an uploaded file into a nested data array.
     */
    public function parse(UploadedFile $file): array;

    /**
     * Analyze data for conflicts without writing to the database.
     * Returns an array of conflict descriptors.
     */
    public function analyze(array $data): array;

    /**
     * Execute import with a given strategy ('duplicate' or 'overwrite').
     * Returns a result summary array with keys: created, duplicated, updated, skipped, rejected.
     */
    public function execute(array $data, string $strategy = 'duplicate'): array;

    /**
     * Execute import using a per-layup decision map from manual conflict resolution.
     * $decisionMap keys are "SupplierName||LayupName", values are 'keep' or 'accept'.
     * Returns a result summary array with keys: created, updated, skipped, rejected.
     */
    public function executeWithResolutions(array $data, array $decisionMap): array;

    /**
     * Simulate an import without writing to the database.
     * Returns the same summary as execute() plus 'conflicts' and 'blocked' keys.
     * 'blocked' is true when duplicate_layer_order_in_file is detected.
     */
    public function dryRun(array $data, string $strategy = 'duplicate'): array;

    /**
     * Normalize a name for comparison: trim, collapse spaces, lowercase.
     */
    public function normalize(string $name): string;
}
