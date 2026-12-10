<script setup lang="ts">
import { Head, router } from '@inertiajs/vue3';
import { reactive, ref } from 'vue';
import ScreenHeader from '@/components/ScreenHeader.vue';

defineOptions({ layout: { breadcrumbs: [{ title: 'Mapa de Mesas', href: '/mapa-mesas' }] } });

const props = defineProps<{
    table_states: Array<{
        id: number;
        table_number: number;
        capacity: number;
    }>;
}>();

const capacities = reactive<Record<number, number>>(
    Object.fromEntries(
        props.table_states.map((table) => [table.table_number, table.capacity]),
    ),
);
const savingTable = ref<number | null>(null);

function saveCapacity(table: (typeof props.table_states)[number]) {
    savingTable.value = table.table_number;

    router.put(`/mesas/${table.id}/capacidade`, {
        capacity: capacities[table.table_number],
    }, {
        preserveScroll: true,
        onFinish: () => {
            savingTable.value = null;
        },
    });
}
</script>

<template>
    <Head title="Mapa de mesas" />

    <v-container fluid class="pa-0 px-3 pt-3 pb-4 px-md-7">
        <ScreenHeader title="Mapa de mesas" subtitle="Cantinho Gestão · Configuração operacional" icon="mdi-table-chair">
            <template #actions>
                <v-chip color="primary" variant="tonal" prepend-icon="mdi-account-group-outline">
                    {{ table_states.length }} mesas
                </v-chip>
            </template>
        </ScreenHeader>

        <v-row dense>
            <v-col
                v-for="table in table_states"
                :key="table.id"
                cols="12"
                sm="6"
                md="4"
                lg="3"
                xl="2"
            >
                <v-card rounded="lg" class="pa-3" border>
                    <div class="d-flex align-center justify-space-between mb-2">
                        <div class="text-subtitle-2 font-weight-bold">
                            Mesa {{ String(table.table_number).padStart(2, '0') }}
                        </div>
                        <v-icon icon="mdi-table-chair" size="20" color="primary" />
                    </div>
                    <v-text-field
                        v-model.number="capacities[table.table_number]"
                        label="Lugares"
                        type="number"
                        min="1"
                        max="100"
                        variant="outlined"
                        density="compact"
                        hide-details
                    >
                        <template #append-inner>
                            <v-btn
                                icon="mdi-content-save-outline"
                                size="x-small"
                                variant="text"
                                color="primary"
                                :loading="savingTable === table.table_number"
                                aria-label="Salvar capacidade"
                                @click="saveCapacity(table)"
                            />
                        </template>
                    </v-text-field>
                </v-card>
            </v-col>
        </v-row>
    </v-container>
</template>
