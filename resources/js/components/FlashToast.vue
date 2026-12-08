<script setup lang="ts">
import { flashToast } from '@/lib/flashToast';
</script>

<template>
    <v-snackbar
        v-model="flashToast.visible"
        :color="flashToast.type === 'success' ? 'success' : flashToast.type === 'error' ? 'error' : 'info'"
        location="top right"
        :timeout="4000"
    >
        {{ flashToast.message }}
        <template #actions>
            <v-btn variant="text" @click="flashToast.visible = false">Fechar</v-btn>
        </template>
    </v-snackbar>
</template>
