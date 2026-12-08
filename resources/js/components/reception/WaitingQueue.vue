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
    <v-card class="reception-card">
        <div class="card-heading">
            <div>
                <div class="text-subtitle-1 font-weight-bold">
                    Fila de espera
                </div>
                <div class="text-caption text-medium-emphasis">
                    Aguardando mesa
                </div>
            </div>
            <v-btn
                size="small"
                color="primary"
                variant="tonal"
                prepend-icon="mdi-plus"
                @click="emit('add')"
                >Adicionar</v-btn
            >
        </div>
        <v-list class="pa-0" lines="two">
            <v-list-item
                v-for="(guest, index) in queue"
                :key="guest.id"
                class="queue-item px-4 py-2"
            >
                <template #prepend
                    ><v-avatar
                        color="warning"
                        variant="tonal"
                        size="30"
                        class="mr-3"
                        ><span class="text-caption font-weight-bold">{{
                            index + 1
                        }}</span></v-avatar
                    ></template
                >
                <v-list-item-title class="font-weight-medium">{{
                    guest.name
                }}</v-list-item-title
                ><v-list-item-subtitle
                    >{{ guest.people }} pessoas · chegou às
                    {{ guest.arrived }}</v-list-item-subtitle
                >
                <template #append
                    ><div class="text-right">
                        <div class="text-caption text-warning font-weight-bold">
                            {{ guest.wait }}
                        </div>
                        <v-btn size="x-small" variant="text" color="success"
                            @click="emit('accommodate', guest)"
                            >Acomodar</v-btn
                        >
                    </div></template
                >
            </v-list-item>
        </v-list>
    </v-card>
</template>
<style scoped>
.reception-card {
    border: 1px solid rgb(var(--v-theme-on-surface), 0.08);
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
    min-height: 78px;
    padding-top: 12px !important;
    padding-bottom: 12px !important;
}
</style>
