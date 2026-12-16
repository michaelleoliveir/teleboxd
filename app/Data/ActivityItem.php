<?php

namespace App\Data;

use App\Models\Review;
use App\Models\Show;
use App\Models\User;
use Carbon\CarbonImmutable;

final readonly class ActivityItem
{
    /**
     * Create a new class instance.
     */
    public function __construct(
        public string $type,
        public User $actor,
        public CarbonImmutable $occurredAt,
        public Show $show,
        public ?Review $review = null
    ) {}
}
