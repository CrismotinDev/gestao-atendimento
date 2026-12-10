<script setup lang="ts">
import { CalendarDays, ClipboardList, ConciergeBell, LayoutDashboard, LayoutGrid, Monitor, ShoppingCart, UsersRound, WalletCards } from '@lucide/vue';
import NavMain from '@/components/NavMain.vue';
import NavUser from '@/components/NavUser.vue';
import type { NavItem } from '@/types';

defineProps<{ visible: boolean }>();
const emit = defineEmits<{ 'update:visible': [value: boolean] }>();

const operationNavItems: NavItem[] = [
    { title: 'Monitoramento', href: '/dashboard', icon: LayoutDashboard },
    { title: 'Central de atendimento', href: '/recepcao', icon: ConciergeBell },
    { title: 'Atendimento do salão', href: '/atendimento-salao', icon: ClipboardList },
    { title: 'Painel TV', href: '/atendimento-salao?tv=1', icon: Monitor },
    { title: 'Mapa de mesas', href: '/mapa-mesas', icon: LayoutGrid },
];

const administrativeNavItems: NavItem[] = [{ title: 'Compras', href: '/compras', icon: ShoppingCart }];
const financialNavItems: NavItem[] = [
    { title: 'Despesas', href: '/financeiro/despesas', icon: WalletCards },
    { title: 'Funcionários', href: '/equipe/funcionarios', icon: UsersRound },
];
const eventNavItems: NavItem[] = [{ title: 'Central de eventos', href: '/eventos', icon: CalendarDays }];
</script>

<template>
    <v-navigation-drawer
        :model-value="visible"
        :temporary="false"
        :scrim="false"
        width="230"
        @update:model-value="emit('update:visible', $event)"
    >
        <v-list-item slim density="compact" class="px-2 py-3">
            <template #prepend>
                <v-icon icon="mdi-fire" color="primary" size="20" class="mr-n2" />
            </template>
            <span class="text-body-2 font-weight-bold text-no-wrap overflow-visible">Cantinho da Costela</span>
        </v-list-item>
        <v-divider class="mx-3" />
        <div class="px-3 pt-4 pb-1 text-disabled"><small class="text-overline">OPERAÇÃO</small></div>
        <NavMain :items="operationNavItems" />
        <v-divider class="mx-4 my-2" />
        <div class="px-3 pt-2 pb-1 text-disabled"><small class="text-overline">ADMINISTRATIVO</small></div>
        <NavMain :items="administrativeNavItems" />
        <v-divider class="mx-4 my-2" />
        <div class="px-3 pt-2 pb-1 text-disabled"><small class="text-overline">FINANCEIRO</small></div>
        <NavMain :items="financialNavItems" />
        <v-divider class="mx-4 my-2" />
        <div class="px-3 pt-2 pb-1 text-disabled"><small class="text-overline">EVENTOS</small></div>
        <NavMain :items="eventNavItems" />
        <template #append><NavUser /></template>
    </v-navigation-drawer>
    <slot />
</template>
