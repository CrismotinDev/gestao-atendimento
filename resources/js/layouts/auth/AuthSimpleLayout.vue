<script setup lang="ts">
import { Link } from '@inertiajs/vue3';
import { home } from '@/routes';

defineProps<{
    title?: string;
    description?: string;
}>();
</script>

<template>
    <v-app theme="cantinhoDark" class="auth-app">
        <main class="auth-page">
            <div class="auth-card">
                <section class="brand-panel">
                    <Link :href="home()" class="brand-link">
                        <span class="brand-mark">CG</span>
                        <span>Gestão de Atendimento</span>
                    </Link>

                    <div class="brand-copy">
                        <h2>Cada atendimento começa com uma boa recepção.</h2>
                        <p>Organize reservas, mesas e a comunicação da equipe em um só lugar.</p>

                        <div class="brand-points">
                            <span><v-icon icon="mdi-check-circle-outline" /> Recepção mais fluida</span>
                            <span><v-icon icon="mdi-check-circle-outline" /> Visão clara do salão</span>
                            <span><v-icon icon="mdi-check-circle-outline" /> Equipe sempre conectada</span>
                        </div>
                    </div>

                    <div class="brand-footer">Cantinho da Costela · Gestão de atendimento</div>
                </section>

                <section class="form-panel">
                    <div class="form-content">
                        <div class="mobile-brand">
                            <span class="brand-mark">CG</span>
                            <span>Cantinho Gestão</span>
                        </div>

                        <div class="form-heading">
                            <h1>{{ title }}</h1>
                            <p>{{ description }}</p>
                        </div>

                        <slot />
                    </div>
                </section>
            </div>
        </main>
    </v-app>
</template>

<style scoped>
.auth-app {
    min-height: 100vh;
}

.auth-page {
    min-height: 100vh;
    display: grid;
    place-items: center;
    padding: 32px;
    background: #0e1729;
}

.auth-card {
    width: min(1120px, 100%);
    min-height: 680px;
    display: grid;
    grid-template-columns: 0.92fr 1.08fr;
    overflow: hidden;
    border: 1px solid rgba(255, 255, 255, 0.1);
    border-radius: 28px;
    background: #1d2a3d;
    box-shadow: 0 24px 80px rgba(0, 0, 0, 0.3);
}

.brand-panel {
    display: flex;
    flex-direction: column;
    justify-content: space-between;
    padding: 56px;
    color: #fff;
    background: linear-gradient(145deg, #263a53 0%, #17263b 65%, #122035 100%);
}

.brand-link,
.mobile-brand {
    display: flex;
    align-items: center;
    gap: 12px;
    color: inherit;
    font-size: 18px;
    font-weight: 600;
    text-decoration: none;
}

.brand-mark {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    width: 44px;
    height: 44px;
    border-radius: 14px;
    background: #f06b24;
    color: #fff;
    font-size: 14px;
    font-weight: 800;
}

.brand-copy {
    max-width: 440px;
}

.brand-copy h2 {
    margin: 0;
    font-size: clamp(32px, 3.2vw, 50px);
    line-height: 1.12;
}

.brand-copy p {
    margin: 24px 0 0;
    color: rgba(255, 255, 255, 0.75);
    font-size: 17px;
    line-height: 1.65;
}

.brand-points {
    display: grid;
    gap: 14px;
    margin-top: 36px;
    color: rgba(255, 255, 255, 0.88);
}

.brand-points span {
    display: flex;
    align-items: center;
    gap: 10px;
}

.brand-points .v-icon {
    color: #ffb15c;
}

.brand-footer {
    color: rgba(255, 255, 255, 0.55);
    font-size: 13px;
}

.form-panel {
    display: flex;
    align-items: center;
    justify-content: center;
    padding: 56px 72px;
    background: #1d2a3d;
}

.form-content {
    width: min(100%, 430px);
}

.form-heading {
    margin-bottom: 32px;
}

.form-heading h1 {
    margin: 0;
    color: #f5f7fb;
    font-size: 32px;
    font-weight: 700;
}

.form-heading p {
    margin: 10px 0 0;
    color: rgba(245, 247, 251, 0.68);
    font-size: 16px;
}

.mobile-brand {
    display: none;
    margin-bottom: 32px;
}

@media (max-width: 900px) {
    .auth-page {
        padding: 16px;
    }

    .auth-card {
        display: block;
        min-height: auto;
    }

    .brand-panel {
        display: none;
    }

    .form-panel {
        min-height: calc(100vh - 32px);
        padding: 32px 24px;
    }

    .mobile-brand {
        display: flex;
    }
}
</style>
