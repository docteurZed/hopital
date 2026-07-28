<script setup lang="ts">
import { HeartHandshake, ShieldCheck, Users2 } from 'lucide-vue-next'

const values = [
    {
        title: 'Proximité',
        description: 'Un centre à l\'écoute de chaque patient et de sa famille.',
        icon: HeartHandshake,
    },
    {
        title: 'Rigueur médicale',
        description: 'Une équipe pluridisciplinaire formée, des protocoles suivis et un plateau technique adapté.',
        icon: ShieldCheck,
    },
    {
        title: 'Accessibilité',
        description: 'Conventionné AMU-CNSS et INAM pour que les soins restent accessibles à tous.',
        icon: Users2,
    },
]
</script>

<template>
    <section id="about" class="mx-auto max-w-7xl px-4 md:px-16 py-16 md:py-28">
        <div class="grid gap-12 lg:grid-cols-2 lg:items-center">
            <div>
                <span class="text-sm font-semibold uppercase tracking-[0.2em] text-secondary">
                    Qui sommes-nous
                </span>
                <h2 class="mt-3 font-heading text-3xl font-semibold text-foreground sm:text-4xl md:text-5xl">
                    Un centre médico-social au service de tous
                </h2>
                <p class="mt-6 text-muted-foreground leading-relaxed">
                    Le Centre Médico-Social Saint Augustin accueille chaque jour des patients
                    pour une prise en charge médicale et sociale de proximité. Médecine générale,
                    maternité, laboratoire, échographie et kinésithérapie sont réunis sur un même
                    site, avec une permanence assurée 24h/24 et 7j/7.
                </p>
                <p class="mt-4 text-muted-foreground leading-relaxed">
                    Conventionné avec l'Assurance Maladie Universelle (AMU-CNSS et INAM),
                    notre centre s'engage à rendre les soins accessibles, sans compromis sur
                    la qualité de la prise en charge.
                </p>

                <div class="mt-10 grid gap-6 sm:grid-cols-3">
                    <div v-for="value in values" :key="value.title">
                        <div class="flex h-10 w-10 items-center justify-center rounded-lg bg-primary/10 text-primary">
                            <component :is="value.icon" class="h-5 w-5" />
                        </div>
                        <h3 class="mt-3 font-heading text-sm font-semibold text-foreground">
                            {{ value.title }}
                        </h3>
                        <p class="mt-1 text-xs leading-relaxed text-muted-foreground">
                            {{ value.description }}
                        </p>
                    </div>
                </div>
            </div>

            <div class="relative aspect-[4/5] w-full overflow-hidden rounded-2xl shadow-lg">
                <img src="/img/equipe-accueil.jpg" alt="Équipe du CMS Saint Augustin"
                    class="h-full w-full object-cover" />
            </div>
        </div>
    </section>
</template>