<?php

namespace FlipPlay\Models;

abstract class Media
{
    public function __construct(
        protected int    $id,
        protected string $title,
        protected string $genre,
        protected float  $rating,
        protected int    $year,
    ) {}

    public function getId(): int    { return $this->id; }
    public function getTitle(): string { return $this->title; }

    abstract public function getType(): string;
    abstract public function getSummary(): string;
    abstract public function getDetail(): string;
}
