<?php

namespace App\Support;

final class PublicSiteNavigation
{
    /**
     * Resolve the public main navigation from the shared site setting.
     *
     * Navigation entries are stored as relative paths (for example /schools),
     * while route() produces absolute URLs. Match on normalized paths so the
     * public site and the separate dashboard sign-in render the same menu.
     *
     * @return array<int, array{label: string, path: string, url: string}>
     */
    public static function items(?string $savedValue): array
    {
        $defaults = collect([
            ['label' => 'Home', 'path' => '/', 'url' => route('home')],
            ['label' => 'Schools', 'path' => '/schools', 'url' => route('schools.index')],
            ['label' => 'Compare', 'path' => '/compare', 'url' => route('compare')],
            ['label' => 'Scholarships', 'path' => '/scholarships', 'url' => route('scholarships.index')],
            ['label' => 'News', 'path' => '/news', 'url' => route('news.index')],
            ['label' => 'Jobs', 'path' => '/jobs', 'url' => route('jobs.index')],
            ['label' => 'Events', 'path' => '/events', 'url' => route('events.index')],
            ['label' => 'Blogs', 'path' => '/articles', 'url' => route('articles.index')],
        ])->keyBy('path');

        $decoded = json_decode((string) $savedValue, true);
        if (! is_array($decoded) || $decoded === []) {
            return $defaults->values()->all();
        }

        $allowedHosts = array_filter([
            strtolower((string) request()->getHost()),
            strtolower((string) parse_url((string) config('app.url'), PHP_URL_HOST)),
        ]);

        $items = collect($decoded)
            ->filter(fn ($entry) => is_array($entry))
            ->map(function (array $entry) use ($defaults, $allowedHosts) {
                if (! filter_var($entry['enabled'] ?? true, FILTER_VALIDATE_BOOLEAN)) {
                    return null;
                }

                $hrefValue = $entry['href'] ?? null;
                if (! is_string($hrefValue) || trim($hrefValue) === '') {
                    return null;
                }

                $href = trim($hrefValue);

                $parts = parse_url($href);
                if (! is_array($parts)) {
                    return null;
                }

                if (isset($parts['host']) && ! in_array(strtolower($parts['host']), $allowedHosts, true)) {
                    return null;
                }

                if (isset($parts['scheme']) && ! in_array(strtolower($parts['scheme']), ['http', 'https'], true)) {
                    return null;
                }

                $path = '/'.trim((string) ($parts['path'] ?? '/'), '/');
                $path = $path === '//' ? '/' : $path;
                $default = $defaults->get($path);

                if (! $default) {
                    return null;
                }

                $labelValue = $entry['label'] ?? null;
                $label = is_string($labelValue) ? trim(strip_tags($labelValue)) : '';

                return [
                    'label' => $label !== '' ? mb_substr($label, 0, 50) : $default['label'],
                    'path' => $default['path'],
                    'url' => $default['url'],
                ];
            })
            ->filter()
            ->unique('path')
            ->values();

        // Jobs has always been part of the public homepage navigation, but older
        // saved navigation JSON did not include it. Keep it in the shared shell
        // unless the administrator has explicitly configured it as disabled.
        $jobsIsConfigured = collect($decoded)->contains(function ($entry) {
            if (! is_array($entry)) {
                return false;
            }

            $href = $entry['href'] ?? null;
            if (! is_string($href)) {
                return false;
            }

            $parts = parse_url(trim($href));
            return is_array($parts) && ('/'.trim((string) ($parts['path'] ?? '/'), '/')) === '/jobs';
        });

        if (! $jobsIsConfigured && ! $items->contains(fn (array $item) => $item['path'] === '/jobs')) {
            $jobs = $defaults->get('/jobs');
            $eventsIndex = $items->search(fn (array $item) => $item['path'] === '/events');

            if ($eventsIndex === false) {
                $items->push($jobs);
            } else {
                $items->splice($eventsIndex, 0, [$jobs]);
            }
        }

        return $items->all();
    }
}
