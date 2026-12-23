<?php

declare(strict_types=1);

namespace XDaisy\Tests\Blade;

use Dom\HTMLDocument;
use Illuminate\Support\Facades\Blade;
use XDaisy\Tests\TestCase;

class MetricsComponentsTest extends TestCase
{
    public function test_bento_accepts_plain_children_and_forwards_grid_and_item_attributes(): void
    {
        $page = $this->render(<<<'BLADE'
            <x-ui::bento-grid id="dashboard" columns="4" class="my-grid" grid:class="gap-2" grid:data-layout="tiles">
                <article id="plain">Plain card</article>
                <x-ui::bento-grid.item id="feature" col-span="3" row-span="2" class="featured" style="color: red">
                    <article>Featured card</article>
                </x-ui::bento-grid.item>
                <x-ui::bento-grid.item id="basic" col-span="0" />
            </x-ui::bento-grid>
            <x-ui::bento-grid id="default" />
            <x-ui::bento-grid id="two" columns="2" />
            BLADE);

        $root = $page->querySelector('#dashboard.my-grid');
        $grid = $root->querySelector('.grid.gap-2[data-layout="tiles"]');
        $this->assertFalse($root->hasAttribute('grid:class'));
        $this->assertTrue($grid->classList->contains('@min-[52rem]/bento:[--bento-columns:4]'));
        $this->assertStringContainsString('Plain card', $grid->querySelector('article#plain')->textContent);
        $feature = $grid->querySelector('#feature.featured');
        $this->assertStringContainsString('Featured card', $feature->querySelector('article')->textContent);
        $this->assertStringContainsString('--bento-col-span: 3;', $feature->getAttribute('style'));
        $this->assertStringContainsString('--bento-row-span: 2;', $feature->getAttribute('style'));
        $this->assertStringContainsString('color: red', $feature->getAttribute('style'));
        $this->assertStringContainsString('--bento-col-span: 1;', $grid->querySelector('#basic')->getAttribute('style'));
        $this->assertStringContainsString('--bento-row-span: 1;', $grid->querySelector('#basic')->getAttribute('style'));
        $this->assertTrue($page->querySelector('#default > .grid')->classList->contains('@min-[52rem]/bento:[--bento-columns:3]'));
        $this->assertTrue($page->querySelector('#two > .grid')->classList->contains('@min-[30rem]/bento:[--bento-columns:2]'));
        $this->assertFalse($page->querySelector('#two > .grid')->classList->contains('@min-[52rem]/bento:[--bento-columns:3]'));
    }

    public function test_sparkline_plots_finite_numbers_in_input_order_and_forwards_svg_parts(): void
    {
        $page = $this->render(<<<'BLADE'
            <x-ui::sparkline id="trend" class="my-trend" color="accent" aria-label="Orders peaked at midday"
                :data="[-5, '5', null, 'invalid', INF, NAN, 0]"
                line:class="plot-stroke" line:stroke-dasharray="4 2" area:class="plot-area" area:fill-opacity="0.3" />
            <x-ui::sparkline id="extreme" :data="[-PHP_FLOAT_MAX, PHP_FLOAT_MAX]" />
            BLADE);

        $svg = $page->querySelector('svg#trend.my-trend.text-accent[role="img"]');
        $this->assertSame('Orders peaked at midday', $svg->getAttribute('aria-label'));
        $this->assertSame('0 0 100 28', $svg->getAttribute('viewBox'));
        $this->assertFalse($svg->hasAttribute('line:class'));
        $line = $svg->querySelector('path.plot-stroke');
        $this->assertSame('M1.5,26.5 L50,1.5 L98.5,14', $line->getAttribute('d'));
        $this->assertSame('4 2', $line->getAttribute('stroke-dasharray'));
        $this->assertSame('0.3', $svg->querySelector('path.plot-area')->getAttribute('fill-opacity'));
        $this->assertSame('M1.5,26.5 L98.5,1.5', $page->querySelector('#extreme path[stroke]')->getAttribute('d'));
    }

    public function test_sparkline_centers_flat_and_single_series_and_supports_an_empty_slot(): void
    {
        $page = $this->render(<<<'BLADE'
            <x-ui::sparkline id="flat" :data="[3, 3, 3]" :area="false" width="70" height="20" stroke-width="2" />
            <span id="one-label">One reading</span>
            <x-ui::sparkline id="one" :data="[3]" aria-labelledby="one-label" line:data-point="single" />
            <x-ui::sparkline id="missing" :data="[null, 'unavailable']">
                <x-slot:empty><span id="empty">No samples</span></x-slot:empty>
            </x-ui::sparkline>
            BLADE);

        $flat = $page->querySelector('svg#flat[aria-hidden="true"]');
        $this->assertFalse($flat->hasAttribute('role'));
        $this->assertCount(1, $flat->querySelectorAll('path'));
        $this->assertSame('M2,10 L35,10 L68,10', $flat->querySelector('path')->getAttribute('d'));
        $one = $page->querySelector('svg#one[role="img"][aria-labelledby="one-label"]');
        $this->assertSame('50', $one->querySelector('circle[data-point="single"]')->getAttribute('cx'));
        $this->assertSame('14', $one->querySelector('circle')->getAttribute('cy'));
        $this->assertCount(0, $one->querySelectorAll('path'));
        $this->assertNull($page->getElementById('missing'));
        $this->assertSame('No samples', $page->getElementById('empty')->textContent);
    }

    public function test_meter_exposes_one_native_measurement_and_associates_label_status_and_help(): void
    {
        $page = $this->render(<<<'BLADE'
            <p id="usage-help">Includes snapshots.</p>
            <x-ui::meter id="usage" class="custom-meter" value="180" max="120" low="72" high="102" optimum="20" unit=" GB"
                label:class="forwarded-label" label:id="unused" value:class="readout"
                native:id="native-usage" native:class="custom-track" native:aria-describedby="usage-help"
                status:id="usage-status">
                <x-slot:label id="usage-label" class="slot-label">Archive use</x-slot:label>
            </x-ui::meter>
            BLADE);

        $root = $page->querySelector('#usage.custom-meter');
        $meter = $root->querySelector('meter#native-usage.custom-track.text-error');
        $this->assertCount(1, $root->querySelectorAll('meter'));
        $this->assertSame('120', $meter->getAttribute('value'));
        $this->assertSame('0', $meter->getAttribute('min'));
        $this->assertSame('120', $meter->getAttribute('max'));
        $this->assertSame('72', $meter->getAttribute('low'));
        $this->assertSame('102', $meter->getAttribute('high'));
        $this->assertSame('20', $meter->getAttribute('optimum'));
        $this->assertSame('120 GB', $meter->getAttribute('aria-valuetext'));
        $this->assertSame('usage-label', $meter->getAttribute('aria-labelledby'));
        $this->assertSame('usage-help usage-status', $meter->getAttribute('aria-describedby'));
        $this->assertFalse($meter->hasAttribute('role'));
        $this->assertSame('Archive use', $root->querySelector('#usage-label.forwarded-label.slot-label')->textContent);
        $this->assertSame('120 GB', $root->querySelector('.readout[aria-hidden="true"]')->textContent);
        $this->assertSame('Far outside target', $root->querySelector('#usage-status')->textContent);
        $this->assertFalse($root->hasAttribute('native:class'));
    }

    public function test_meter_threshold_regions_and_explicit_color_work_with_hidden_readouts(): void
    {
        $page = $this->render(<<<'BLADE'
            <x-ui::meter native:id="low-target" value="62" low="40" high="62" optimum="25" unit="%" />
            <x-ui::meter native:id="high-target" value="62" low="40" high="62" optimum="80" />
            <x-ui::meter id="middle-target" value="20" low="40" high="62" color="info" :show-value="false"
                aria-label="Water level" native:aria-valuetext="20 litres" />
            <x-ui::meter native:id="invalid-range" min="90" max="10" value="-4" />
            BLADE);

        $this->assertNotNull($page->querySelector('#low-target.text-warning[aria-valuetext="62%"]'));
        $this->assertNotNull($page->querySelector('#high-target.text-success[aria-label="Measurement"]'));
        $middle = $page->querySelector('#middle-target');
        $this->assertNotNull($middle->querySelector('meter.text-info[aria-label="Water level"][aria-valuetext="20 litres"]'));
        $this->assertStringContainsString('Outside target', $middle->textContent);
        $this->assertNull($middle->querySelector('span[aria-hidden="true"]'));
        $this->assertNotNull($page->querySelector('#invalid-range.text-primary[min="0"][max="100"][value="0"]'));
    }

    private function render(string $blade): HTMLDocument
    {
        return HTMLDocument::createFromString(Blade::render($blade), LIBXML_NOERROR);
    }
}
