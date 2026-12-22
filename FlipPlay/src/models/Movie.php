<?php

namespace FlipPlay\Models;

class Movie extends Media
{
    public function __construct(
        int    $id,
        string $title,
        string $genre,
        float  $rating,
        int    $year,
        private string $country,
        private int    $episodes,
        private string $status,
    ) {
        parent::__construct($id, $title, $genre, $rating, $year);
    }

    public function getType(): string
    {
        return $this->country === 'Korea' ? 'Drakor' : 'Film';
    }

    public function getSummary(): string
    {
        return "[{$this->getType()}] {$this->title} ({$this->year}) | {$this->genre} | {$this->rating}";
    }

    public function getDetail(): string
    {
        return "  Judul   : {$this->title}\n"
             . "  Tipe    : {$this->getType()}\n"
             . "  Genre   : {$this->genre}\n"
             . "  Negara  : {$this->country}\n"
             . "  Episode : {$this->episodes}\n"
             . "  Status  : {$this->status}\n"
             . "  Rating  : {$this->rating}/10\n"
             . "  Tahun   : {$this->year}";
    }
}
