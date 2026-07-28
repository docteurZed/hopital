export interface PaginationMeta {
    current_page: number
    last_page: number
    per_page: number
    total: number
}

export interface PaginatedResponse<T, TExtra extends Record<string, any> = Record<string, any>> {
    data: T[]
    meta: PaginationMeta
    extra?: TExtra
}
