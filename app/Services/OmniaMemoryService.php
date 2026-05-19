<?php

namespace App\Services;

use App\Models\OmniaMemory;
use Illuminate\Support\Collection;

class OmniaMemoryService
{
    public function remember(
        string $key,
        string $value,
        string $type = 'general',
        int $importance = 1,
        ?string $source = 'user'
    ): OmniaMemory {
        return OmniaMemory::query()->updateOrCreate(
            ['key' => $key],
            [
                'value' => $value,
                'type' => $type,
                'importance' => max(1, min(5, $importance)),
                'source' => $source,
            ]
        );
    }

    public function forget(string $key): bool
    {
        return (bool) OmniaMemory::query()
            ->where('key', $key)
            ->delete();
    }

    public function importantMemories(int $limit = 20): Collection
    {
        return OmniaMemory::query()
            ->orderByDesc('importance')
            ->orderByDesc('updated_at')
            ->limit($limit)
            ->get();
    }

    public function contextForAi(int $limit = 20): string
    {
        $memories = $this->importantMemories($limit);

        if ($memories->isEmpty()) {
            return 'Nessuna memoria importante salvata.';
        }

        return $memories
            ->map(fn (OmniaMemory $memory) => "- {$memory->key}: {$memory->value}")
            ->implode("\n");
    }
}