<script setup lang="ts">
const emit = defineEmits<{
    add: [];
    accommodate: [guest: { id: number; name: string; people: number }];
    remove: [guest: { id: number; name: string }];
    viewTables: [];
}>();
defineProps<{
    queue: { id: number; name: string; people: number; arrived: string; wait: string }[];
    availableTables?: number;
}>();
</script>
<template>
    <v-card rounded="lg">
        <v-card-text class="d-flex align-center justify-space-between px-3 pt-3 pb-2">
            <div>
                <div class="text-subtitle-2 font-weight-bold">Fila de espera</div>
                <div class="text-caption text-medium-emphasis">Aguardando mesa</div>
            </div>
            <v-btn icon="mdi-plus" size="28" density="compact" color="primary" variant="tonal" aria-label="Adicionar à fila" @click="emit('add')" />
        </v-card-text>
        <v-list class="pa-0">
            <v-card
                v-for="(guest, index) in queue"
                :key="guest.id"
                class="mx-2 mb-2 pa-2"
                rounded="lg"
                min-height="88"
                variant="tonal"
                border
            >
                <v-row dense no-gutters align="center" class="h-100 flex-nowrap">
                    <v-col cols="auto" class="mr-3">
                        <v-avatar color="warning" variant="tonal" rounded="lg" size="54">
                            <strong class="text-h6">{{ index + 1 }}</strong>
                        </v-avatar>
                    </v-col>
                    <v-col>
                        <div class="text-caption text-primary font-weight-bold">{{ guest.arrived }}</div>
                        <div class="text-subtitle-2 text-high-emphasis font-weight-bold text-truncate">{{ guest.name || 'Cliente' }}</div>
                        <div class="text-body-2 text-high-emphasis"><v-icon icon="mdi-account-group-outline" size="15" class="mr-1" />{{ guest.people }} pessoas</div>
                    </v-col>
                    <v-col cols="auto">
                        <div class="d-flex align-center ga-1">
                            <v-btn size="small" variant="tonal" color="primary" class="text-none" @click="emit('accommodate', guest)">Acomodar</v-btn>
                            <v-btn icon="mdi-delete-outline" size="30" density="comfortable" variant="text" color="error" aria-label="Excluir da fila" @click="emit('remove', guest)" />
                        </div>
                    </v-col>
                </v-row>
            </v-card>
            <div v-if="!queue.length" class="queue-empty text-medium-emphasis">
                <v-icon icon="mdi-account-clock-outline" size="28" />
                <span>Nenhum cliente aguardando.</span>
            </div>
            <v-card v-if="availableTables !== undefined" class="mx-2 mb-2 pa-3 waiting-available" rounded="lg" variant="tonal" role="button" tabindex="0" @click="emit('viewTables')" @keydown.enter="emit('viewTables')">
                <div class="d-flex align-center ga-2 text-success font-weight-bold"><v-icon icon="mdi-table-chair" size="18" /> Mesas disponíveis <v-spacer /><v-icon icon="mdi-chevron-right" size="18" /></div>
                <div class="text-caption mt-1">{{ availableTables }} mesas livres · Consultar mapa de mesas</div>
            </v-card>
        </v-list>
    </v-card>
</template>

<style scoped>
.queue-empty {
    min-height: 150px;
    display: flex;
    flex-direction: column;
    align-items: center;
    justify-content: center;
    gap: 8px;
    font-size: 0.875rem;
}
</style>
