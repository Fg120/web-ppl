<script setup lang="ts">
import { Form, Head } from '@inertiajs/vue3';
import InputError from '@/components/InputError.vue';
import TextLink from '@/components/TextLink.vue';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { Spinner } from '@/components/ui/spinner';
import { login } from '@/routes';
import { email } from '@/routes/password';
import { Card, CardHeader, CardTitle, CardDescription, CardContent } from '@/components/ui/card';
import AuthBackground from '@/components/AuthBackground.vue';
import { GalleryVerticalEnd } from "lucide-vue-next";

defineProps<{
    status?: string;
}>();
</script>

<template>

    <Head title="Forgot password" />
    <AuthBackground />

    <div class="relative z-10 min-h-screen flex items-center justify-center p-6">
        <Card class="w-full max-w-md shadow-2xl backdrop-blur-sm bg-background/95">
            <CardHeader class="space-y-2 text-center pb-6">
                <div class="flex justify-center mb-2">
                    <div class="bg-primary text-primary-foreground flex size-8 items-center justify-center rounded-md">
                        <GalleryVerticalEnd class="size-5" />
                    </div>
                </div>
                <CardTitle class="text-2xl font-bold">Forgot password</CardTitle>
                <CardDescription>Enter your email to receive a password reset link</CardDescription>
            </CardHeader>
            <CardContent>
                <div v-if="status" class="mb-4 text-center text-sm font-medium text-green-600">
                    {{ status }}
                </div>

                <div class="space-y-6">
                    <Form v-bind="email.form()" v-slot="{ errors, processing }">
                        <div class="grid gap-2">
                            <Label for="email">Email address</Label>
                            <Input id="email" type="email" name="email" autocomplete="off" autofocus
                                placeholder="email@example.com" />
                            <InputError :message="errors.email" />
                        </div>

                        <div class="my-6 flex items-center justify-start">
                            <Button class="w-full" :disabled="processing" data-test="email-password-reset-link-button">
                                <Spinner v-if="processing" />
                                Email password reset link
                            </Button>
                        </div>
                    </Form>

                    <div class="space-x-1 text-center text-sm text-muted-foreground">
                        <span>Or, return to</span>
                        <TextLink :href="login()">log in</TextLink>
                    </div>
                </div>
            </CardContent>
        </Card>
    </div>
</template>
