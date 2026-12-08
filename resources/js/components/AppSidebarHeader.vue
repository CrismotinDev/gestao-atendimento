<script setup lang="ts">
import Breadcrumbs from '@/components/Breadcrumbs.vue';
import type { BreadcrumbItem } from '@/types';

withDefaults(
    defineProps<{
        breadcrumbs?: BreadcrumbItem[];
    }>(),
    {
        breadcrumbs: () => [],
    },
);

const emit = defineEmits<{ 'toggle-sidebar': [] }>();
</script>

<template>
    <v-app-bar flat border density="comfortable">
        <v-btn icon="mdi-menu" variant="text" size="small" aria-label="Ocultar menu" @click="emit('toggle-sidebar')" />
        <v-app-bar-title>
            <template v-if="breadcrumbs && breadcrumbs.length > 0">
                <Breadcrumbs :breadcrumbs="breadcrumbs" />
            </template>
        </v-app-bar-title>
    </v-app-bar>
</template>
