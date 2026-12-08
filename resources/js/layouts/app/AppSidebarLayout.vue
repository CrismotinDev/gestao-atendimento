<script setup lang="ts">
import { ref } from 'vue';
import AppContent from '@/components/AppContent.vue';
import AppShell from '@/components/AppShell.vue';
import AppSidebar from '@/components/AppSidebar.vue';
import AppSidebarHeader from '@/components/AppSidebarHeader.vue';
import FlashToast from '@/components/FlashToast.vue';
import type { BreadcrumbItem } from '@/types';

type Props = {
    breadcrumbs?: BreadcrumbItem[];
};

withDefaults(defineProps<Props>(), {
    breadcrumbs: () => [],
});

const sidebarVisible = ref(true);
</script>

<template>
    <v-app>
        <AppShell variant="sidebar">
            <AppSidebar v-model:visible="sidebarVisible" />
            <AppContent variant="sidebar" class="min-w-0 overflow-x-clip">
                <AppSidebarHeader :breadcrumbs="breadcrumbs" @toggle-sidebar="sidebarVisible = !sidebarVisible" />
                <slot />
            </AppContent>
            <FlashToast />
        </AppShell>
    </v-app>
</template>
