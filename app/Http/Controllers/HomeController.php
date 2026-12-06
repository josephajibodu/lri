<?php

namespace App\Http\Controllers;

use App\Support\EventTicketing;
use App\Support\SiteAsset;
use Carbon\CarbonImmutable;
use Illuminate\View\View;

class HomeController extends Controller
{
    /**
     * Show the community home page. While a sale runs on the Silent Disco Run's tickets, its countdown takes the
     * top bar. The next-run card counts down to whichever comes first: the weekly run or the Silent Disco Run.
     */
    public function __invoke(): View
    {
        $weeklyRun = config('lri.next_run');
        $weeklyRun['starts_at'] = $this->nextRunStart($weeklyRun);

        $discoRun = $this->upcomingDiscoRun();

        return view('home', [
            'nextRun' => $this->soonestRun($weeklyRun, $discoRun),
            'discoRun' => $discoRun,
            'discoRunSale' => $discoRun ? EventTicketing::now('disco-run')['sale'] : null,
            'structuredData' => $this->structuredData($weeklyRun),
        ]);
    }

    /**
     * The run for the next-run card: the Silent Disco Run, dressed as a card, when it has a date before the weekly
     * run; otherwise the weekly run. Once the disco run starts it drops out and the weekly run is back.
     *
     * @param  array<string, mixed>  $weeklyRun
     * @param  array<string, mixed>|null  $discoRun
     * @return array<string, mixed>
     */
    private function soonestRun(array $weeklyRun, ?array $discoRun): array
    {
        if (! $discoRun || ! $discoRun['starts_at'] || $discoRun['starts_at']->gte($weeklyRun['starts_at'])) {
            return $weeklyRun;
        }

        return [
            'title' => $discoRun['title'],
            'starts_at' => $discoRun['starts_at'],
            'repeats_weekly' => false,
            'venue' => $discoRun['venue'] ?? 'Ibadan',
            'address' => null,
            'map_url' => null,
            'link' => ['label' => 'Get tickets →', 'url' => route('disco-run').'#tickets'],
            'note' => collect([$discoRun['distance'] ?? null, $discoRun['tagline'] ?? null])->filter()->implode(' · '),
        ];
    }

    /**
     * When the next community run starts. A weekly run that has already started moves on a week at a time until it
     * is still to come, so the card counts down to the coming Saturday without anyone editing the date.
     *
     * @param  array{starts_at: string, timezone: string, repeats_weekly?: bool}  $nextRun
     */
    private function nextRunStart(array $nextRun): CarbonImmutable
    {
        $startsAt = CarbonImmutable::parse($nextRun['starts_at'], $nextRun['timezone']);

        if (! ($nextRun['repeats_weekly'] ?? false)) {
            return $startsAt;
        }

        while ($startsAt->isPast()) {
            $startsAt = $startsAt->addWeek();
        }

        return $startsAt;
    }

    /**
     * The Silent Disco Run to feature on the home page, or null once it has started.
     *
     * @return array<string, mixed>|null
     */
    private function upcomingDiscoRun(): ?array
    {
        $discoRun = config('lri.disco_run');
        $startsAt = $discoRun['starts_at']
            ? CarbonImmutable::parse($discoRun['starts_at'], $discoRun['timezone'])
            : null;

        if ($startsAt?->isPast()) {
            return null;
        }

        return [
            ...$discoRun,
            'starts_at' => $startsAt,
            'days_to_go' => $startsAt ? (int) CarbonImmutable::now($startsAt->timezone)->startOfDay()->diffInDays($startsAt->startOfDay()) : null,
        ];
    }

    /**
     * Describe the club, the site and the next run in schema.org terms for search engines.
     * The run is only listed while it is still to come.
     *
     * @param  array{title: string, starts_at: CarbonImmutable, venue: string, address: ?string, note: string}  $nextRun
     * @return array{'@context': string, '@graph': list<array<string, mixed>>}
     */
    private function structuredData(array $nextRun): array
    {
        $site = config('lri.site');
        $homeUrl = route('home');
        $clubId = $homeUrl.'#club';
        $address = [
            '@type' => 'PostalAddress',
            'addressLocality' => $site['locality'],
            'addressRegion' => $site['region'],
            'addressCountry' => $site['country'],
        ];

        $graph = [
            [
                '@type' => 'SportsClub',
                '@id' => $clubId,
                'name' => $site['name'],
                'alternateName' => $site['alternate_name'],
                'url' => $homeUrl,
                'logo' => SiteAsset::url('images/lri-logo.png'),
                'image' => SiteAsset::url('images/og-image.png'),
                'description' => $site['description'],
                'slogan' => $site['slogan'],
                'sport' => 'Running',
                'address' => $address,
                'areaServed' => ['@type' => 'City', 'name' => $site['locality']],
                'sameAs' => [
                    config('lri.links.instagram'),
                    config('lri.links.tiktok'),
                    config('lri.links.strava'),
                ],
            ],
            [
                '@type' => 'WebSite',
                '@id' => $homeUrl.'#website',
                'name' => $site['name'],
                'alternateName' => $site['alternate_name'],
                'url' => $homeUrl,
                'inLanguage' => 'en',
                'publisher' => ['@id' => $clubId],
            ],
        ];

        if ($nextRun['starts_at']->isFuture()) {
            $graph[] = [
                '@type' => 'SportsEvent',
                'name' => $nextRun['title'],
                'description' => $nextRun['note'],
                'startDate' => $nextRun['starts_at']->toIso8601String(),
                'eventStatus' => 'https://schema.org/EventScheduled',
                'eventAttendanceMode' => 'https://schema.org/OfflineEventAttendanceMode',
                'isAccessibleForFree' => true,
                'image' => SiteAsset::url('images/og-image.png'),
                'url' => $homeUrl.'#next',
                'location' => [
                    '@type' => 'Place',
                    'name' => $nextRun['venue'],
                    'address' => array_filter(['streetAddress' => $nextRun['address'], ...$address]),
                ],
                'organizer' => ['@id' => $clubId],
                'offers' => [
                    '@type' => 'Offer',
                    'price' => 0,
                    'priceCurrency' => 'NGN',
                    'availability' => 'https://schema.org/InStock',
                    'url' => $homeUrl.'#join',
                ],
            ];
        }

        return [
            '@context' => 'https://schema.org',
            '@graph' => $graph,
        ];
    }
}
