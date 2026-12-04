<?php

namespace App\Support;

use Illuminate\Support\Str;

/**
 * Per-page SEO meta: title, description, OG/Twitter, canonical, hreflang and JSON-LD.
 * Anything left blank falls back to the defaults from Settings.
 */
class Seo
{
    public ?string $title = null;

    public ?string $description = null;

    public ?string $keywords = null;

    public ?string $image = null;

    public ?string $canonical = null;

    public string $type = 'website';

    public array $alternates = [];

    public array $jsonLd = [];

    public array $extraMeta = [];

    public bool $noindex = false;

    public static function make(array $attributes = []): self
    {
        $seo = new self;
        foreach ($attributes as $k => $v) {
            $seo->{$k} = $v;
        }

        return $seo;
    }

    public function fullTitle(): string
    {
        $site = site_name();
        if (! $this->title) {
            return setting('default_seo_title') ?: $site;
        }

        return Str::limit($this->title, 70, '…').' | '.$site;
    }

    public function metaDescription(): string
    {
        return Str::limit(strip_tags($this->description ?: setting('default_seo_description')), 160);
    }

    public function imageUrl(): string
    {
        return $this->image ?: (setting('logo') ? storage_url(setting('logo')) : asset('images/og-default.png'));
    }

    public function canonicalUrl(): string
    {
        return $this->canonical ?: url()->current();
    }

    public function breadcrumbs(array $items): self
    {
        $this->jsonLd[] = [
            '@context' => 'https://schema.org',
            '@type' => 'BreadcrumbList',
            'itemListElement' => collect($items)->values()->map(fn ($item, $i) => [
                '@type' => 'ListItem',
                'position' => $i + 1,
                'name' => $item['name'],
                'item' => $item['url'],
            ])->all(),
        ];

        return $this;
    }

    public static function organization(): array
    {
        return [
            '@context' => 'https://schema.org',
            '@type' => 'NewsMediaOrganization',
            'name' => setting('site_name_en'),
            'alternateName' => setting('site_name_bn'),
            'url' => url('/'),
            'logo' => ['@type' => 'ImageObject', 'url' => setting('logo') ? storage_url(setting('logo')) : asset('images/logo.svg')],
            'sameAs' => array_values(array_filter([setting('social_facebook'), setting('social_youtube'), setting('social_twitter'), setting('social_linkedin')])),
            'address' => ['@type' => 'PostalAddress', 'streetAddress' => setting('address'), 'addressCountry' => 'BD'],
            'telephone' => setting('phone'),
            'email' => setting('email'),
        ];
    }

    public static function website(): array
    {
        return [
            '@context' => 'https://schema.org',
            '@type' => 'WebSite',
            'name' => site_name(),
            'url' => url('/'),
            'inLanguage' => is_bn() ? 'bn-BD' : 'en',
            'potentialAction' => [
                '@type' => 'SearchAction',
                'target' => ['@type' => 'EntryPoint', 'urlTemplate' => lroute('search').'?q={search_term_string}'],
                'query-input' => 'required name=search_term_string',
            ],
        ];
    }
}
