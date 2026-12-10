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
    <nav class="d-flex align-center ga-3 text-body-2 text-medium-emphasis text-no-wrap overflow-hidden" aria-label="Navegação estrutural">
        <Link href="/dashboard" class="d-flex align-center ga-2 text-high-emphasis font-weight-medium text-decoration-none" aria-label="Painel">
            <v-icon icon="mdi-home" size="17" />
            <span>Painel</span>
        </Link>
        <template v-for="(item, index) in items" :key="`${item.title}-${index}`">
            <span class="text-high-emphasis font-weight-medium" aria-hidden="true">/</span>
            <Link v-if="index < items.length - 1 && item.href" :href="item.href" class="text-medium-emphasis text-decoration-none">
                {{ item.title }}
            </Link>
            <span v-else class="text-high-emphasis font-weight-medium text-truncate">{{ item.title }}</span>
        </template>
    </nav>
</template>
