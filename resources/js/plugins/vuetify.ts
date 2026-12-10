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
    dataFooter: {
        itemsPerPageText: 'Itens por página:',
        itemsPerPageAllText: 'Todos',
        firstPage: 'Primeira página',
        lastPage: 'Última página',
        nextPage: 'Próxima página',
        prevPage: 'Página anterior',
        pageText: '{0}-{1} de {2}',
    },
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
        defaultTheme: 'cantinhoDark',
        themes: {
            cantinhoDark: {
                dark: true,
                colors: {
                    primary: '#F06B24',
                    secondary: '#FF8A3D',
                    accent: '#FFB15C',
                    background: '#0E1729',
                    surface: '#1D2A3D',
                    'surface-variant': '#344054',
                    error: '#F38176',
                    success: '#75D29C',
                    info: '#94B9EF',
                    warning: '#FFB15C',
                },
                variables: {
                    'border-color': '#3B485C',
                    'border-opacity': 1,
                    'high-emphasis-opacity': 0.94,
                    'medium-emphasis-opacity': 0.68,
                },
            },
        },
    },
    defaults: {
        VCard: {
            rounded: 'lg',
            elevation: 0,
            color: 'surface',
        },
        VBtn: {
            rounded: 'lg',
            style: 'text-transform: none; letter-spacing: 0;',
        },
    },
});
