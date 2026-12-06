<?php

/*
 * This file is part of Atrium (https://github.com/AlveBy/atrium).
 * Copyright (c) 2026 AlveBy. Licensed under the MIT License, see LICENSE.
 */

declare(strict_types=1);

namespace Atrium\Admin\Dashboard\Gadgets;

use Atrium\Admin\Dashboard\FirstStep;
use Atrium\Admin\Dashboard\Gadget;
use Atrium\Admin\Facades\Hook;
use Atrium\Admin\Support\Sites;
use Throwable;

/**
 * "First steps": what a new site still needs, each step with the screen
 * where it is done, and how many are done. The steps are registered in
 * `atrium.ui.first-steps`; this administrator sees those they can do. Once
 * all of them are done the tile is gone, and an administrator may hide it
 * sooner (the page remembers that in the browser, for each site).
 */
final class FirstStepsGadget extends Gadget
{
    /** @var list<array{key:string,label:string,where:string,url:string,done:bool}>|null */
    private ?array $steps = null;

    public function component(): string
    {
        return 'FirstStepsGadget';
    }

    public function title(): string
    {
        return (string) $this->option('title', __('atrium::dashboard.first_steps.title'));
    }

    public function isVisible(): bool
    {
        $steps = $this->steps();

        return parent::isVisible() && $steps !== [] && $this->doneCount($steps) < count($steps);
    }

    public function data(): array
    {
        $steps = $this->steps();

        return [
            'steps' => $steps,
            'done' => $this->doneCount($steps),
            'site' => app(Sites::class)->current()->id,
        ];
    }

    /**
     * @return list<array{key:string,label:string,where:string,url:string,done:bool}>
     */
    private function steps(): array
    {
        if ($this->steps !== null) {
            return $this->steps;
        }

        $this->steps = [];

        foreach (Hook::registered('atrium.ui.first-steps') as $key => $class) {
            $step = $this->step($class);

            if ($step !== null) {
                $this->steps[] = ['key' => (string) $key] + $step;
            }
        }

        return $this->steps;
    }

    /**
     * A step as the tile shows it, or null when it is not a step, this
     * administrator cannot do it, or it breaks: one step must not take the
     * tile down.
     *
     * @return array{label:string,where:string,url:string,done:bool}|null
     */
    private function step(mixed $class): ?array
    {
        if (! is_string($class) || ! is_subclass_of($class, FirstStep::class)) {
            return null;
        }

        try {
            $step = app($class)->toArray();
        } catch (Throwable $e) {
            report($e);

            return null;
        }

        if ($step['url'] === null) {
            return null;
        }

        return ['label' => $step['label'], 'where' => $step['where'], 'url' => $step['url'], 'done' => $step['done']];
    }

    /**
     * @param  list<array{done:bool}>  $steps
     */
    private function doneCount(array $steps): int
    {
        return count(array_filter($steps, static fn (array $step): bool => $step['done']));
    }
}
