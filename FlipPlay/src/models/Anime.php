<?php

namespace FlipPlay\Models;

class Anime extends Media
{
    public function __construct(
        int    $id,
        string $title,
        string $genre,
        float  $rating,
        int    $year,
        private string $studio,
        private int    $episodes,
        private string $status,
    ) {
        parent::__construct($id, $title, $genre, $rating, $year);
    }
    
    public function getType(): string { return 'Anime'; }

    public function getSummary(): string
    {
        return "[Anime] {$this->title} ({$this->year}) | {$this->genre} | {$this->rating}";
    }

    public function getDetail(): string
    {
        return "  Judul   : {$this->title}\n"
             . "  Tipe    : Anime\n"
             . "  Genre   : {$this->genre}\n"
             . "  Studio  : {$this->studio}\n"
             . "  Episode : {$this->episodes}\n"
             . "  Status  : {$this->status}\n"
             . "  Rating  : {$this->rating}/10\n"
             . "  Tahun   : {$this->year}";
    }
}
