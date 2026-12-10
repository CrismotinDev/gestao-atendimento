<script setup lang="ts">
import { router } from '@inertiajs/vue3';
import { ClipboardList, ConciergeBell, LayoutDashboard, LayoutGrid, ShoppingCart } from '@lucide/vue';
import AppLogo from '@/components/AppLogo.vue';
import NavMain from '@/components/NavMain.vue';
import NavUser from '@/components/NavUser.vue';
import type { NavItem } from '@/types';

defineProps<{ visible: boolean }>();
const emit = defineEmits<{ 'update:visible': [value: boolean] }>();

const mainNavItems: NavItem[] = [
    { title: 'Dashboard', href: '/dashboard', icon: LayoutDashboard },
    { title: 'Compras', href: '/compras', icon: ShoppingCart },
    { title: 'Recepção', href: '/recepcao', icon: ConciergeBell },
    { title: 'Atendimento do salão', href: '/atendimento-salao', icon: ClipboardList },
    { title: 'Mapa de mesas', href: '/mapa-mesas', icon: LayoutGrid },
];
</script>

<template>
    <v-navigation-drawer
        :model-value="visible"
        :temporary="false"
        :scrim="false"
        width="220"
        @update:model-value="emit('update:visible', $event)"
    >
        <v-list-item class="px-4 py-4" @click="router.visit('/recepcao')">
            <template #prepend><AppLogo /></template>
        </v-list-item>
        <v-divider />
        <NavMain :items="mainNavItems" />
        <template #append><NavUser /></template>
    </v-navigation-drawer>
    <slot />
</template>
