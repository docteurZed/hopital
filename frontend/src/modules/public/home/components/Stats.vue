<script setup lang="ts">
const stats = [
    { value: '24h/24', label: 'Permanence médicale' },
    { value: '7j/7', label: 'Disponibilité' },
    { value: 'AMU', label: 'Assurance prise en charge' },
    { value: 'INAM · CNSS', label: 'Conventions partenaires' },
]
</script>

<template>
    <section class="border-y border-border/80 bg-card">
        <div class="mx-auto grid max-w-7xl grid-cols-2 gap-8 px-8 md:px-16 py-12 lg:grid-cols-4">
            <div v-for="stat in stats" :key="stat.label" class="text-center lg:text-left">
                <p class="font-heading text-3xl font-semibold text-primary sm:text-4xl">{{ stat.value }}</p>
                <p class="mt-1 text-sm text-muted-foreground">{{ stat.label }}</p>
            </div>
        </div>
    </section>
</template>