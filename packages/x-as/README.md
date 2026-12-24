# x-as

Headless Alpine behaviors for consumer-authored markup. `x-as` supplies state, events, and bindings for existing elements. Consumers supply the DOM structure, including native form controls, options, live regions, and any templates that render repeated elements. `x-daisy` supplies that markup for its Blade components.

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

For form submission with a custom select host, supply a native `<select x-as="select-control">` and its options. Write literal options or render them from `$select.formOptions`, which includes active and retained selected values.

```html
<select x-as="select-control" name="people" multiple>
    <template x-for="option in $select.formOptions" :key="option.value">
        <option :value="option.value" :disabled="option.disabled" x-text="option.label"></option>
    </template>
</select>
```

### Endpoint options

Set `endpoint` on an authored select host to load JSON results on open. The endpoint receives a GET request with `q` and returns an array such as `[{"value":"ada","label":"Ada Lovelace","description":"Engineering","disabled":false}]`. Values may be strings or numbers and must be unique after string conversion. Description and disabled are optional.

Bind a search field to `$select.query` and render keyed `x-as="option"` rows from `$select.remote.options`. Bind `data-x-option-value` on list items to preserve string IDs. Keep the native select bound to `$select.formOptions` so selected values remain available when a search omits them. `search-debounce` defaults to 250 milliseconds and `min-search-length` defaults to zero. `$select.remote.status` is `idle`, `minimum`, `loading`, `ready`, or `error`. Call `$select.remote.retry()` after an error.

`x-daisy` supplies the option and feedback markup for `<x-ui::combobox endpoint="/people/options" name="person" />`. An initial model value uses its value as a label until the endpoint returns the matching record.

### OTP and calendar

For OTP, author the native input and bind any decorative cells to `$otp.length`. For Calendar and Date Picker, use an authored live region bound to `$calendar.announcement` or `$datePicker.announcement` to announce commits.
