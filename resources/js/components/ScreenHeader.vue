<script setup lang="ts">
withDefaults(defineProps<{
    title: string;
    subtitle: string;
    icon: string;
}>(), { icon: 'mdi-view-dashboard-outline' });
</script>

<template>
    <div class="d-flex align-center ga-3 border-b pb-3 mb-4">
        <v-avatar color="primary" variant="flat" rounded="lg" size="42">
            <v-icon :icon="icon" size="24" />
        </v-avatar>
        <div>
            <div class="text-h6 font-weight-bold text-high-emphasis">{{ title }}</div>
            <div class="text-caption text-medium-emphasis">{{ subtitle }}</div>
        </div>
        <div v-if="$slots.actions" class="d-flex align-center ga-3 ml-auto"><slot name="actions" /></div>
    </div>
</template>
