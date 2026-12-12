<?php

namespace App\Support\Marketplace;

final readonly class CategoryNode
{
    /** @param list<CategoryNode> $children */
    public function __construct(
        public int $id,
        public ?int $parentId,
        public string $slug,
        public string $name,
        public ?string $description,
        public ?string $imageUrl,
        public ?string $bannerUrl,
        public int $count,
        public array $children = [],
    ) {}
}