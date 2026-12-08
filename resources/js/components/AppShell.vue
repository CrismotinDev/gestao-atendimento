<script setup lang="ts">
import type { AppVariant } from '@/types';

type Props = {
    variant?: AppVariant;
};

withDefaults(defineProps<Props>(), {
    variant: 'sidebar',
});

</script>

<template>
    <v-layout>
        <slot />
    </v-layout>
</template>
