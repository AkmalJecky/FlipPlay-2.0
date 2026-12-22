<?php

namespace FlipPlay\Services;

use FlipPlay\Models\Media;

class MediaLibrary
{
    /** @var Media[] */
    private array $items = [];

    public function add(Media $media): void
    {
        $this->items[$media->getId()] = $media;
        echo "  + [{$media->getType()}] \"{$media->getTitle()}\" ditambahkan ke library.\n";
    }

    public function showAll(): void
    {
        echo "\nDaftar Media FlipPlay:\n";
        foreach ($this->items as $i => $media) {
            echo "  {$i}. {$media->getSummary()}\n";
        }
    }

    public function search(string $keyword): void
    {
        $keyword = strtolower($keyword);
        $results = array_values(array_filter(
            $this->items,
            fn($m) => str_contains(strtolower($m->getTitle()), $keyword)
        ));

        echo "\nHasil pencarian \"{$keyword}\":\n";

        if (empty($results)) {
            echo "  Tidak ditemukan.\n";
            return;
        }

        foreach ($results as $i => $media) {
            echo "  " . ($i + 1) . ". {$media->getSummary()}\n";
        }
    }

    public function showDetail(int $id): void
    {
        $media = $this->items[$id] ?? null;

        if ($media === null) {
            echo "  Media ID {$id} tidak ditemukan.\n";
            return;
        }

        echo "\n--- Detail Media ---\n";
        echo $media->getDetail() . "\n";
        echo "--------------------\n";
    }

    public function find(int $id): ?Media
    {
        return $this->items[$id] ?? null;
    }
}
