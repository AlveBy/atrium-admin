<?php

/*
 * This file is part of Atrium (https://github.com/AlveBy/atrium).
 * Copyright (c) 2026 AlveBy. Licensed under the MIT License, see LICENSE.
 */

declare(strict_types=1);

namespace Atrium\Admin\Maps;

use Atrium\Admin\Fields\MapField;
use Atrium\Admin\Http\Controllers\AdminController;
use Atrium\Admin\Support\Assets;
use Atrium\Admin\Support\RecordUrls;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Foundation\ViteManifestNotFoundException;
use Illuminate\Support\HtmlString;
use Illuminate\View\Component;

/**
 * A map on the site, with a balloon for every place:
 *
 *     <x-atrium::map :record="$office" />
 *     <x-atrium::map :records="$stores" provider="yandex" :zoom="12" :height="480" />
 *
 * A record's point is read from its first MapField, or from the one named by
 * `field`; records without a point are left out, and with none left nothing is
 * drawn. A Pin stands for a place that is no record. The page lists the places
 * as links, which is what stays when the map cannot be drawn.
 */
final class MapComponent extends Component
{
    private const ZOOM = 15;

    private const MAX_ZOOM = 19;

    private const HEIGHT = 384;

    /** @var array<int,Pin> */
    private readonly array $pins;

    /** @var array<class-string<Model>,?string> the map field of a model */
    private array $fields = [];

    /**
     * @param  iterable<mixed,Model|Pin>  $records
     */
    public function __construct(
        private readonly Maps $maps,
        private readonly RecordUrls $urls,
        Model|Pin|null $record = null,
        iterable $records = [],
        private readonly ?string $field = null,
        private readonly ?string $provider = null,
        private readonly int $zoom = self::ZOOM,
        private readonly int $height = self::HEIGHT,
        private readonly ?string $label = null,
    ) {
        $pins = [];

        foreach ([...($record === null ? [] : [$record]), ...$records] as $one) {
            $pin = $one instanceof Pin ? $one : $this->pin($one);

            if ($pin !== null) {
                $pins[] = $pin;
            }
        }

        $this->pins = $pins;
    }

    public function shouldRender(): bool
    {
        return $this->pins !== [];
    }

    public function render(): View
    {
        return view('atrium::maps.map', [
            'pins' => $this->pins,
            'map' => [
                'map' => $this->maps->browser($this->provider),
                'zoom' => max(0, min(self::MAX_ZOOM, $this->zoom)),
                'places' => array_map(static fn (Pin $pin): array => $pin->toArray(), $this->pins),
            ],
            'height' => $this->height,
            'name' => $this->label ?? __('atrium::maps.map'),
            // Asked for by the view, once a page however many maps it has.
            'script' => $this->script(...),
        ]);
    }

    private function pin(Model $record): ?Pin
    {
        $field = $this->field ?? $this->fieldOf($record::class);

        return $field === null ? null : Pin::of($record, $field, $this->urls);
    }

    /**
     * @param  class-string<Model>  $model
     */
    private function fieldOf(string $model): ?string
    {
        if (! array_key_exists($model, $this->fields)) {
            $this->fields[$model] = null;

            foreach (method_exists($model, 'getAdministrationFields') ? AdminController::fieldsOf($model) : [] as $field) {
                if ($field instanceof MapField) {
                    $this->fields[$model] = $field->getColumn();

                    break;
                }
            }
        }

        return $this->fields[$model];
    }

    /**
     * Nothing while the assets are not published: the page keeps its list.
     */
    private function script(): HtmlString
    {
        try {
            return Assets::tags('resources/js/maps/site.js');
        } catch (ViteManifestNotFoundException $error) {
            report($error);

            return new HtmlString('');
        }
    }
}
