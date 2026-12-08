export type TableStatus =
    | 'livre'
    | 'reservada'
    | 'aguardando-pedido'
    | 'em-atendimento'
    | 'ocupada'
    | 'aguardando-limpeza'
    | 'em-limpeza'
    | 'limpeza-concluida'
    | 'indisponivel';

export type ReservationStatus = 'Confirmada' | 'Aguardando' | 'Chegou';

export type Reservation = {
    id: number;
    time: string;
    name: string;
    phone: string;
    people: number;
    status: ReservationStatus;
    tableId?: number;
    tableIds?: number[];
};

export type ReceptionTable = {
    id: number;
    capacity: number;
    status: TableStatus;
    customer?: string;
    occupiedSince?: string;
    cleaningStartedAt?: string;
    cleaningStartedBy?: string;
    cleanedAt?: string;
    cleanedBy?: string;
    cleaningDurationSeconds?: number;
};

export const reservations: Reservation[] = [
    {
        id: 1,
        time: '11:30',
        name: 'Família Oliveira',
        phone: '(11) 98812-4410',
        people: 6,
        status: 'Confirmada',
    },
    {
        id: 2,
        time: '12:00',
        name: 'Mariana Costa',
        phone: '(11) 99720-1155',
        people: 2,
        status: 'Aguardando',
    },
    {
        id: 3,
        time: '12:30',
        name: 'Grupo São Bento',
        phone: '(11) 99130-2299',
        people: 10,
        status: 'Confirmada',
    },
    {
        id: 4,
        time: '13:00',
        name: 'Rafael Mendes',
        phone: '(11) 98220-0188',
        people: 4,
        status: 'Chegou',
    },
    {
        id: 5,
        time: '13:30',
        name: 'Ana Paula Ribeiro',
        phone: '(11) 98401-7766',
        people: 3,
        status: 'Confirmada',
    },
];

const statuses: TableStatus[] = [
    'livre',
    'reservada',
    'aguardando-pedido',
    'em-atendimento',
    'ocupada',
    'aguardando-limpeza',
    'livre',
    'reservada',
    'ocupada',
    'livre',
    'aguardando-pedido',
    'livre',
    'em-atendimento',
    'ocupada',
    'livre',
    'aguardando-limpeza',
    'reservada',
    'livre',
    'ocupada',
    'livre',
    'aguardando-pedido',
    'livre',
    'ocupada',
    'livre',
    'reservada',
    'livre',
    'aguardando-limpeza',
    'em-atendimento',
    'livre',
    'ocupada',
    'livre',
    'indisponivel',
    'livre',
    'reservada',
    'ocupada',
    'livre',
    'aguardando-pedido',
    'livre',
    'ocupada',
    'livre',
    'aguardando-limpeza',
    'reservada',
    'livre',
    'em-atendimento',
    'ocupada',
    'livre',
    'livre',
    'reservada',
    'ocupada',
    'livre',
];

export const tables: ReceptionTable[] = statuses.map((status, index) => ({
    id: index + 1,
    capacity: [2, 2, 4, 4, 6][index % 5],
    status,
    customer: ['ocupada', 'em-atendimento', 'aguardando-pedido'].includes(
        status,
    )
        ? ['Família Oliveira', 'Grupo São Bento', 'Rafael Mendes'][index % 3]
        : undefined,
    occupiedSince: ['ocupada', 'em-atendimento', 'aguardando-pedido'].includes(
        status,
    )
        ? `${11 + (index % 3)}:${index % 2 ? '20' : '45'}`
        : undefined,
}));

export const tableStatusLabels: Record<TableStatus, string> = {
    livre: 'Livre',
    reservada: 'Reservada',
    'aguardando-pedido': 'Aguardando pedido',
    'em-atendimento': 'Em atendimento',
    ocupada: 'Ocupada',
    'aguardando-limpeza': 'Aguardando limpeza',
    'em-limpeza': 'Em limpeza',
    'limpeza-concluida': 'Limpeza concluída',
    indisponivel: 'Indisponível',
};

export const tableStatusColors: Record<TableStatus, string> = {
    livre: 'success',
    reservada: 'info',
    'aguardando-pedido': 'warning',
    'em-atendimento': 'primary',
    ocupada: 'error',
    'aguardando-limpeza': 'warning',
    'em-limpeza': 'info',
    'limpeza-concluida': 'success',
    indisponivel: 'grey-darken-3',
};
