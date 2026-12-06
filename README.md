# x-as

Headless Alpine behaviors. `x-as` contributes state and helpers. The surrounding markup, including triggers and lists, stays in the page.

```js
import Alpine from 'alpinejs'
import xas, { display } from 'x-as'

display.configure({ mobileBreakpoint: 'md' })
Alpine.plugin(xas)
Alpine.start()
```

`alpinejs` 3.17.1 or newer is required. Call `display.configure()` before the plugin is installed. `$display` then exposes the same breakpoint and platform contract as a Tailwind-aligned viewport helper.

```html
<div x-data="{ people: ['ada'] }" x-as="select" x-model="people" multiple>
    <button type="button" @click="$select.toggleOpen()" :aria-expanded="$select.open">
        <span x-text="$select.selectedOption?.label ?? 'Choose'"></span>
    </button>
    <div x-show="$select.open">
        <button type="button" x-as="option" value="ada" @click="$option.toggle()"
            :aria-selected="$option.selected">Ada</button>
    </div>
</div>
```

`x-as` accepts a name, an array of names, or an object of configs. A suffix after `:` sets the namespace (`x-as="select:picker"` exposes `picker`). `$host` mirrors host attributes when at least one behavior on the element is scoped.

An authored `<select x-as="select-control">` inside the select host mirrors the current value into a native control for forms. The behavior does not generate the visible trigger or list.
