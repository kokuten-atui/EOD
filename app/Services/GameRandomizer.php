<?php

namespace App\Services;

class GameRandomizer
{
    public function integer(int $minimum, int $maximum): int
    {
        return random_int($minimum, $maximum);
    }

    public function percentage(): float
    {
        return $this->integer(0, 1_000_000) / 10_000;
    }
}