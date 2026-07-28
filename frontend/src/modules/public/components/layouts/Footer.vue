<script setup lang="ts">
import { RouterLink } from 'vue-router'
import config from '@/config'
import { MapPin, PhoneCall, Clock3, Mail, Heart } from 'lucide-vue-next'
import { useRoute, useRouter } from 'vue-router'
import { Logo } from '@/components'

const appConfig = config

const route = useRoute()
const router = useRouter()

const goToSection = async (hash: string) => {
    if (route.name === 'home') {
        document.querySelector(hash)?.scrollIntoView({
            behavior: 'smooth',
        })
    } else {
        await router.push({ name: 'home', hash })
    }
}

const quickLinks = [
    { label: 'À propos', to: { name: 'home', hash: '#about' } },
    { label: 'Nos services', to: { name: 'home', hash: '#services' } },
    { label: 'Partenaires', to: { name: 'home', hash: '#partenaires' } },
    { label: 'Prendre rendez-vous', to: { name: 'home', hash: '#rendez-vous' } },
]

const partners = [
    { name: 'AMU', logo: '/img/logo/logo-amu.png' },
    { name: 'INAM', logo: '/img/logo/logo-inam.png' },
]
</script>

<template>
    <footer class="border-t border-border/60 bg-primary/80 text-foreground">
        <div class="mx-auto max-w-7xl px-6 py-14 md:px-16">
            <div class="grid gap-10 sm:grid-cols-2 lg:grid-cols-4">
                <div class="lg:col-span-1">
                    
                    <Logo :white-image="true" textClasses="text-white" />

                    <p class="mt-3 text-sm leading-relaxed text-white/70">
                        Une prise en charge médicale et sociale complète, conventionnée AMU,
                        ouverte 24h/24 et 7j/7.
                    </p>
                    <div class="mt-5 flex flex-wrap items-center gap-4">
                        <img v-for="partner in partners" :key="partner.name" :src="partner.logo" :alt="partner.name"
                            class="h-8 object-contain opacity-90" />
                    </div>
                </div>

                <div>
                    <h3 class="text-sm font-semibold uppercase tracking-wider text-secondary">
                        Navigation
                    </h3>
                    <ul class="mt-4 space-y-3 text-sm text-white/75">
                        <li v-for="link in quickLinks" :key="link.label">
                            <button type="button" class="cursor-pointer transition-colors hover:text-white"
                                @click="goToSection(link.to.hash as string)">
                                {{ link.label }}
                            </button>
                        </li>
                    </ul>
                </div>

                <div>
                    <h3 class="text-sm font-semibold uppercase tracking-wider text-secondary">
                        Contact
                    </h3>
                    <ul class="mt-4 space-y-3 text-sm text-white/75">
                        <li class="flex items-start gap-2">
                            <MapPin class="mt-0.5 h-4 w-4 shrink-0 text-secondary" />
                            <span>{{ appConfig.appAddress }}</span>
                        </li>
                        <li class="flex items-center gap-2">
                            <PhoneCall class="h-4 w-4 shrink-0 text-secondary" />
                            <span>
                                {{ appConfig.appPhone }}
                            </span>
                        </li>
                        <li class="flex items-center gap-2">
                            <Mail class="h-4 w-4 shrink-0 text-secondary" />
                            <a :href="`mailto:${appConfig.appEmail}`" class="hover:text-white">
                                {{ appConfig.appEmail }}
                            </a>
                        </li>
                    </ul>
                </div>

                <!-- Horaires -->
                <div>
                    <h3 class="text-sm font-semibold uppercase tracking-wider text-secondary">
                        Permanence
                    </h3>
                    <div class="mt-4 flex items-start gap-2 text-sm text-white/75">
                        <Clock3 class="mt-0.5 h-4 w-4 shrink-0 text-secondary" />
                        <span>Ouvert 24h/24, 7j/7 y compris les jours
                            fériés.</span>
                    </div>
                </div>
            </div>

            <div class="mt-12 h-px w-full bg-white/10"></div>

            <div class="mt-6 flex flex-col items-center justify-between gap-3 text-xs text-white/60 sm:flex-row">
                <p>© {{ new Date().getFullYear() }} {{ appConfig.appName }} — Tous droits réservés.</p>
                <p class="flex items-center gap-1">
                    Développé avec 
                    <span class="text-secondary">
                        <Heart class="h-3 w-3" />
                    </span> par
                    <a href="mailto:amoszotepe11@gmail.com" target="_blank" class="font-medium text-white/80 transition-colors hover:text-secondary">
                        docteurZed
                    </a>
                </p>
            </div>
        </div>
    </footer>
</template>