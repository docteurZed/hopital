import {
    createRouter,
    createWebHistory,
    type RouteLocationNormalized,
    type Router,
    type NavigationGuardNext,
} from 'vue-router'

import authRoutes from './authRoutes'
import publicRoutes from './publicRoutes'
import adminRoutes from './adminRoutes'
import errorRoutes from './errorRoutes'
import { useAuthStore } from '@/stores'
import config from '@/config'

const routes = [...adminRoutes, ...authRoutes, ...errorRoutes, ...publicRoutes]

const appName = config.appName

interface RouteMeta {
    title?: string
    requiresAuth?: boolean
    role?: string[]
    permission?: string | string[]
    internalOnly?: boolean
}

export function setupRouterTitle(router: Router) {
    router.afterEach((to: RouteLocationNormalized) => {
        const meta = to.meta as RouteMeta
        if (meta?.title) {
            document.title = `${appName} | ${meta.title}`
        } else {
            document.title = appName
        }
    })
}

const router = createRouter({
    history: createWebHistory(),
    routes,
    scrollBehavior(to, from, savedPosition) {
        if (savedPosition) {
            return savedPosition
        }
        return { top: 0, behavior: 'smooth' }
    },
})

router.beforeEach(async (to, from, next) => {
    const auth = useAuthStore()

    if (auth.loadingUser) {
        await auth.loadUser()
    }

    const isAuthenticated = auth.isLogged()
    const meta = to.meta as RouteMeta

    if (meta.requiresAuth && !isAuthenticated) {
        return next({ name: 'login' })
    }

    if (isAuthenticated && to.name && ['login', 'forgot-password'].includes(to.name as string)) {
        return next({ name: 'admin.dashboard' })
    }

    if (meta.role && meta.role.length > 0) {
        const userRoleName = auth.user?.role ?? ''
        const hasAccess = meta.role.includes(userRoleName)
        if (!hasAccess) {
            return next({ name: 'forbidden' })
        }
    }

    // Permission checks: `permission` can be a single permission or an array (any match required)
    if (meta.permission) {
        if (Array.isArray(meta.permission)) {
            const hasAny = auth.hasAny(meta.permission as string[])
            if (!hasAny) return next({ name: 'forbidden' })
        } else {
            const has = auth.can(meta.permission as string)
            if (!has) return next({ name: 'forbidden' })
        }
    }

    if (meta.internalOnly && !from.name) {
        return next({ name: 'not-found' })
    }

    return next()
})

setupRouterTitle(router)

export default router
