<?php

namespace FlipPlay\Models;

class Manga extends Media
{
    public function __construct(
        int    $id,
        string $title,
        string $genre,
        float  $rating,
        int    $year,
        private string $author,
        private int    $chapters,
        private string $status,
    ) {
        parent::__construct($id, $title, $genre, $rating, $year);
    }

    public function getType(): string { return 'Manga'; }

    public function getSummary(): string
    {
        return "[Manga] {$this->title} ({$this->year}) | {$this->genre} | {$this->rating}";
    }

    public function getDetail(): string
    {
        return "  Judul   : {$this->title}\n"
             . "  Tipe    : Manga\n"
             . "  Genre   : {$this->genre}\n"
             . "  Author  : {$this->author}\n"
             . "  Chapter : {$this->chapters}\n"
             . "  Status  : {$this->status}\n"
             . "  Rating  : {$this->rating}/10\n"
             . "  Tahun   : {$this->year}";
    }
}
