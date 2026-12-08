<script setup lang="ts">
defineProps<{
    indicators: { label: string; value: string; icon: string; color: string }[];
}>();
</script>

<template>
    <div class="indicator-grid">
        <v-card
            v-for="item in indicators"
            :key="item.label"
            class="indicator-card pa-3"
        >
            <div class="d-flex align-center ga-3">
                <v-avatar :color="item.color" variant="tonal" size="34"
                    ><v-icon :icon="item.icon" size="18"
                /></v-avatar>
                <div class="min-w-0">
                    <div
                        class="text-caption text-medium-emphasis text-truncate"
                    >
                        {{ item.label }}
                    </div>
                    <div class="text-h6 font-weight-bold">{{ item.value }}</div>
                </div>
            </div>
        </v-card>
    </div>
</template>

<style scoped>
.indicator-grid {
    display: grid;
    grid-template-columns: repeat(5, minmax(0, 1fr));
    gap: 10px;
}
.indicator-card {
    border: 1px solid rgb(var(--v-theme-on-surface), 0.08);
    background: rgb(var(--v-theme-surface));
    border-radius: 16px !important;
}
@media (max-width: 1100px) {
    .indicator-grid {
        grid-template-columns: repeat(3, 1fr);
    }
}
@media (max-width: 600px) {
    .indicator-grid {
        grid-template-columns: repeat(2, 1fr);
    }
}
</style>
