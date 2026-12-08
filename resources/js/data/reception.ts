export type TableStatus = 'livre' | 'reservada' | 'ocupada';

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
};

export const tableStatusLabels: Record<TableStatus, string> = {
    livre: 'Livre',
    reservada: 'Reservada',
    ocupada: 'Ocupada',
};

export const tableStatusColors: Record<TableStatus, string> = {
    livre: 'success',
    reservada: 'info',
    ocupada: 'error',
};
