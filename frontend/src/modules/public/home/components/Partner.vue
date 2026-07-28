<script setup lang="ts">
const partners = [
    {
        name: 'AMU',
        description: 'Assurance Maladie Universelle',
        logo: '/img/logo/logo-amu.png'
    },
    {
        name: 'INAM',
        description: 'Institut National d\'Assurance Maladie',
        logo: '/img/logo/logo-inam.png'
    },
]
</script>

<template>
    <section id="partenaires" class="bg-accent/40">
        <div class="mx-auto max-w-5xl px-8 md:px-16 py-16 md:py-24">
            <div class="text-center">
                <span class="text-sm font-semibold uppercase tracking-[0.2em] text-secondary">
                    Nos partenaires
                </span>
                <h2 class="mt-3 font-heading text-3xl font-semibold text-foreground sm:text-4xl">
                    Assurance Maladie Universelle
                </h2>
                <p class="mx-auto mt-4 max-w-xl text-muted-foreground">
                    Le CMS Saint Augustin est conventionné avec les organismes d'assurance maladie
                    partenaires, pour une prise en charge simplifiée de vos soins.
                </p>
            </div>

            <div class="grid sm:grid-cols-3 gap-6 mt-12">
                <div v-for="partner in partners" :key="partner.name"
                    class="flex flex-col items-center gap-3 rounded-2xl border border-border bg-card p-8 text-center">
                    <img :src="partner.logo" :alt="partner.name" class="h-16 object-contain" />
                    <!-- <h3 class="font-heading font-semibold text-foreground">{{ partner.name }}</h3> -->
                    <p class="text-sm text-muted-foreground">{{ partner.description }}</p>
                </div>
            </div>
        </div>
    </section>
</template>