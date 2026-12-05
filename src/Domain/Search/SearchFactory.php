<?php

namespace App\Domain\Search;

use App\Repository\CollectiveRepository;
use App\Repository\RegionRepository;
use App\Repository\TrackKindRepository;
use App\Repository\TrackTagRepository;
use App\Repository\YearRepository;
use App\Entity\Interface\PersistedEntityInterface;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Symfony\Component\PropertyAccess\PropertyAccessor;

readonly class SearchFactory
{
    private PropertyAccessor $propertyAccessor;

    /** @var array<string, TrackTagRepository|TrackKindRepository|CollectiveRepository|RegionRepository|YearRepository> */
    private array $repositories;

    public function __construct(
        TrackTagRepository $trackTagRepository,
        TrackKindRepository $trackKindRepository,
        CollectiveRepository $collectiveRepository,
        YearRepository $yearRepository,
        RegionRepository $regionRepository,
    ) {
        $this->propertyAccessor = new PropertyAccessor();
        $this->repositories = [
            'tags' => $trackTagRepository,
            'kinds' => $trackKindRepository,
            'collectives' => $collectiveRepository,
            'regions' => $regionRepository,
            'years' => $yearRepository,
        ];
    }

    /** @param array<string, mixed[]|bool|float|int|string> $params */
    public function create(array $params, ?bool $loadMore = false): Search
    {
        $search = new Search($loadMore);

        foreach ($params as $key => $value) {
            if (in_array($key, ['tags', 'kinds', 'collectives', 'regions', 'years'], true) && is_string($value)) {
                $search->$key = $this->idsStringToEntityCollection($key, $value);
            } elseif (!is_array($value)) {
                $this->propertyAccessor->setValue($search, $key, (string) $value);
            }
        }

        return $search;
    }

    /** @return Collection<int, PersistedEntityInterface> */
    private function idsStringToEntityCollection(string $key, string $stringValue): Collection
    {
        /** @var list<PersistedEntityInterface> $entities */
        $entities = [];
        foreach (explode(',', $stringValue) as $id) {
            // Unknown ids come from user-edited URLs: skip them instead of storing null.
            if ($entity = $this->repositories[$key]->find((int) $id)) {
                $entities[] = $entity;
            }
        }

        return new ArrayCollection($entities);
    }
}
