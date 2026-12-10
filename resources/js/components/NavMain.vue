<script setup lang="ts">
import { useCurrentUrl } from '@/composables/useCurrentUrl';
import { router } from '@inertiajs/vue3';
import { toUrl } from '@/lib/utils';
import type { NavItem } from '@/types';

defineProps<{ items: NavItem[] }>();
const { isCurrentUrl } = useCurrentUrl();

function navigate(href: NavItem['href']) {
    router.visit(toUrl(href), { preserveScroll: true });
}
</script>

<template>
    <v-list nav density="compact" class="pa-1">
        <v-list-item
            v-for="item in items"
            :key="item.title"
            :active="isCurrentUrl(item.href)"
            @click="navigate(item.href)"
            rounded="lg"
            class="py-1"
        >
            <template #prepend
                ><component :is="item.icon" :size="18" class="mr-1"
            /></template>
            <v-list-item-title class="text-caption">{{ item.title }}</v-list-item-title>
        </v-list-item>
    </v-list>
</template>
