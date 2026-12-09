<?php

namespace App\Services\Cab\Academy;

use App\Services\Cab\CabApiClient;

class LaboratoriesService
{
    public function __construct(
        private CabApiClient $client,
        private LaboratoriesDataMapper $mapper,
    ) {}

    public function isEnabled(): bool
    {
        return (bool) config('cab.enabled')
            && trim((string) config('cab.endpoints.laboratories')) !== '';
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function list(): array
    {
        return $this->liveList();
    }

    /**
     * @return array<string, mixed>|null
     */
    public function find(string $slugOrId): ?array
    {
        $key = trim($slugOrId);

        if ($key === '') {
            return null;
        }

        return $this->liveFind($key);
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    private function liveList(): array
    {
        if (! $this->isEnabled()) {
            return [];
        }

        $rows = $this->client->getAbsolute($this->endpoint(), fresh: true);

        return $this->mapper->mapList($rows);
    }

    /**
     * @return array<string, mixed>|null
     */
    private function liveFind(string $key): ?array
    {
        if (! $this->isEnabled()) {
            return null;
        }

        $row = $this->client->getAbsoluteOne(
            $this->endpoint().'/'.rawurlencode($key),
            fresh: true,
        );

        if (! is_array($row) || array_is_list($row)) {
            return null;
        }

        return $this->mapper->mapDetail($row);
    }

    private function endpoint(): string
    {
        return rtrim((string) config('cab.endpoints.laboratories'), '/');
    }
}
