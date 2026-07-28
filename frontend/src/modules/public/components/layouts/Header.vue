<script setup lang="ts">
import { onBeforeUnmount, onMounted, ref } from 'vue'
import { Menu, X, Info, Stethoscope, PhoneCall, Handshake } from 'lucide-vue-next'
import { useRoute, useRouter } from 'vue-router'

import {
    Logo,
    ThemeSwitcher,
    Button,
} from '@/components'

const PHONE_DISPLAY = '(00228) 92 96 46 74'
const PHONE_HREF = 'tel:+22892964674'
const CONTACT_HASH = '#rendez-vous'

const router = useRouter()
const route = useRoute()

const open = ref(false)
const scrolled = ref(false)

const menuItems = [
    { name: 'À propos', routeName: 'home', hash: '#about', icon: Info },
    { name: 'Services', routeName: 'home', hash: '#services', icon: Stethoscope },
    { name: 'Partenaires', routeName: 'home', hash: '#partenaires', icon: Handshake },
]

const isActive = (hash?: string) => {
    if (hash) return route.hash === hash
    return route.name === 'home' && !route.hash
}

// Fonction générique de scroll/navigation par ancre, réutilisée
// par les liens du menu ET par les boutons de contact.
const scrollToHash = async (hash: string) => {
    open.value = false

    if (route.name === 'home') {
        document.querySelector(hash)?.scrollIntoView({ behavior: 'smooth' })
        history.replaceState(null, '', hash)
    } else {
        await router.push({ name: 'home', hash })
    }
}

const navigate = (link: (typeof menuItems)[number]) => scrollToHash(link.hash)

const goToContact = () => scrollToHash(CONTACT_HASH)

const onScroll = () => {
    scrolled.value = window.scrollY > 8
}

onMounted(() => window.addEventListener('scroll', onScroll, { passive: true }))
onBeforeUnmount(() => window.removeEventListener('scroll', onScroll))
</script>

<template>
    <div class="fixed left-0 right-0 top-0 z-50">
        <nav class="flex items-center justify-between px-4 md:px-16 py-6 transition-colors duration-200" :class="scrolled
            ? 'border-b border-border/60 bg-muted shadow-sm backdrop-blur-xl'
            : ''">
            <Logo :white-image="scrolled ? false : true" :textClasses="scrolled ? 'text-primary' : 'text-white'" />

            <div class="hidden items-center gap-6 md:flex">
                <div v-for="link in menuItems" :key="link.name" class="relative">
                    <button
                        class="cursor-pointer rounded px-2 py-2 text-sm font-medium transition-colors duration-200 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-primary/50"
                        :class="isActive(link.hash)
                            ? scrolled
                                ? 'text-primary'
                                : 'text-secondary hover:text-primary/80'
                            : scrolled
                                ? 'text-foreground hover:text-primary/80'
                                : 'text-white/80 hover:text-primary/80'
                            " @click="navigate(link)">
                        {{ link.name }}
                    </button>

                    <span v-if="isActive(link.hash) && scrolled"
                        class="absolute -bottom-[25px] left-1/2 h-0.5 w-8 -translate-x-1/2 rounded-full bg-primary transition-all duration-300" />
                </div>
            </div>

            <div class="flex items-center gap-2">
                <Button size="sm"
                    class="hidden md:inline-flex bg-secondary text-secondary-foreground hover:bg-secondary/90 text-white"
                    @click="goToContact">
                    <PhoneCall class="h-4 w-4" />
                    Nous contacter
                </Button>

                <ThemeSwitcher :all-white="!scrolled" />

                <Button variant="ghost" size="icon" class="rounded-xl md:hidden" aria-label="Ouvrir le menu"
                    :aria-expanded="open" @click="open = true">
                    <Menu class="h-8 w-8" />
                </Button>
            </div>
        </nav>
    </div>

    <Transition enter-active-class="transition duration-300 ease-out" enter-from-class="opacity-0 scale-95"
        enter-to-class="opacity-100 scale-100" leave-active-class="transition duration-200 ease-in"
        leave-from-class="opacity-100 scale-100" leave-to-class="opacity-0 scale-95">
        <div v-if="open" class="fixed inset-0 z-[100] bg-background/95 backdrop-blur-xl">
            <div class="flex h-full flex-col">
                <div class="flex items-center justify-between border-b border-border/50 p-6">
                    <Logo />

                    <Button variant="ghost" size="icon" class="rounded-full" aria-label="Fermer le menu"
                        @click="open = false">
                        <X class="h-8 w-8" />
                    </Button>
                </div>

                <div class="flex flex-1 flex-col divide-y divide-border/60 overflow-y-auto">
                    <button v-for="link in menuItems" :key="link.name"
                        class="group flex h-16 w-full items-center justify-center gap-3 text-lg font-semibold transition-all duration-200 cursor-pointer hover:text-secondary/80"
                        :class="isActive(link.hash) ? 'text-primary' : 'text-foreground/80 hover:bg-muted hover:text-foreground'"
                        @click="navigate(link)">
                        <component :is="link.icon"
                            class="h-5 w-5 transition-transform duration-200 group-hover:scale-110" />
                        {{ link.name }}
                    </button>
                </div>

                <div class="flex flex-col items-center gap-4 p-6">
                    <button @click="goToContact" type="button"
                        class="flex w-full items-center justify-center gap-2 rounded-xl bg-secondary py-3 font-semibold text-secondary-foreground cursor-pointer transition-colors duration-200 hover:bg-secondary/90">
                        <PhoneCall class="h-4 w-4" />
                        Nous contacter
                    </button>
                    <ThemeSwitcher />
                </div>
            </div>
        </div>
    </Transition>
</template>