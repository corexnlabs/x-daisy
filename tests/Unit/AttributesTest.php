<?php

declare(strict_types=1);

namespace XDaisy\Tests\Unit;

use Illuminate\View\ComponentAttributeBag;
use PHPUnit\Framework\TestCase;
use XDaisy\Support\Attributes;

class AttributesTest extends TestCase
{
    public function test_prefixed_attributes_drop_the_prefix_without_escaping(): void
    {
        $attributes = new ComponentAttributeBag([
            'icon:class' => 'size-4',
            'icon:aria-label' => 'Save "now"',
            'class' => 'btn',
        ]);

        $icon = Attributes::prefixed($attributes, 'icon');

        $this->assertSame([
            'class' => 'size-4',
            'aria-label' => 'Save "now"',
        ], $icon->getAttributes());
    }

    public function test_icon_prefix_does_not_include_icon_end(): void
    {
        $attributes = new ComponentAttributeBag([
            'icon:class' => 'size-4',
            'icon-end:class' => 'size-3',
        ]);

        $this->assertSame(['class' => 'size-4'], Attributes::prefixed($attributes, 'icon')->getAttributes());
        $this->assertSame(['class' => 'size-3'], Attributes::prefixed($attributes, 'icon-end')->getAttributes());
    }

    public function test_later_prefix_wins_when_both_set_the_same_attribute(): void
    {
        $attributes = new ComponentAttributeBag([
            'icon-start:class' => 'size-3',
            'icon:class' => 'size-4',
        ]);

        $icon = Attributes::prefixed($attributes, 'icon-start', 'icon');

        $this->assertSame('size-4', $icon->get('class'));
    }

    public function test_prefixed_attributes_are_removed_from_the_host(): void
    {
        $attributes = new ComponentAttributeBag([
            'icon:class' => 'size-4',
            'icon-end:class' => 'size-3',
            'badge:color' => 'error',
            'class' => 'btn',
            'wire:click' => 'save',
        ]);

        $host = Attributes::exceptPrefixed($attributes, 'icon', 'icon-start', 'icon-end', 'badge', 'badge-start', 'badge-end');

        $this->assertSame([
            'class' => 'btn',
            'wire:click' => 'save',
        ], $host->getAttributes());
    }

    public function test_empty_props_are_filled_from_kebab_case_attributes(): void
    {
        $attributes = new ComponentAttributeBag([
            'color' => 'error',
            'icon-end' => 'x',
            'icon:class' => 'size-3',
        ]);

        [$props, $rest] = Attributes::promote($attributes, [
            'color' => null,
            'variant' => null,
            'iconEnd' => null,
        ]);

        $this->assertSame('error', $props['color']);
        $this->assertNull($props['variant']);
        $this->assertSame('x', $props['iconEnd']);
        $this->assertSame(['icon:class' => 'size-3'], $rest->getAttributes());
    }

    public function test_existing_prop_is_kept_when_the_bag_has_the_same_key(): void
    {
        $attributes = new ComponentAttributeBag([
            'variant' => 'soft',
        ]);

        [$props, $rest] = Attributes::promote($attributes, [
            'variant' => 'outline',
        ]);

        $this->assertSame('outline', $props['variant']);
        $this->assertSame([], $rest->getAttributes());
    }

    public function test_partition_keeps_field_directives_on_the_host(): void
    {
        $attributes = new ComponentAttributeBag([
            'class' => 'max-w-xs',
            'error' => 'Required',
            'x-model' => 'bio',
            'x-bind:error' => 'invalid',
            ':class' => 'extra',
            '@click' => 'save',
            'wire:model' => 'bio',
            'name' => 'bio',
            'placeholder' => 'Bio',
            'rows' => '4',
        ]);

        [$host, $control] = Attributes::partition($attributes);

        $this->assertSame([
            'class' => 'max-w-xs',
            'error' => 'Required',
            'x-model' => 'bio',
            'x-bind:error' => 'invalid',
            ':class' => 'extra',
            '@click' => 'save',
            'wire:model' => 'bio',
        ], $host->getAttributes());
        $this->assertSame([
            'name' => 'bio',
            'placeholder' => 'Bio',
            'rows' => '4',
        ], $control->getAttributes());
    }

    public function test_blank_bag_value_does_not_fill_a_prop(): void
    {
        $attributes = new ComponentAttributeBag([
            'color' => '',
        ]);

        [$props, $rest] = Attributes::promote($attributes, [
            'color' => null,
        ]);

        $this->assertNull($props['color']);
        $this->assertSame([], $rest->getAttributes());
    }
}
