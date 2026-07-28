<script setup lang="ts">
import config from '@/config'

const name = config.appName

defineProps({
    routeName: {
        type: String,
        default: 'home',
    },
    textClasses: {
        type: String,
        default: 'text-primary',
    },
    whiteImage: {
        type: Boolean,
        default: false,
    },
})
</script>

<template>
    <RouterLink :to="{ name: routeName }" class="flex items-center gap-2 font-bold">
        <span class="flex h-8 items-center justify-center rounded-md">
            <img :src="whiteImage ? '/img/logo/logo-white.png' : '/img/logo/logo.png'" alt="Logo" class="w-8 h-8" />
        </span>
        <h2 class="text-lg" :class="textClasses">
            {{ name }}
        </h2>
    </RouterLink>
</template>
