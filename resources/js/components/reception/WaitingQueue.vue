<script setup lang="ts">
defineProps<{
    queue: { id: number; name: string; people: number; arrived: string; wait: string }[];
}>();
const emit = defineEmits<{
    add: [];
    accommodate: [guest: { id: number; name: string; people: number }];
}>();
</script>
<template>
    <v-card rounded="lg">
        <v-card-text class="d-flex align-center justify-space-between px-2 py-1">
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
                        <v-btn size="small" variant="tonal" color="primary" class="text-none" @click="emit('accommodate', guest)">Acomodar</v-btn>
                    </v-col>
                </v-row>
            </v-card>
        </v-list>
    </v-card>
</template>
