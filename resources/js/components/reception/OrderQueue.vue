<script setup lang="ts">
defineProps<{
    orders: {
        table: number;
        people: number;
        seated: string;
        wait: string;
        status: string;
    }[];
}>();
</script>
<template>
    <v-card class="reception-card">
        <div class="card-heading">
            <div>
                <div class="text-subtitle-1 font-weight-bold">
                    Primeiros pedidos
                </div>
                <div class="text-caption text-medium-emphasis">
                    Mesas aguardando atendimento
                </div>
            </div>
            <v-chip size="small" color="warning" variant="tonal"
                >{{ orders.length }} na fila</v-chip
            >
        </div>
        <v-list class="pa-0" lines="two">
            <v-list-item
                v-for="order in orders"
                :key="order.table"
                class="queue-item px-4 py-2"
            >
                <template #prepend
                    ><v-avatar color="warning" variant="tonal" size="34"
                        ><v-icon
                            icon="mdi-silverware-fork-knife"
                            size="17" /></v-avatar
                ></template>
                <v-list-item-title class="font-weight-medium"
                    >Mesa {{ order.table }}
                    <span class="text-caption text-medium-emphasis"
                        >· {{ order.people }} pessoas</span
                    ></v-list-item-title
                ><v-list-item-subtitle
                    >Acomodada às {{ order.seated }} ·
                    {{ order.wait }}</v-list-item-subtitle
                >
                <template #append
                    ><v-chip
                        size="x-small"
                        :color="
                            order.status === 'Em atendimento'
                                ? 'success'
                                : 'warning'
                        "
                        variant="tonal"
                        >{{ order.status }}</v-chip
                    ></template
                >
            </v-list-item>
        </v-list>
    </v-card>
</template>
<style scoped>
.reception-card {
    border: 1px solid rgb(var(--v-theme-on-surface), 0.08);
    height: auto;
    max-height: none;
    overflow: visible;
}
.card-heading {
    display: flex;
    align-items: center;
    justify-content: space-between;
    padding: 16px;
}
.queue-item {
    border-top: 1px solid rgb(var(--v-theme-on-surface), 0.07);
    min-height: 72px;
}
</style>
