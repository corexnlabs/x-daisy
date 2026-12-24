# x-daisy

x-daisy is a Blade component library styled with DaisyUI. This migration version uses the fixed `daisy-` prefix so its components can share pages with Bootstrap 4.

## Upgrading to dotted component names

This release removes the old Blade names without aliases. Keep the `x-ui::` prefix. Update opening and closing tags, dynamic component names and direct view references. Leave HTML elements, CSS classes, demo URLs and `x-as` directives unchanged.

### Standalone families

Use `<x-ui::input.number name="units" />` directly. No wrapper is required. The base `<x-ui::input>`, the separate `<x-ui::file-upload>` widget and the `<x-ui::diff>` image comparison control keep their names.

| Previous tag | New tag |
| --- | --- |
| `tags-input` | `input.tags` |
| `number-input` | `input.number` |
| `file-input` | `input.file` |
| `otp` | `input.otp` |
| `mockup-browser` | `mockup.browser` |
| `mockup-phone` | `mockup.phone` |
| `mockup-window` | `mockup.window` |
| `mockup-code` | `mockup.code` |
| `mockup-code.line` | `mockup.code.line` |
| `date-picker` | `picker.date` |
| `date-picker.preset` | `picker.date.preset` |
| `color-picker` | `picker.color` |
| `json-viewer` | `viewer.json` |
| `diff-viewer` | `viewer.diff` |
| `hover-3d` | `hover.3d` |
| `hover-gallery` | `hover.gallery` |

### Child components

Use `<x-ui::tabs.tab>` and `</x-ui::tabs.tab>` inside `<x-ui::tabs>`. If upgrading from the original flat names, use the final names below directly.

| Current tag | New tag |
| --- | --- |
| `accordion-item` | `accordion.item` |
| `bento-item` | `bento-grid.item` |
| `breadcrumb-item` | `breadcrumbs.item` |
| `calendar-day` | `calendar.day` |
| `carousel-item` | `carousel.item` |
| `option` | `combobox.option` |
| `date-preset` inside `calendar` | `calendar.preset` |
| `date-preset` inside the date picker | `picker.date.preset` |
| `description-list-item` | `description-list.item` |
| `dialog-trigger` | `dialog.trigger` |
| `dock-item` | `dock.item` |
| `dropdown-trigger` | `dropdown.trigger` |
| `filter-option` | `filter.option` |
| `footer-title` | `footer.title` |
| `list-item` | `list.item` |
| `megamenu-item` | `megamenu.item` |
| `menu-item` | `menu.item` |
| `mockup-code-line` | `mockup.code.line` |
| `overlay-trigger` | `overlay.trigger` |
| `resizable-handle` | `resizable.handle` |
| `resizable-panel` | `resizable.panel` |
| `stat` | `stats.stat` |
| `step` | `steps.step` |
| `tab` | `tabs.tab` |
| `tab-panel` | `tabs.panel` |
| `timeline-item` | `timeline.item` |

Both preset tags share the same implementation. Choose the tag by the enclosing control, including when passing presets through a slot.

### Published views

If you have published views, back up your changes before upgrading. When `resources/views/vendor/x-ui/components` exists, the provider uses that entire directory for anonymous components. Merge the complete new view tree into your published copy, preserving customizations. For example, move `tabs.blade.php` to `tabs/index.blade.php` and `tab-panel.blade.php` to `tabs/panel.blade.php`. Apply shared preset changes to `partials/date-preset.blade.php`. Remove obsolete flat files after merging so they cannot shadow the new views.

Move `input.blade.php` to `input/index.blade.php`. Blade loads the flat file first if both exist. Move the contents of `mockup-code/` and `date-picker/` to `mockup/code/` and `picker/date/` respectively. For other variants, replace dots with directory separators, for example `hover/3d.blade.php` for `hover.3d`. Remove obsolete paths once you have merged local changes.

Run `php artisan view:clear` after updating templates and published views. Rebuild your assets if you compile Tailwind from these views.

## Laravel and Tailwind 4 setup

Use the DaisyUI setting below. The package views supply the component classes, including variants that are assembled from Blade props. The example paths are relative to `resources/css/app.css`.

```css
@import "tailwindcss";
@import "../../vendor/corexnlabs/x-daisy/resources/css/dialog.css";
@import "../../vendor/corexnlabs/x-daisy/resources/css/panel.css";
@import "../../vendor/corexnlabs/x-daisy/resources/css/tooltip.css";
@import "../../vendor/corexnlabs/x-daisy/resources/css/text-field.css";

@plugin "daisyui" {
    prefix: "daisy-";
}
@plugin "@egoist/tailwindcss-icons";

@source "../../vendor/corexnlabs/x-daisy/resources/views/**/*.blade.php";
@source "../../storage/framework/x-daisy.html";
```

Add the icon discovery plugin to your Vite plugins before Tailwind.

```js
import { xDaisy } from './vendor/corexnlabs/x-daisy/resources/js/vite.js';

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
<x-ui::input.number badge-end="kg" step="0.25" />
<x-ui::input.number steppers="sides" />
<x-ui::input.number decrement-icon="chevron-down" increment-icon="chevron-up" />
```

In either layout, each button uses its named slot (`decrement` or `increment`) first, then its icon prop, then the default `minus` or `plus` icon.

## After the Bootstrap migration

The next minor release after Bootstrap 4 is removed will use ordinary DaisyUI names. Upgrade the package, remove the DaisyUI prefix setting, update any application-owned `daisy-` classes and deploy rebuilt assets with the new package. Component calls and props carry over.

Run `composer test` and `npm test` in this package. In the demo, run `php artisan test --compact` and `node --test tests/Js/daisy-prefix.test.js`.
