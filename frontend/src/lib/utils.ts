import config from '@/config'
import type { ClassValue } from 'clsx'
import { clsx } from 'clsx'
import { twMerge } from 'tailwind-merge'

export function cn(...inputs: ClassValue[]) {
    return twMerge(clsx(inputs))
}

export function formatDate(date: string | Date, withTime: boolean = false): string {
    const options: Intl.DateTimeFormatOptions = {
        day: '2-digit',
        month: 'short',
        year: 'numeric',
        ...(withTime && {
            hour: '2-digit',
            minute: '2-digit',
        }),
    }

    return new Intl.DateTimeFormat('fr-FR', options).format(new Date(date))
}

export function ucfirst(str: string): string {
    return str ? str.charAt(0).toUpperCase() + str.slice(1) : ''
}

export function generateFilePath(path: string): string {
    return `${config.backendUrl}/storage/${path}`
}

export function toDateInputValue(value?: string | null): string {
    if (!value) return ''
    return value.slice(0, 10)
}

export function slugify(value: string): string {
    return value
        .normalize('NFD')
        .replace(/[\u0300-\u036f]/g, '') // supprime les accents
        .toLowerCase()
        .trim()
        .replace(/[^a-z0-9\s-]/g, '')    // supprime les caractères spéciaux
        .replace(/\s+/g, '-')            // espaces -> tirets
        .replace(/-+/g, '-')             // évite les tirets multiples
        .replace(/^-|-$/g, '')           // supprime tirets en début/fin
        .slice(0, 50)                    // respecte la limite de 50 caractères
}
