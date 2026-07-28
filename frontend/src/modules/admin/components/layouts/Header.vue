<script setup lang="ts">
import { useRouter } from 'vue-router'
import {
    Avatar,
    AvatarFallback,
    Button,
    Dialog,
    DialogContent,
    DialogDescription,
    DialogFooter,
    DialogHeader,
    DialogTitle,
    DropdownMenu,
    DropdownMenuItem,
    DropdownMenuTrigger,
    DropdownMenuContent,
    ThemeSwitcher
} from '@/components'
import { LogOut, Menu, User } from 'lucide-vue-next'
import { useAuthStore } from '@/stores'
import { ref } from 'vue'
import { toast } from 'vue-sonner'

const emit = defineEmits(['toggle-sidebar', 'toggle-mobile-sidebar'])

const router = useRouter()

const auth = useAuthStore()

const logoutDialogOpen = ref(false)
const isLoggingOut = ref(false)

const logout = async () => {
    if (isLoggingOut.value) return
    isLoggingOut.value = true

    try {
        await auth.logout()
        logoutDialogOpen.value = false
        router.push({ name: 'login' })
    } catch (error) {
        toast.error('Une erreur est survenue lors de la déconnexion.')
    } finally {
        isLoggingOut.value = false
    }
}
</script>

<template>
    <header
        class="flex items-center justify-between px-6 py-4 border-b border-border bg-muted backdrop-blur-md flex-shrink-0 h-20">
        <div class="flex items-center gap-4">
            <button class="lg:hidden p-1.5 rounded-lg hover:bg-accent cursor-pointer"
                @click="emit('toggle-mobile-sidebar')">
                <Menu class="w-6 h-6 text-muted-foreground" />
            </button>

            <button
                class="hidden lg:flex rounded-lg hover:bg-accent items-center justify-center transition-colors flex-shrink-0 cursor-pointer p-1.5"
                @click="emit('toggle-sidebar')">
                <Menu class="text-muted-foreground w-6 h-6" />
            </button>
        </div>

        <div class="flex items-center gap-2">
            <ThemeSwitcher class="text-muted-foreground" />

            <DropdownMenu>
                <DropdownMenuTrigger>
                    <Avatar class="cursor-pointer w-10 h-10">
                        <AvatarFallback
                            class="bg-gradient-to-br from-primary to-secondary flex items-center justify-center text-xs font-bold text-white">
                            {{ auth.user?.initials }}
                        </AvatarFallback>
                    </Avatar>
                </DropdownMenuTrigger>

                <DropdownMenuContent>
                    <DropdownMenuItem @click="router.push({ name: 'admin.profile' })" class="cursor-pointer">
                        <User class="w-4 h-4 mr-2" />
                        Mon profil
                    </DropdownMenuItem>
                    <DropdownMenuItem @click="logoutDialogOpen = true" class="text-destructive cursor-pointer">
                        <LogOut class="w-4 h-4 mr-2" />
                        Se déconnecter
                    </DropdownMenuItem>
                </DropdownMenuContent>
            </DropdownMenu>
        </div>
    </header>

    <Dialog v-model:open="logoutDialogOpen">
        <DialogContent>
            <DialogHeader>
                <DialogTitle> Confirmer la déconnexion </DialogTitle>
                <DialogDescription> Êtes-vous sûr de vouloir vous déconnecter ? </DialogDescription>
            </DialogHeader>

            <DialogFooter class="gap-2">
                <Button variant="outline" @click="logoutDialogOpen = false"> Annuler </Button>

                <Button :disabled="isLoggingOut" variant="destructive" @click="logout">
                    <template v-if="isLoggingOut"> Déconnexion... </template>
                    <template v-else>
                        <LogOut />
                        Se déconnecter
                    </template>
                </Button>
            </DialogFooter>
        </DialogContent>
    </Dialog>
</template>
