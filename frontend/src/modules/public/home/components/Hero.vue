<script setup lang="ts">
import { Button } from '@/components'
import { PhoneCall } from 'lucide-vue-next'
import { useRoute, useRouter } from 'vue-router'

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
</script>

<template>
    <section class="relative isolate overflow-hidden">
        <div class="absolute inset-0 bg-cover bg-center" style="background-image: url('/img/hero-equipe.jpg')">
        </div>

        <div class="absolute inset-0 bg-gradient-to-r from-primary/90 via-primary/60 to-secondary/20">
        </div>
        <div class="absolute inset-0 bg-gradient-to-t from-primary/70 via-transparent to-transparent">
        </div>

        <div class="relative mx-auto max-w-7xl px-4 md:px-16 py-28 md:py-36">
            <div class="max-w-xl">
                <div
                    class="inline-flex items-center gap-2 rounded-full bg-white/10 backdrop-blur px-4 py-2 text-sm font-medium text-white ring-1 ring-white/20">
                    <span class="relative flex h-2 w-2">
                        <span
                            class="absolute inline-flex h-full w-full animate-ping rounded-full bg-secondary opacity-75"></span>
                        <span class="relative inline-flex h-2 w-2 rounded-full bg-secondary"></span>
                    </span>
                    Garde permanente · 24h/24 · 7j/7
                </div>

                <h1 class="mt-6 font-heading text-4xl md:text-5xl font-semibold leading-tight text-white">
                    Des professionnels de santé
                    <span class="text-secondary">à votre écoute</span>
                </h1>

                <p class="mt-6 text-lg text-white/85 max-w-lg">
                    Le Centre Médico-Social Saint Augustin vous accueille pour une prise en charge
                    médicale et sociale complète, conventionnée INAM & AMU, dans un environnement humain
                    et accessible.
                </p>

                <div class="mt-8 flex gap-4 flex-wrap">
                    <Button @click="goToSection('#rendez-vous')" size="lg"
                        class="bg-secondary text-secondary-foreground hover:bg-secondary/90">
                        <PhoneCall class="h-4 w-4" />
                        Nous appeler
                    </Button>

                    <Button @click="goToSection('#services')" size="lg" variant="outline" class="">
                        Découvrir nos services
                    </Button>
                </div>
            </div>
        </div>
    </section>
</template>