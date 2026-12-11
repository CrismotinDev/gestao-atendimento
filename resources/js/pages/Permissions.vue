<script setup lang="ts">
import { router } from '@inertiajs/vue3';
import { computed, ref, watch } from 'vue';
import ScreenHeader from '@/components/ScreenHeader.vue';

defineOptions({ layout: { breadcrumbs: [{ title: 'Permissões', href: '/administracao/permissoes' }] } });

type PermissionItem = { key: string; label: string };
type PermissionUser = { id: number; name: string; username: string | null; email: string | null; permissionsConfigured: boolean; isSystemAdmin: boolean; permissions: string[] };

const props = defineProps<{ users: PermissionUser[]; catalog: Record<string, PermissionItem[]> }>();
const selectedUserId = ref<number | null>(props.users[0]?.id ?? null);
const selectedPermissions = ref<string[]>([]);
const saving = ref(false);
const message = ref('');

const allPermissions = computed(() => Object.values(props.catalog).flat().map((item) => item.key));
const selectedUser = computed(() => props.users.find((user) => user.id === selectedUserId.value) ?? null);
const hasFullAccess = computed(() => Boolean(selectedUser.value?.isSystemAdmin) || selectedPermissions.value.length === allPermissions.value.length);

function loadUser(userId: number | null) {
    const user = props.users.find((item) => item.id === userId);
    selectedPermissions.value = user?.isSystemAdmin
        ? [...allPermissions.value]
        : user?.permissionsConfigured ? [...(user.permissions ?? [])] : [...allPermissions.value];
    message.value = '';
}

watch(selectedUserId, loadUser, { immediate: true });

function selectAll(value: boolean) {
    selectedPermissions.value = value ? [...allPermissions.value] : [];
}

function togglePermission(permission: string) {
    selectedPermissions.value = selectedPermissions.value.includes(permission)
        ? selectedPermissions.value.filter((item) => item !== permission)
        : [...selectedPermissions.value, permission];
}

function save() {
    if (!selectedUser.value) return;
    saving.value = true;
    message.value = '';
    router.put(`/administracao/permissoes/${selectedUser.value.id}`, { permissions: selectedPermissions.value }, {
        preserveScroll: true,
        onSuccess: () => { message.value = 'Permissões salvas com sucesso.'; },
        onFinish: () => { saving.value = false; },
    });
}
</script>

<template>
    <v-container fluid class="pa-0 px-3 pt-3 pb-6 px-md-7">
        <ScreenHeader title="Permissões de acesso" subtitle="Cantinho Gestão · Controle por usuário" icon="mdi-shield-account-outline">
            <template #actions><v-chip color="info" variant="tonal" prepend-icon="mdi-lock-outline">Acesso individual</v-chip></template>
        </ScreenHeader>

        <v-alert type="info" variant="tonal" density="compact" class="mb-4">
            Selecione um usuário e defina quais módulos ele poderá acessar. Usuários sem configuração permanecem com acesso total.
        </v-alert>

        <v-row dense>
            <v-col cols="12" md="4" lg="3">
                <v-card rounded="lg" border>
                    <div class="px-3 py-2 text-subtitle-2 font-weight-medium">Usuários</div>
                    <v-divider />
                    <v-list nav density="compact">
                        <v-list-item v-for="user in users" :key="user.id" :active="selectedUserId === user.id" rounded="lg" @click="selectedUserId = user.id">
                            <template #prepend><v-avatar color="primary" variant="tonal" size="32"><span class="text-caption font-weight-bold">{{ user.name.slice(0, 1).toUpperCase() }}</span></v-avatar></template>
                            <v-list-item-title>{{ user.name }}</v-list-item-title>
                            <v-list-item-subtitle>{{ user.username || user.email || 'Usuário do sistema' }}</v-list-item-subtitle>
                        </v-list-item>
                    </v-list>
                </v-card>
            </v-col>

            <v-col cols="12" md="8" lg="9">
                <v-card v-if="selectedUser" rounded="lg" border>
                    <div class="d-flex align-center justify-space-between flex-wrap ga-2 px-4 py-2">
                        <div><div class="text-subtitle-2 font-weight-medium">{{ selectedUser.name }}</div><div class="text-caption text-medium-emphasis">{{ selectedUser.isSystemAdmin ? 'Administrador do sistema · acesso total protegido' : 'Defina os módulos liberados para este usuário' }}</div></div>
                        <v-switch :model-value="hasFullAccess" :disabled="selectedUser.isSystemAdmin" color="success" label="Acesso total" hide-details density="compact" @update:model-value="selectAll(Boolean($event))" />
                    </div>
                    <v-divider />
                    <v-card-text>
                        <v-row dense>
                            <v-col v-for="(items, group) in catalog" :key="group" cols="12" sm="6">
                                <v-sheet color="surface-variant" rounded="lg" border class="pa-3 h-100">
                                    <div class="text-subtitle-2 text-high-emphasis font-weight-bold mb-2">{{ group }}</div>
                                    <div
                                        v-for="item in items"
                                        :key="item.key"
                                        class="d-flex align-center rounded-lg px-1 py-1"
                                        :class="selectedPermissions.includes(item.key) ? 'bg-primary-tonal' : ''"
                                        role="button"
                                        tabindex="0"
                                        @click="togglePermission(item.key)"
                                        @keydown.enter="togglePermission(item.key)"
                                    >
                                        <v-checkbox-btn
                                            :model-value="selectedPermissions.includes(item.key)"
                                            color="primary"
                                            density="compact"
                                            class="flex-grow-0"
                                            @click.stop="togglePermission(item.key)"
                                        />
                                        <span class="ms-2 flex-grow-1 text-body-2 text-high-emphasis">{{ item.label }}</span>
                                    </div>
                                </v-sheet>
                            </v-col>
                        </v-row>
                    </v-card-text>
                    <v-divider />
                    <v-card-actions class="pa-4">
                        <v-alert v-if="message" type="success" variant="tonal" density="compact" class="flex-grow-1 mr-3">{{ message }}</v-alert>
                        <v-spacer /><v-btn color="primary" prepend-icon="mdi-content-save-outline" :loading="saving" @click="save">Salvar permissões</v-btn>
                    </v-card-actions>
                </v-card>
            </v-col>
        </v-row>
    </v-container>
</template>
