<script setup lang="ts">
import { PhoneCall, MapPin, Clock3, Mail } from 'lucide-vue-next'
import config from '@/config'

const appConfig = config
</script>

<template>
    <section id="rendez-vous" class="mx-auto max-w-7xl px-4 md:px-16 py-16 md:py-24">
        <div class="mx-auto max-w-2xl text-center">
            <span class="text-sm font-semibold uppercase tracking-[0.2em] text-secondary">
                Rendez-vous &amp; contact
            </span>
            <h2 class="mt-3 font-heading text-3xl font-semibold text-foreground sm:text-4xl">
                Une question, un besoin ? Nous sommes là
            </h2>
        </div>

        <div class="relative mt-10 overflow-hidden rounded-3xl bg-primary/80 px-8 py-14 sm:px-16">
            <div class="absolute inset-0 bg-gradient-to-br from-secondary/20 via-transparent to-transparent">
            </div>

            <div class="relative grid gap-10 lg:grid-cols-[1.3fr_1fr] lg:items-center">
                <div>
                    <h3 class="font-heading text-3xl font-semibold text-white sm:text-4xl">
                        Votre santé est notre priorité
                    </h3>
                    <p class="mt-4 max-w-xl text-white/80 leading-relaxed">
                        Prenez rendez-vous en quelques minutes, posez-nous vos questions, ou
                        appelez notre standard disponible 24h/24 pour toute urgence.
                    </p>
                </div>

                <div class="flex flex-col gap-4 rounded-2xl bg-white/10 backdrop-blur p-6 ring-1 ring-white/15">
                    <div class="flex items-start gap-3 text-white">
                        <MapPin class="h-5 w-5 shrink-0 text-secondary mt-0.5" />
                        <p class="text-sm leading-relaxed">
                            {{ appConfig.appAddress }}
                        </p>
                    </div>
                    <div class="flex items-start gap-3 text-white">
                        <Clock3 class="h-5 w-5 shrink-0 text-secondary mt-0.5" />
                        <p class="text-sm leading-relaxed">
                            Ouvert 24h/24, 7j/7
                        </p>
                    </div>
                    <div class="flex items-start gap-3 text-white">
                        <PhoneCall class="h-5 w-5 shrink-0 text-secondary mt-0.5" />
                        <a :href="`tel:${appConfig.appPhone}`" class="text-sm leading-relaxed hover:underline">
                            {{ appConfig.appPhone }}
                        </a>
                    </div>
                    <div class="flex items-start gap-3 text-white">
                        <Mail class="h-5 w-5 shrink-0 text-secondary mt-0.5" />
                        <a :href="`mailto:${appConfig.appEmail}`" class="text-sm leading-relaxed hover:underline">
                            {{ appConfig.appEmail }}
                        </a>
                    </div>
                </div>
            </div>
        </div>
    </section>
</template>