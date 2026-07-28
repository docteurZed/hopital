<script setup lang="ts">
import { PublicWrapper } from '../components'
import { About, Hero, Stats, Services, Choice, Team, Partner, Contact } from './components'

</script>

<template>
    <PublicWrapper>
        <div class="flex flex-col">
            <Hero />

            <Stats />

            <About />

            <Services />

            <Choice />

            <Team />

            <Partner />
            
            <Contact />
        </div>
    </PublicWrapper>
</template>
