<script setup lang="ts">
import { Form, Head, Link } from '@inertiajs/vue3';
import { ref } from 'vue';
import { register } from '@/routes';
import { store } from '@/routes/login';
import { request } from '@/routes/password';

defineOptions({
    layout: {
        title: 'Acesse sua conta',
        description: 'Informe seu e-mail e sua senha para entrar',
    },
});

defineProps<{
    status?: string;
    canResetPassword: boolean;
}>();

const showPassword = ref(false);
</script>

<template>
    <Head title="Entrar" />

    <v-alert v-if="status" type="success" variant="tonal" class="mb-4">
        {{ status }}
    </v-alert>

    <Form
        v-bind="store.form()"
        :reset-on-success="['password']"
        v-slot="{ errors, processing }"
        class="login-form"
    >
        <v-text-field
            id="username"
            name="username"
            label="Nome de usuário"
            type="text"
            autocomplete="username"
            placeholder="cris"
            variant="outlined"
            density="comfortable"
            autofocus
            required
            :error-messages="errors.username === 'These credentials do not match our records.' ? 'Nome de usuário ou senha inválidos.' : errors.username"
        />

        <v-text-field
            id="password"
            name="password"
            label="Senha"
            :type="showPassword ? 'text' : 'password'"
            autocomplete="current-password"
            placeholder="Digite sua senha"
            variant="outlined"
            density="comfortable"
            required
            :error-messages="errors.password"
            :append-inner-icon="showPassword ? 'mdi-eye-off-outline' : 'mdi-eye-outline'"
            @click:append-inner="showPassword = !showPassword"
        >
            <template #append-inner>
                <v-btn
                    icon
                    size="small"
                    variant="text"
                    :aria-label="showPassword ? 'Ocultar senha' : 'Mostrar senha'"
                    @click="showPassword = !showPassword"
                >
                    <v-icon :icon="showPassword ? 'mdi-eye-off-outline' : 'mdi-eye-outline'" />
                </v-btn>
            </template>
        </v-text-field>

        <div class="login-options">
            <v-checkbox
                id="remember"
                name="remember"
                label="Lembrar de mim"
                density="compact"
                hide-details
            />
            <Link v-if="canResetPassword" :href="request()" class="forgot-link">
                Esqueceu sua senha?
            </Link>
        </div>

        <v-btn
            type="submit"
            color="primary"
            size="large"
            block
            :loading="processing"
            class="login-button"
        >
            Entrar
        </v-btn>

        <div class="register-link">
            Ainda não possui uma conta?
            <Link :href="register()">Criar conta</Link>
        </div>
    </Form>
</template>

<style scoped>
.login-form {
    display: grid;
    gap: 18px;
}

.login-options {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 12px;
}

.login-options :deep(.v-selection-control) {
    min-height: 32px;
}

.forgot-link,
.register-link a {
    color: #ffb15c;
    text-decoration: none;
}

.forgot-link:hover,
.register-link a:hover {
    text-decoration: underline;
}

.login-button {
    margin-top: 8px;
}

.register-link {
    color: rgba(245, 247, 251, 0.68);
    text-align: center;
    font-size: 14px;
}

@media (max-width: 520px) {
    .login-options {
        align-items: flex-start;
        flex-direction: column;
    }
}
</style>
