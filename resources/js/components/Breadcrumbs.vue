<script setup lang="ts">
import { Link } from '@inertiajs/vue3';
import { computed } from 'vue';
import { toUrl } from '@/lib/utils';
import type { BreadcrumbItem as BreadcrumbItemType } from '@/types';

type Props = {
    breadcrumbs: BreadcrumbItemType[];
};

const props = defineProps<Props>();
const items = computed(() =>
    props.breadcrumbs.map((item) => ({
        title: item.title,
        href: item.href ? toUrl(item.href) : undefined,
    })),
);
</script>

<template>
    <v-breadcrumbs :items="items" class="pa-0" density="compact">
        <template #item="{ item, index }">
            <Link v-if="index < items.length - 1" :href="item.href">
                {{ item.title }}
            </Link>
            <span v-else>{{ item.title }}</span>
        </template>
    </v-breadcrumbs>
</template>
