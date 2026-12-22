<?php

namespace FlipPlay\Models;

class User
{
    /** @var Media[] */
    private array $watchlist = [];

    public function __construct(
        private int    $id,
        private string $name,
        private string $email,
        private string $membership = 'Free',
    ) {}

    public function getName(): string { return $this->name; }
    public function getMembership(): string { return $this->membership; }

    public function addToWatchlist(Media $media): void
    {
        $exists = array_any($this->watchlist, fn($m) => $m->getId() === $media->getId());

        if ($exists) {
            echo "  \"{$media->getTitle()}\" sudah ada di watchlist.\n";
            return;
        }

        $this->watchlist[] = $media;
        echo "  \"{$media->getTitle()}\" ditambahkan ke watchlist {$this->name}.\n";
    }

    public function showWatchlist(): void
    {
        echo "\n  Watchlist {$this->name} ({$this->membership}):\n";

        if (empty($this->watchlist)) {
            echo "    (kosong)\n";
            return;
        }

        foreach ($this->watchlist as $i => $media) {
            echo "    " . ($i + 1) . ". {$media->getSummary()}\n";
        }
    }
}
