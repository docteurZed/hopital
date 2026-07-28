<script setup lang="ts">
const features = [
    {
        title: 'Assurance Maladie Universelle',
        description: 'Conventionné AMU-CNSS et AMU-INAM pour une prise en charge simplifiée de vos soins.',
    },
    {
        title: 'Ouvert 24h/24, 7j/7',
        description: 'Une équipe médicale disponible de jour comme de nuit, tous les jours de l\'année.',
    },
    {
        title: 'Personnel de santé compétent',
        description: 'Médecins, infirmiers diplômés d\'État, sages-femmes et techniciens supérieurs de laboratoire.',
    },
    {
        title: 'Prise en charge complète',
        description: 'Médecine générale, maternité, laboratoire, échographie et rééducation réunis sur un même site.',
    },
]
</script>

<template>
    <section class="bg-accent/40">
        <div class="mx-auto max-w-7xl px-4 md:px-16 py-16 md:py-28">
            <div class="grid gap-12 lg:grid-cols-2 lg:items-center">
                <div class="order-2 lg:order-1">
                    <div class="relative aspect-[5/4] w-full overflow-hidden rounded-2xl shadow-lg">
                        <img src="/img/plateau-technique.jpg" alt="Plateau technique du CMS Saint Augustin"
                            class="h-full w-full object-cover" />
                    </div>
                </div>

                <div class="order-1 lg:order-2">
                    <span class="text-sm font-semibold uppercase tracking-[0.2em] text-secondary">
                        Pourquoi nous choisir
                    </span>
                    <h2 class="mt-3 font-heading text-3xl font-semibold text-foreground sm:text-4xl md:text-5xl">
                        Une prise en charge pensée pour rassurer
                    </h2>

                    <div class="mt-10 space-y-7">
                        <div v-for="feature in features" :key="feature.title" class="flex gap-4">
                            <div
                                class="mt-0.5 flex h-9 w-9 shrink-0 items-center justify-center rounded-full bg-primary text-primary-foreground">
                                <svg viewBox="0 0 24 24" class="h-4 w-4" fill="none" stroke="currentColor"
                                    stroke-width="2.5">
                                    <path d="M5 12l5 5L20 7" stroke-linecap="round" stroke-linejoin="round" />
                                </svg>
                            </div>
                            <div>
                                <h3 class="font-heading text-lg font-semibold text-foreground">
                                    {{ feature.title }}
                                </h3>
                                <p class="mt-1 text-sm leading-relaxed text-muted-foreground">
                                    {{ feature.description }}
                                </p>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>
</template>