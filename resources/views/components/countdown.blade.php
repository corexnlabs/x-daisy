<span x-as="countdown" {{ $attributes->class('daisy-countdown font-mono text-2xl') }}>
    <template x-for="(part, index) in $countdown.parts" :key="index">
        <span
            :class="part.type === 'text' ? 'daisy-countdown-ignore' : null"
            :style="part.type === 'digit' ? '--daisy-value:' + part.value + '; --daisy-digits:1' : null"
            x-text="part.type === 'text' ? part.value : ''"
        ></span>
    </template>
</span>
