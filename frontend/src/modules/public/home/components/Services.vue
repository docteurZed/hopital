<script setup lang="ts">
import { Stethoscope, Baby, Microscope, Waves, HeartPulse, Bone } from 'lucide-vue-next'

const services = [
    {
        name: 'Médecine Générale',
        description: 'Consultations, hospitalisation, petite chirurgie, circoncision et soins infirmiers.',
        icon: Stethoscope,
    },
    {
        name: 'Maternité',
        description: 'Consultations prénatales et postnatales, accouchement, planification familiale, consultations gynécologiques et vaccination.',
        icon: Baby,
    },
    {
        name: 'Laboratoire d\'Analyses Médicales',
        description: 'Analyses biologiques et examens de laboratoire réalisés par des techniciens supérieurs qualifiés.',
        icon: Microscope,
    },
    {
        name: 'Échographie',
        description: 'Examens échographiques pour le diagnostic, le suivi de grossesse et le suivi médical.',
        icon: Waves,
    },
    {
        name: 'Électrocardiogramme',
        description: 'Exploration fonctionnelle cardiaque pour un dépistage rapide et fiable.',
        icon: HeartPulse,
    },
    {
        name: 'Soins de Kinésithérapie',
        description: 'Rééducation fonctionnelle assurée par des kinésithérapeutes diplômés.',
        icon: Bone,
    },
]
</script>

<template>
    <section id="services" class="mx-auto max-w-7xl px-4 md:px-16 py-16 md:py-28">
        <div class="mx-auto max-w-2xl text-center">
            <span class="text-sm font-semibold uppercase tracking-[0.2em] text-secondary">
                Nos prestations
            </span>
            <h2 class="mt-3 font-heading text-4xl font-semibold text-foreground sm:text-4xl md:text-5xl">
                Un parcours de soins complet, sous un même toit
            </h2>
            <p class="mt-4 text-muted-foreground">
                De la consultation courante aux interventions spécialisées, nos services couvrent
                l\u2019essentiel des besoins de santé de toute la famille.
            </p>
        </div>

        <div class="mt-14 grid gap-6 sm:grid-cols-2 lg:grid-cols-3">
            <div v-for="service in services" :key="service.name"
                class="group rounded-2xl border border-border bg-card p-7 transition-all hover:-translate-y-1 hover:border-primary/30 hover:shadow-lg hover:shadow-primary/10">

                <div
                    class="flex h-12 w-12 items-center justify-center rounded-xl bg-primary/10 text-primary transition-colors group-hover:bg-primary group-hover:text-primary-foreground">
                    <component :is="service.icon" class="h-6 w-6" />
                </div>

                <h3 class="mt-5 font-heading text-lg font-semibold text-foreground">
                    {{ service.name }}
                </h3>

                <p class="mt-2 text-sm leading-relaxed text-muted-foreground">
                    {{ service.description }}
                </p>
            </div>
        </div>
    </section>
</template>