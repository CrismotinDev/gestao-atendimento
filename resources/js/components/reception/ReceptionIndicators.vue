<script setup lang="ts">
import { router } from '@inertiajs/vue3';

defineProps<{
    indicators: { label: string; value: string; icon: string; color: string; href?: string }[];
}>();

function openIndicator(href?: string) {
    if (href) router.visit(href, { preserveScroll: true });
}
</script>

<template>
    <v-row dense class="ga-2">
        <v-col
            v-for="item in indicators"
            :key="item.label"
            cols="6"
            sm="4"
            lg="3"
        >
            <v-card class="pa-3 h-100" rounded="lg" min-height="82" :class="item.href ? 'cursor-pointer' : undefined" @click="openIndicator(item.href)">
                <div class="d-flex align-center ga-3">
                <v-avatar :color="item.color" variant="tonal" size="34"
                    ><v-icon :icon="item.icon" size="18"
                /></v-avatar>
                <div>
                    <div
                        class="text-caption text-medium-emphasis text-truncate"
                    >
                        {{ item.label }}
                    </div>
                    <div class="text-h6 font-weight-bold">{{ item.value }}</div>
                </div>
                </div>
            </v-card>
        </v-col>
    </v-row>
</template>
