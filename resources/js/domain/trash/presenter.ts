import { TRASH_URGENT_DAYS } from './rules';

export function isUrgent(daysLeft: number): boolean {
    return daysLeft < TRASH_URGENT_DAYS;
}

export function daysLeftLabel(daysLeft: number): string {
    if (daysLeft <= 0) {
        return 'Suppression imminente';
    }

    return daysLeft === 1 ? '1 jour restant' : `${daysLeft} jours restants`;
}
