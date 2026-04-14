<script setup lang="ts">
import { Form, Head } from '@inertiajs/vue3';
import InputError from '@/components/InputError.vue';
import PasswordInput from '@/components/PasswordInput.vue';
import TextLink from '@/components/TextLink.vue';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { Spinner } from '@/components/ui/spinner';
import { login } from '@/routes';
import { store } from '@/routes/register';
import { Card, CardHeader, CardTitle, CardDescription, CardContent } from '@/components/ui/card';
import AuthBackground from '@/components/AuthBackground.vue';
import { GalleryVerticalEnd } from "lucide-vue-next";
</script>

<template>

    <Head title="Register" />
    <AuthBackground />

    <div class="relative z-10 min-h-screen flex items-center justify-center p-6">
        <Card class="w-full max-w-md shadow-2xl backdrop-blur-sm bg-background/95">
            <CardHeader class="space-y-2 text-center pb-6">
                <div class="flex justify-center mb-2">
                    <div class="bg-primary text-primary-foreground flex size-8 items-center justify-center rounded-md">
                        <GalleryVerticalEnd class="size-5" />
                    </div>
                </div>
                <CardTitle class="text-2xl font-bold">Create an account</CardTitle>
                <CardDescription>Enter your details below to create your account</CardDescription>
            </CardHeader>
            <CardContent>
                <Form v-bind="store.form()" :reset-on-success="['password', 'password_confirmation']"
                    v-slot="{ errors, processing }" class="flex flex-col gap-6">
                    <div class="grid gap-6">
                        <div class="grid gap-2">
                            <Label for="name">Name</Label>
                            <Input id="name" type="text" required autofocus :tabindex="1" autocomplete="name"
                                name="name" placeholder="Full name" />
                            <InputError :message="errors.name" />
                        </div>

                        <div class="grid gap-2">
                            <Label for="email">Email address</Label>
                            <Input id="email" type="email" required :tabindex="2" autocomplete="email" name="email"
                                placeholder="email@example.com" />
                            <InputError :message="errors.email" />
                        </div>

                        <div class="grid gap-2">
                            <Label for="password">Password</Label>
                            <PasswordInput id="password" required :tabindex="3" autocomplete="new-password"
                                name="password" placeholder="Password" />
                            <InputError :message="errors.password" />
                        </div>

                        <div class="grid gap-2">
                            <Label for="password_confirmation">Confirm password</Label>
                            <PasswordInput id="password_confirmation" required :tabindex="4" autocomplete="new-password"
                                name="password_confirmation" placeholder="Confirm password" />
                            <InputError :message="errors.password_confirmation" />
                        </div>

                        <Button type="submit" class="mt-2 w-full" tabindex="5" :disabled="processing"
                            data-test="register-user-button">
                            <Spinner v-if="processing" />
                            Create account
                        </Button>
                    </div>

                    <div class="text-center text-sm text-muted-foreground">
                        Already have an account?
                        <TextLink :href="login()" class="underline underline-offset-4" :tabindex="6">Log in</TextLink>
                    </div>
                </Form>
            </CardContent>
        </Card>
    </div>
</template>
