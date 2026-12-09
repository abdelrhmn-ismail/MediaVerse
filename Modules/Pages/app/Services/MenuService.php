<?php

declare(strict_types=1);

namespace Modules\Pages\Services;

use Illuminate\Validation\ValidationException;
use Modules\Articles\Models\Category;
use Modules\Articles\Repositories\Contracts\CategoryRepositoryInterface;
use Modules\Core\Support\ContentCache;
use Modules\Pages\Enums\MenuItemType;
use Modules\Pages\Enums\MenuLocation;
use Modules\Pages\Models\MenuItem;
use Modules\Pages\Repositories\Contracts\MenuItemRepositoryInterface;
use Modules\Pages\Repositories\Contracts\PageRepositoryInterface;
use Modules\Pages\Support\MenuLink;

/**
 * The header and footer menus of a site.
 *
 * Public side: ready menu trees (list of MenuLink) for the themes, cached per site (ContentCache,
 * flushed when a menu, page or category changes). Links to a page that is not live or a category
 * that is not active are left out. A menu that has no links yet shows the main categories,
 * as the themes did before menus existed.
 *
 * Admin side: the Navigation screen edits a whole menu at once (formState() / save()).
 */
class MenuService
{
    public function __construct(
        protected MenuItemRepositoryInterface $items,
        protected PageRepositoryInterface $pages,
        protected CategoryRepositoryInterface $categories,
    ) {
    }

    /** @return list<MenuLink> */
    public function header(): array
    {
        return $this->links(MenuLocation::Header);
    }

    /** @return list<MenuLink> */
    public function footer(): array
    {
        return $this->links(MenuLocation::Footer);
    }

    /**
     * A menu as Navigation form rows: label, type, category_id / page_id / url, flags, children.
     *
     * @return list<array<string, mixed>>
     */
    public function formState(MenuLocation $location): array
    {
        return $this->items->tree($location)
            ->map(fn (MenuItem $item): array => $this->row($item) + [
                'children' => $item->children->map(fn (MenuItem $child): array => $this->row($child))->values()->all(),
            ])
            ->values()
            ->all();
    }

    /**
     * Replace a whole menu with the given rows (the order of the rows is the order of the links).
     *
     * @param  array<array-key, array<string, mixed>>  $rows
     */
    public function save(MenuLocation $location, array $rows): void
    {
        $this->saveAll([$location->value => $rows]);
    }

    /**
     * Replace several menus at once ("header" => rows, "footer" => rows). Every menu is checked
     * before anything is saved, so one wrong link leaves all menus as they were.
     *
     * @param  array<string, array<array-key, array<string, mixed>>>  $menus
     */
    public function saveAll(array $menus): void
    {
        $prepared = [];

        foreach (MenuLocation::cases() as $location) {
            if (array_key_exists($location->value, $menus)) {
                $prepared[$location->value] = $this->prepare($location, (array) $menus[$location->value]);
            }
        }

        foreach ($prepared as $location => $items) {
            $this->items->replace(MenuLocation::from($location), $items);
        }

        ContentCache::flush();
    }

    /**
     * @param  array<array-key, array<string, mixed>>  $rows
     * @return list<array<string, mixed>>
     */
    protected function prepare(MenuLocation $location, array $rows): array
    {
        $items = [];

        foreach (array_values($rows) as $i => $row) {
            $item = $this->normalize($row, "{$location->value}.{$i}");
            $children = array_values($row['children'] ?? []);

            if ($children !== [] && ! $location->allowsChildren()) {
                throw ValidationException::withMessages([$location->value => __('pages.errors.footer_links_cannot_have_sub_links')]);
            }

            $item['children'] = array_map(
                fn (array $child, int $j): array => $this->normalize($child, "{$location->value}.{$i}.children.{$j}"),
                $children,
                array_keys($children),
            );

            $items[] = $item;
        }

        return $items;
    }

    /** Categories for the link picker: id => "Crypto › Bitcoin". @return array<int, string> */
    public function categoryOptions(): array
    {
        $options = [];

        foreach ($this->categories->tree() as $root) {
            $options[$root->id] = $root->name;

            foreach ($root->children as $child) {
                $options[$child->id] = $root->name.' › '.$child->name;
            }
        }

        return $options;
    }

    /** Pages for the link picker: id => title. @return array<int, string> */
    public function pageOptions(): array
    {
        return $this->pages->titles();
    }

    /** @return list<MenuLink> */
    protected function links(MenuLocation $location): array
    {
        $links = ContentCache::remember("menu_{$location->value}", fn (): array => array_map(
            fn (MenuLink $link): array => $link->toArray(),
            $this->build($location),
        ));

        return array_map(fn (array $link): MenuLink => MenuLink::fromArray($link), $links);
    }

    /** @return list<MenuLink> */
    protected function build(MenuLocation $location): array
    {
        $items = $this->items->tree($location, activeOnly: true);

        if ($items->isEmpty()) {
            return $this->items->hasAny($location) ? [] : $this->fallback($location);
        }

        $categories = $this->categoryTargets();
        $pages = $this->pages->liveByIds($items->flatMap(fn (MenuItem $item) => [$item, ...$item->children])
            ->where('type', MenuItemType::Page)->pluck('target_id')->filter()->unique()->values()->all());

        $resolve = function (MenuItem $item) use ($categories, $pages): ?array {
            return match ($item->type) {
                MenuItemType::Category => $categories[$item->target_id] ?? null,
                MenuItemType::Page => ($page = $pages->get($item->target_id)) ? [$page->title, $page->url()] : null,
                MenuItemType::Url => filled($item->url) ? [$item->label ?? $item->url, $item->url] : null,
            };
        };

        $links = [];

        foreach ($items as $item) {
            if (($target = $resolve($item)) === null) {
                continue;
            }

            $children = [];

            foreach ($item->children as $child) {
                if (($childTarget = $resolve($child)) !== null) {
                    $children[] = new MenuLink($child->label ?: $childTarget[0], $childTarget[1], $child->open_in_new_tab);
                }
            }

            $links[] = new MenuLink($item->label ?: $target[0], $target[1], $item->open_in_new_tab, $children);
        }

        return $links;
    }

    /** Before a menu has links: the main categories (with their sub-categories in the header). @return list<MenuLink> */
    protected function fallback(MenuLocation $location): array
    {
        return $this->categories->menu()
            ->map(fn (Category $root): MenuLink => new MenuLink(
                $root->name,
                '/'.$root->slug,
                children: $location->allowsChildren()
                    ? $root->children->map(fn (Category $child): MenuLink => new MenuLink($child->name, '/'.$root->slug.'/'.$child->slug))->values()->all()
                    : [],
            ))
            ->values()
            ->all();
    }

    /** Active categories: id => [name, url]. @return array<int, array{0: string, 1: string}> */
    protected function categoryTargets(): array
    {
        $targets = [];

        foreach ($this->categories->tree(activeOnly: true) as $root) {
            $targets[$root->id] = [$root->name, '/'.$root->slug];

            foreach ($root->children as $child) {
                $targets[$child->id] = [$child->name, '/'.$root->slug.'/'.$child->slug];
            }
        }

        return $targets;
    }

    /** @return array<string, mixed> */
    protected function row(MenuItem $item): array
    {
        return [
            'label' => $item->label,
            'type' => $item->type->value,
            'category_id' => $item->type === MenuItemType::Category ? $item->target_id : null,
            'page_id' => $item->type === MenuItemType::Page ? $item->target_id : null,
            'url' => $item->url,
            'open_in_new_tab' => $item->open_in_new_tab,
            'is_active' => $item->is_active,
        ];
    }

    /**
     * One form row as menu_items attributes. Checks that the link points somewhere valid.
     *
     * @param  array<string, mixed>  $row
     * @return array<string, mixed>
     */
    protected function normalize(array $row, string $key): array
    {
        $type = $row['type'] ?? null;
        $type = $type instanceof MenuItemType ? $type : MenuItemType::tryFrom((string) $type);
        $label = trim((string) ($row['label'] ?? '')) ?: null;
        $targetId = null;
        $url = null;

        switch ($type) {
            case MenuItemType::Category:
                $targetId = (int) ($row['category_id'] ?? 0);

                if ($this->categories->find($targetId) === null) {
                    throw ValidationException::withMessages(["{$key}.category_id" => __('pages.errors.pick_category')]);
                }
                break;

            case MenuItemType::Page:
                $targetId = (int) ($row['page_id'] ?? 0);

                if ($this->pages->find($targetId) === null) {
                    throw ValidationException::withMessages(["{$key}.page_id" => __('pages.errors.pick_page')]);
                }
                break;

            case MenuItemType::Url:
                $url = trim((string) ($row['url'] ?? ''));

                if (! $this->isValidUrl($url)) {
                    throw ValidationException::withMessages(["{$key}.url" => __('pages.errors.enter_full_url_https_path_site')]);
                }

                if ($label === null) {
                    throw ValidationException::withMessages(["{$key}.label" => __('pages.errors.custom_link_needs_label')]);
                }
                break;

            default:
                throw ValidationException::withMessages(["{$key}.type" => __('pages.errors.pick_what_link_points')]);
        }

        return [
            'label' => $label,
            'type' => $type,
            'target_id' => $targetId,
            'url' => $url,
            'open_in_new_tab' => (bool) ($row['open_in_new_tab'] ?? false),
            'is_active' => (bool) ($row['is_active'] ?? true),
        ];
    }

    /** A path on the site ("/deals"), an anchor, or an http(s) / mailto / tel link. Never "javascript:". */
    protected function isValidUrl(string $url): bool
    {
        if ($url === '' || mb_strlen($url) > 2048) {
            return false;
        }

        if (str_starts_with($url, '/') && ! str_starts_with($url, '//')) {
            return true;
        }

        if (str_starts_with($url, '#')) {
            return true;
        }

        if (preg_match('/^(mailto|tel):\S+$/i', $url) === 1) {
            return true;
        }

        return filter_var($url, FILTER_VALIDATE_URL) !== false && in_array(strtolower((string) parse_url($url, PHP_URL_SCHEME)), ['http', 'https'], true);
    }
}
