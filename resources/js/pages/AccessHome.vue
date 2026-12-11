<script setup lang="ts">
import ScreenHeader from '@/components/ScreenHeader.vue';

defineOptions({ layout: { breadcrumbs: [{ title: 'Início', href: '/inicio' }] } });

defineProps<{
    modules: Array<{ title: string; description: string; href: string; icon: string }>;
}>();
</script>

<template>
    <v-container fluid class="pa-0 px-3 pt-3 pb-6 px-md-7">
        <ScreenHeader title="Início" subtitle="Cantinho Gestão · Módulos disponíveis" icon="mdi-home-outline" />
        <v-card rounded="xl" color="surface" class="pa-4 pa-md-6">
            <div class="text-h6 font-weight-medium mb-1">Olá, {{ $page.props.auth.user?.name }}</div>
            <div class="text-body-2 text-medium-emphasis mb-5">Selecione uma área para continuar.</div>
            <v-row dense>
                <v-col v-for="module in modules" :key="module.href" cols="12" sm="6" lg="4">
                    <v-card :href="module.href" link rounded="lg" variant="tonal" class="h-100 pa-3">
                        <div class="d-flex align-center ga-3">
                            <v-avatar color="primary" variant="tonal" size="42"><v-icon :icon="module.icon" /></v-avatar>
                            <div class="flex-grow-1"><div class="text-subtitle-1 font-weight-medium">{{ module.title }}</div><div class="text-caption text-medium-emphasis">{{ module.description }}</div></div>
                            <v-icon icon="mdi-chevron-right" color="medium-emphasis" />
                        </div>
                    </v-card>
                </v-col>
            </v-row>
        </v-card>
    </v-container>
</template>
