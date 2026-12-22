# x-daisy

x-daisy is a Blade component library styled with DaisyUI. This migration version uses the fixed `daisy-` prefix so its components can share pages with Bootstrap 4.

## Laravel and Tailwind 4 setup

Use the DaisyUI setting below. The package views supply the component classes, including variants that are assembled from Blade props. The example paths are relative to `resources/css/app.css`.

```css
@import "tailwindcss";
@import "../../vendor/x-as/x-daisy/resources/css/dialog.css";
@import "../../vendor/x-as/x-daisy/resources/css/panel.css";
@import "../../vendor/x-as/x-daisy/resources/css/tooltip.css";
@import "../../vendor/x-as/x-daisy/resources/css/text-field.css";

@plugin "daisyui" {
    prefix: "daisy-";
}
@plugin "@egoist/tailwindcss-icons";

@source "../../vendor/x-as/x-daisy/resources/views/**/*.blade.php";
@source "../../storage/framework/x-daisy.html";
```

Add the icon discovery plugin to your Vite plugins before Tailwind.

```js
import { xDaisy } from './vendor/x-as/x-daisy/resources/js/vite.js';

// Inside defineConfig({ ... })
plugins: [xDaisy(), laravel(/* existing options */), tailwindcss()]
```

`xDaisy()` scans Blade views for icon names and writes `storage/framework/x-daisy.html`. Ignore the generated file in Git. For a custom layout, set `root` to the project directory, `roots` to the directories scanned for icons, or `output` to the generated source path. Keep the CSS `@source` path aligned with `output`.

If you used the earlier prefix setup, remove its Laravel setting, the `X_DAISY_PREFIX` environment variable and any custom build steps that invoked the old prefix command. Rebuild assets with `npm run build`.

## Using and maintaining components

```blade
<x-ui::button color="primary" size="sm" class="mt-4">Save</x-ui::button>
```

The button renders `daisy-btn daisy-btn-primary daisy-btn-sm mt-4`. Application classes are forwarded as written. Prefer component props and slots. When an application needs authored DaisyUI HTML or an extra modifier, use complete names such as `daisy-btn-wide` in the view so Tailwind can scan them.

Write package-owned names directly in Blade and PHP, including modifiers, variants and selectors such as `sm:daisy-drawer-open`. Follow DaisyUI's prefix for component variables such as `--daisy-size`. Keep theme tokens, Tailwind utility names and behavioral data attributes in their existing forms. Add complete candidates for classes assembled from props to `resources/views/daisy-classes.blade.php`.

## Field add-ons

Import `text-field.css` as shown above. Inputs, number inputs, tag inputs, selects and textareas share one border. Both `--input-padding-inline` and `--input-padding-block` default to 0.25em. Text and standalone icons get an extra `--input-content-inset` of 0.5em at each exposed edge. Buttons, badges and tag chips keep the compact spacing. Set `--input-content-inset` to `0px` for uniform padding.

The daisyUI height is a minimum, so a tall button can expand the field. Add-ons stay on the first row when content wraps.

Use `control:class` to override padding or gaps with Tailwind utilities. Use `ps-*` and `pe-*` for individual sides. Buttons and badges use `--input-addon-radius` (60% of the theme’s field radius). Circular buttons retain their shape. A `rounded-*` utility on an add-on overrides its radius.

```blade
<x-ui::input icon="search" icon:class="size-5" control:class="px-2 py-1 gap-2" placeholder="Find a room">
    <x-slot:append>
        <x-ui::button type="submit" size="sm" color="primary">Search</x-ui::button>
    </x-slot:append>
</x-ui::input>
```

### Number input steppers

The default `steppers="joined"` places both buttons after the field’s accessories and actions. The group and button order mirror in RTL. Use `steppers="sides"` to keep the previous layout or `step="any"` to allow arbitrary decimals without buttons.

```blade
<x-ui::number-input badge-end="kg" step="0.25" />
<x-ui::number-input steppers="sides" />
<x-ui::number-input decrement-icon="chevron-down" increment-icon="chevron-up" />
```

In either layout, each button uses its named slot (`decrement` or `increment`) first, then its icon prop, then the default `minus` or `plus` icon.

## After the Bootstrap migration

The next minor release after Bootstrap 4 is removed will use ordinary DaisyUI names. Upgrade the package, remove the DaisyUI prefix setting, update any application-owned `daisy-` classes and deploy rebuilt assets with the new package. Component calls and props carry over.

Run `composer test` and `npm test` in this package. In the demo, run `php artisan test --compact` and `node --test tests/Js/daisy-prefix.test.js`.
