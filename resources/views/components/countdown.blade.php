<span x-as="countdown" {{ $attributes->class('countdown font-mono text-2xl') }}>
    <template x-for="(part, index) in $countdown.parts" :key="index">
        <span
            :class="part.type === 'text' ? 'countdown-ignore' : null"
            :style="part.type === 'digit' ? '--value:' + part.value + '; --digits:1' : null"
            x-text="part.type === 'text' ? part.value : ''"
        ></span>
    </template>
</span>
