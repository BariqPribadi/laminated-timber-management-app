<?php

namespace App\Http\Controllers\Concerns;

trait BuildsImportMessage
{
    private function buildImportMessage(array $result): string
    {
        $parts = [];

        if (($result['created']    ?? 0) > 0) $parts[] = "{$result['created']} created";
        if (($result['duplicated'] ?? 0) > 0) $parts[] = "{$result['duplicated']} duplicated";
        if (($result['updated']    ?? 0) > 0) $parts[] = "{$result['updated']} overwritten";
        if (($result['skipped']    ?? 0) > 0) $parts[] = "{$result['skipped']} already up-to-date";
        if (($result['rejected']   ?? 0) > 0) $parts[] = "{$result['rejected']} rejected";

        return 'Import complete. ' . implode(', ', $parts) . '.';
    }
}
