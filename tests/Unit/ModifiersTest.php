<?php

declare(strict_types=1);

namespace XDaisy\Tests\Unit;

use InvalidArgumentException;
use PHPUnit\Framework\TestCase;
use XDaisy\Support\Icon;
use XDaisy\Support\Modifiers;

class ModifiersTest extends TestCase
{
    public function test_badge_classes_include_one_modifier_from_each_category(): void
    {
        $this->assertSame(
            ['daisy-badge', 'daisy-badge-primary', 'daisy-badge-soft', 'daisy-badge-sm'],
            Modifiers::badge('primary', 'soft', 'sm'),
        );
    }

    public function test_badge_omits_the_default_size_when_size_is_empty(): void
    {
        $this->assertSame(['daisy-badge'], Modifiers::badge(null, null, null));
        $this->assertSame(['daisy-badge'], Modifiers::badge('', '', ''));
    }

    public function test_button_classes_include_color_style_size_and_extras(): void
    {
        $this->assertSame(
            ['daisy-btn', 'daisy-btn-primary', 'daisy-btn-outline', 'daisy-btn-sm', 'daisy-btn-square', 'daisy-btn-wide', 'daisy-btn-block', 'daisy-btn-active', 'daisy-btn-disabled'],
            Modifiers::button('primary', 'outline', 'sm', 'square', true, true, true, true),
        );
    }

    public function test_button_omits_optional_modifiers(): void
    {
        $this->assertSame(
            ['daisy-btn'],
            Modifiers::button(null, null, null, null, false, false, false, false),
        );
    }

    public function test_unknown_color_is_rejected(): void
    {
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('primry');

        Modifiers::badge('primry', null, null);
    }

    public function test_input_classes_include_color_variant_and_size(): void
    {
        $this->assertSame(
            ['daisy-input', 'daisy-input-primary', 'daisy-input-ghost', 'daisy-input-sm'],
            Modifiers::input('primary', 'ghost', 'sm'),
        );
    }

    public function test_input_omits_optional_modifiers(): void
    {
        $this->assertSame(['daisy-input'], Modifiers::input(null, null, null));
        $this->assertSame(['daisy-input'], Modifiers::input('', '', ''));
    }

    public function test_unknown_input_variant_is_rejected(): void
    {
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('outline');

        Modifiers::input(null, 'outline', null);
    }

    public function test_textarea_select_and_file_classes_include_color_variant_and_size(): void
    {
        $this->assertSame(
            ['daisy-textarea', 'daisy-textarea-primary', 'daisy-textarea-ghost', 'daisy-textarea-sm'],
            Modifiers::textarea('primary', 'ghost', 'sm'),
        );
        $this->assertSame(
            ['daisy-select', 'daisy-select-error', 'daisy-select-ghost', 'daisy-select-lg'],
            Modifiers::select('error', 'ghost', 'lg'),
        );
        $this->assertSame(
            ['daisy-file-input', 'daisy-file-input-neutral', 'daisy-file-input-ghost', 'daisy-file-input-xs'],
            Modifiers::file('neutral', 'ghost', 'xs'),
        );
    }

    public function test_choice_controls_include_color_and_size(): void
    {
        $this->assertSame(['daisy-checkbox', 'daisy-checkbox-primary', 'daisy-checkbox-sm'], Modifiers::checkbox('primary', 'sm'));
        $this->assertSame(['daisy-radio', 'daisy-radio-accent', 'daisy-radio-lg'], Modifiers::radio('accent', 'lg'));
        $this->assertSame(['daisy-toggle', 'daisy-toggle-error', 'daisy-toggle-xs'], Modifiers::toggle('error', 'xs'));
        $this->assertSame(['daisy-checkbox'], Modifiers::checkbox(null, null));
    }

    public function test_range_adds_vertical_only_when_requested(): void
    {
        $this->assertSame(['daisy-range', 'daisy-range-primary', 'daisy-range-md'], Modifiers::range('primary', 'md', false));
        $this->assertSame(['daisy-range', 'daisy-range-primary', 'daisy-range-md', 'daisy-range-vertical'], Modifiers::range('primary', 'md', true));
    }

    public function test_progress_includes_color_only(): void
    {
        $this->assertSame(['daisy-progress', 'daisy-progress-primary'], Modifiers::progress('primary'));
        $this->assertSame(['daisy-progress'], Modifiers::progress(null));
    }

    public function test_unknown_textarea_variant_is_rejected(): void
    {
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('outline');

        Modifiers::textarea(null, 'outline', null);
    }

    public function test_unknown_button_variant_is_rejected(): void
    {
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('solid');

        Modifiers::button(null, 'solid', null, null, false, false, false, false);
    }

    public function test_icon_defaults_to_tabler(): void
    {
        $this->assertSame('i-tabler-plus', Icon::className('plus'));
        $this->assertSame('i-tabler-arrow-right', Icon::className(' arrow-right '));
    }

    public function test_icon_accepts_a_collection_prefix(): void
    {
        $this->assertSame('i-lucide-check', Icon::className('lucide:check'));
    }

    public function test_icon_rejects_an_empty_or_unsafe_name(): void
    {
        $this->expectException(InvalidArgumentException::class);

        Icon::className('plus home');
    }
}
