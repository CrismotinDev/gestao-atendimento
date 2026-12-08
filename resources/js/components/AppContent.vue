<script setup lang="ts">
import type { AppVariant } from '@/types';

type Props = {
    variant?: AppVariant;
    class?: string;
};

withDefaults(defineProps<Props>(), {
    variant: 'sidebar',
});
</script>

<template>
    <v-main v-if="variant === 'sidebar'">
        <slot />
    </v-main>
    <v-main v-else>
        <slot />
    </v-main>
</template>
