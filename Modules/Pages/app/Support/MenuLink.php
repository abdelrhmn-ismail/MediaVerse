<?php

declare(strict_types=1);

namespace Modules\Pages\Support;

/**
 * One link of a ready-to-print menu ($headerMenu / $footerMenu in theme views).
 */
final readonly class MenuLink
{
    /**
     * @param  list<MenuLink>  $children  only header links have children (one level)
     */
    public function __construct(
        public string $label,
        public string $url,
        public bool $newTab = false,
        public array $children = [],
    ) {
    }

    public function hasChildren(): bool
    {
        return $this->children !== [];
    }

    /** @return array{label: string, url: string, new_tab: bool, children: list<array>} */
    public function toArray(): array
    {
        return [
            'label' => $this->label,
            'url' => $this->url,
            'new_tab' => $this->newTab,
            'children' => array_map(fn (MenuLink $child): array => $child->toArray(), $this->children),
        ];
    }

    /** @param  array{label: string, url: string, new_tab?: bool, children?: list<array>}  $data */
    public static function fromArray(array $data): self
    {
        return new self(
            label: $data['label'],
            url: $data['url'],
            newTab: (bool) ($data['new_tab'] ?? false),
            children: array_map(fn (array $child): self => self::fromArray($child), $data['children'] ?? []),
        );
    }
}
