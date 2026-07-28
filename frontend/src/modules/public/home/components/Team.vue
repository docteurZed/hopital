<script setup lang="ts">
import { Users } from 'lucide-vue-next'

const staffCategories = [
    'Médecins généralistes',
    'Infirmiers diplômés d\'État',
    'Sages-femmes',
    'Techniciens supérieurs de laboratoire',
    'Kinésithérapeutes',
]
</script>

<template>
    <section>
        <div class="mx-auto max-w-7xl px-8 md:px-16 py-16">
            <div class="flex flex-col items-center text-center gap-3">
                <div class="flex h-12 w-12 items-center justify-center rounded-full bg-primary/10 text-primary">
                    <Users class="h-6 w-6" />
                </div>
                <h2 class="font-heading text-3xl font-semibold text-foreground sm:text-4xl">
                    Une équipe pluridisciplinaire
                </h2>
                <p class="max-w-xl text-muted-foreground">
                    Nos équipes réunissent des professionnels qualifiés pour couvrir l\u2019ensemble
                    de votre parcours de soin.
                </p>
            </div>

            <div class="mt-10 flex flex-wrap justify-center gap-3">
                <span v-for="role in staffCategories" :key="role"
                    class="rounded-full border border-border bg-background px-5 py-2 text-sm font-medium text-foreground">
                    {{ role }}
                </span>
            </div>
        </div>
    </section>
</template>