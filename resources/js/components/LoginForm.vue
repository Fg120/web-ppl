<script setup lang="ts">
import type { HTMLAttributes } from "vue"
import { cn } from "@/lib/utils"
import { Button } from "@/components/ui/button"
import {
    Field,
    FieldDescription,
    FieldGroup,
    FieldLabel,
    FieldSeparator,
} from "@/components/ui/field"
import { Input } from "@/components/ui/input"
import { Checkbox } from "@/components/ui/checkbox"
import { Spinner } from "@/components/ui/spinner"
import InputError from "@/components/InputError.vue"
import PasswordInput from "@/components/PasswordInput.vue"
import TextLink from "@/components/TextLink.vue"
import { useForm, Link } from "@inertiajs/vue3"

const props = defineProps<{
    class?: HTMLAttributes["class"]
    status?: string
    canResetPassword?: boolean
}>()

const form = useForm({
    email: '',
    password: '',
    remember: false,
})

const submit = () => {
    form.post('/login', {
        onFinish: () => form.reset('password'),
    })
}
</script>

<template>
    <form :class="cn('flex flex-col gap-6', props.class)" @submit.prevent="submit">
        <div class="flex flex-col gap-6">
            <div class="flex flex-col items-center gap-1 text-center">
                <h1 class="text-2xl font-bold">
                    Login ke akun anda
                </h1>
                <p class="text-muted-foreground text-sm text-balance">
                    Masukkan email anda di bawah untuk login ke akun anda
                </p>
            </div>

            <div v-if="status" class="mb-4 text-center text-sm font-medium text-green-600">
                {{ status }}
            </div>

            <Field>
                <div class="grid gap-2">
                    <FieldLabel for="email">
                        Email
                    </FieldLabel>
                    <Input id="email" type="email" placeholder="m@example.com" required autofocus autocomplete="email"
                        v-model="form.email" />
                    <InputError :message="form.errors.email" />
                </div>
            </Field>

            <Field>
                <div class="grid gap-2">
                    <div class="flex items-center">
                        <FieldLabel for="password">
                            Password
                        </FieldLabel>
                        <!-- <TextLink v-if="canResetPassword" href="/forgot-password"
                            class="ml-auto text-sm underline-offset-4 hover:underline">
                            Forgot your password?
                        </TextLink> -->
                    </div>
                    <PasswordInput id="password" name="password" required autocomplete="current-password"
                        placeholder="Password" v-model="form.password" />
                    <InputError :message="form.errors.password" />
                </div>
            </Field>

            <Field>
                <div class="flex items-center space-x-3">
                    <Checkbox id="remember" name="remember" :checked="form.remember"
                        @update:checked="form.remember = $event" />
                    <FieldLabel for="remember" class="font-normal cursor-pointer mt-0">Remember me</FieldLabel>
                </div>
            </Field>

            <Field>
                <Button type="submit" :disabled="form.processing" class="w-full">
                    <Spinner v-if="form.processing" class="mr-2" />
                    Login
                </Button>
            </Field>
            <!-- <FieldSeparator>Or continue with</FieldSeparator>
            <Field>
                <div class="grid gap-4">
                    <Button variant="outline" type="button" class="w-full">
                        <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24">
                            <path
                                d="M12 .297c-6.63 0-12 5.373-12 12 0 5.303 3.438 9.8 8.205 11.385.6.113.82-.258.82-.577 0-.285-.01-1.04-.015-2.04-3.338.724-4.042-1.61-4.042-1.61C4.422 18.07 3.633 17.7 3.633 17.7c-1.087-.744.084-.729.084-.729 1.205.084 1.838 1.236 1.838 1.236 1.07 1.835 2.809 1.305 3.495.998.108-.776.417-1.305.76-1.605-2.665-.3-5.466-1.332-5.466-5.93 0-1.31.465-2.38 1.235-3.22-.135-.303-.54-1.523.105-3.176 0 0 1.005-.322 3.3 1.23.96-.267 1.98-.399 3-.405 1.02.006 2.04.138 3 .405 2.28-1.552 3.285-1.23 3.285-1.23.645 1.653.24 2.873.12 3.176.765.84 1.23 1.91 1.23 3.22 0 4.61-2.805 5.625-5.475 5.92.42.36.81 1.096.81 2.22 0 1.606-.015 2.896-.015 3.286 0 .315.21.69.825.57C20.565 22.092 24 17.592 24 12.297c0-6.627-5.373-12-12-12"
                                fill="currentColor" />
                        </svg>
                        Login with GitHub
                    </Button>
                    <FieldDescription class="text-center">
                        Don't have an account?
                        <Link href="/register" class="underline underline-offset-4 hover:text-primary">Sign up</Link>
                    </FieldDescription>
                </div>
            </Field> -->
        </div>
    </form>
</template>
