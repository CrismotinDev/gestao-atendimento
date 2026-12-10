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
    <v-app-bar flat border density="compact" height="52" color="surface">
        <v-btn icon="mdi-menu" variant="text" size="small" aria-label="Ocultar menu" @click="emit('toggle-sidebar')" />
        <div class="text-body-2 ml-2">
            <template v-if="breadcrumbs && breadcrumbs.length > 0">
                <Breadcrumbs :breadcrumbs="breadcrumbs" />
            </template>
        </div>
    </v-app-bar>
</template>
