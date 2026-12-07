import '@mdi/font/css/materialdesignicons.css';
import 'vuetify/styles';

import { createVuetify } from 'vuetify';

const ptBr = {
    badge: 'Emblema',
    close: 'Fechar',
    clear: 'Limpar',
    complete: 'Concluído',
    decrement: 'Diminuir',
    increment: 'Aumentar',
    loading: 'Carregando',
    next: 'Próximo',
    prev: 'Anterior',
    refresh: 'Atualizar',
    remove: 'Remover',
    submit: 'Enviar',
    noDataText: 'Nenhum dado disponível',
    noResultsText: 'Nenhum resultado encontrado',
};

export const vuetify = createVuetify({
    icons: {
        defaultSet: 'mdi',
    },
    locale: {
        locale: 'pt-BR',
        fallback: 'pt-BR',
        messages: {
            'pt-BR': ptBr,
        },
    },
    theme: {
        defaultTheme: 'cantinhoLight',
        themes: {
            cantinhoLight: {
                dark: false,
                colors: {
                    primary: '#B85C38',
                    secondary: '#D39B62',
                    accent: '#E7B65A',
                    background: '#F8F4EE',
                    surface: '#FFFFFF',
                    'surface-variant': '#F0E8DE',
                    error: '#B84942',
                    success: '#4D8061',
                    info: '#557A9B',
                    warning: '#C98A38',
                },
                variables: {
                    'border-color': '#E7DED3',
                    'border-opacity': 1,
                    'high-emphasis-opacity': 0.88,
                    'medium-emphasis-opacity': 0.68,
                },
            },
        },
    },
    defaults: {
        VCard: {
            rounded: 'lg',
            elevation: 0,
        },
        VBtn: {
            rounded: 'lg',
            style: 'text-transform: none; letter-spacing: 0;',
        },
    },
});
