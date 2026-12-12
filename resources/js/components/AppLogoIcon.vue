<script setup lang="ts">
import type { HTMLAttributes } from 'vue';

defineOptions({
    inheritAttrs: false,
});

type Props = {
    className?: HTMLAttributes['class'];
};

defineProps<Props>();
</script>

<template>
    <!-- Univoice mark: three sound bars rising inside a rounded tile. -->
    <svg
        xmlns="http://www.w3.org/2000/svg"
        viewBox="0 0 40 40"
        :class="className"
        v-bind="$attrs"
        aria-hidden="true"
    >
        <rect x="7" y="15" width="6" height="10" rx="3" fill="currentColor" />
        <rect x="17" y="8" width="6" height="24" rx="3" fill="currentColor" />
        <rect
            x="27"
            y="12"
            width="6"
            height="16"
            rx="3"
            fill="currentColor"
            opacity="0.72"
        />
    </svg>
</template>
