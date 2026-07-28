export interface Holidays {
    id: number
    name: string
    date: string
    created_at?: string
    updated_at?: string
}

export interface HolidayDto {
    name: string
    date: string
}

export interface HolidayListQuery {
    page?: number
    per_page?: number
    search?: string
}
