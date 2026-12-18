<script setup lang="ts">
import Breadcrumbs from '@/components/Breadcrumbs.vue';
import NavUser from '@/components/NavUser.vue';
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
    <v-app-bar class="app-navbar" flat border density="default" height="64" color="surface">
        <v-btn icon="mdi-menu" variant="text" size="default" aria-label="Ocultar menu" @click="emit('toggle-sidebar')" />
        <div class="text-body-2 ml-2">
            <template v-if="breadcrumbs && breadcrumbs.length > 0">
                <Breadcrumbs :breadcrumbs="breadcrumbs" />
            </template>
        </div>
        <v-spacer />
        <NavUser class="mr-2" />
    </v-app-bar>
</template>

<style scoped>
.app-navbar {
    height: 64px !important;
    min-height: 64px !important;
}

.app-navbar :deep(.v-toolbar__content) {
    height: 64px !important;
}
</style>
