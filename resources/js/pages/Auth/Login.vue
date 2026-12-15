<script setup lang="ts">
import BrandLogo from '@/components/layout/BrandLogo.vue';
import { initializeTheme } from '@/composables/useAppearance';
import { Head, useForm } from '@inertiajs/vue3';
import { Eye, EyeOff, LoaderCircle, Lock, User } from 'lucide-vue-next';
import { onMounted, ref } from 'vue';

const form = useForm({ username: '', password: '', remember: false });
const showPassword = ref(false);

onMounted(initializeTheme);

const submit = () => form.post('/login', { onFinish: () => form.reset('password') });
</script>

<template>
    <Head title="Login" />

    <div class="flex min-h-screen items-center justify-center bg-white p-4 dark:bg-slate-950">
        <div class="w-full max-w-4xl overflow-hidden rounded-2xl bg-white border border-slate-200 shadow-card dark:border-slate-800 dark:bg-slate-900">
            <div class="h-2 bg-gradient-to-r from-emerald-600 via-lime-500 to-yellow-400" />
            <div class="flex min-h-[30rem] flex-col md:flex-row">
                <div
                    class="relative flex min-h-56 flex-1 flex-col items-center justify-center bg-cover bg-center px-6 py-10 text-center text-white"
                    style="background-image: url('/lemongrass-bg.jpg')"
                >
                    <div class="absolute inset-0 bg-black/65" />
                    <div class="relative">
                        <BrandLogo class="mx-auto h-44 w-44 ring-4 ring-white/20 sm:h-52 sm:w-52" />
                        <p class="mt-5 text-sm text-white">Good Food • Great Company • All You Can Eat</p>
                    </div>
                </div>

                <div class="flex flex-1 flex-col justify-center px-8 py-10 text-slate-900 dark:text-slate-100 sm:px-12">
                    <h1 class="text-center text-xl font-bold leading-snug text-forest dark:text-emerald-300">
                        Inventory Management System<br />
                        <span class="font-semibold text-emerald-800 dark:text-emerald-200">Lemongrass Buffet</span>
                    </h1>

                    <form class="mt-10 space-y-5" novalidate @submit.prevent="submit">
                        <div>
                            <label for="username" class="mb-1.5 block text-sm font-medium text-slate-700 dark:text-slate-300">Username</label>
                            <div class="relative">
                                <User class="pointer-events-none absolute left-3 top-1/2 h-5 w-5 -translate-y-1/2 text-slate-500" aria-hidden="true" />
                                <input
                                    id="username"
                                    v-model="form.username"
                                    type="text"
                                    required
                                    autofocus
                                    autocomplete="username"
                                    placeholder="Enter your username"
                                    :aria-invalid="!!form.errors.username"
                                    :aria-describedby="form.errors.username ? 'username-error' : undefined"
                                    class="field pl-11"
                                />
                            </div>
                            <p v-if="form.errors.username" id="username-error" class="mt-1.5 text-sm text-red-700 dark:text-red-300" role="alert">{{ form.errors.username }}</p>
                        </div>

                        <div>
                            <label for="password" class="mb-1.5 block text-sm font-medium text-slate-700 dark:text-slate-300">Password</label>
                            <div class="relative">
                                <Lock class="pointer-events-none absolute left-3 top-1/2 h-5 w-5 -translate-y-1/2 text-slate-500" aria-hidden="true" />
                                <input
                                    id="password"
                                    v-model="form.password"
                                    :type="showPassword ? 'text' : 'password'"
                                    required
                                    autocomplete="current-password"
                                    placeholder="Enter your password"
                                    :aria-invalid="!!form.errors.password"
                                    :aria-describedby="form.errors.password ? 'password-error' : undefined"
                                    class="field pl-11 pr-11"
                                />
                                <button
                                    type="button"
                                    class="absolute right-2 top-1/2 grid h-8 w-8 -translate-y-1/2 place-items-center rounded-md text-slate-500 hover:bg-slate-100 hover:text-slate-700 dark:hover:bg-slate-800 dark:hover:text-slate-200"
                                    :aria-label="showPassword ? 'Hide password' : 'Show password'"
                                    :aria-pressed="showPassword"
                                    @click="showPassword = !showPassword"
                                >
                                    <component :is="showPassword ? EyeOff : Eye" class="h-5 w-5" aria-hidden="true" />
                                </button>
                            </div>
                            <p v-if="form.errors.password" id="password-error" class="mt-1.5 text-sm text-red-700 dark:text-red-300" role="alert">{{ form.errors.password }}</p>
                        </div>

                        <button
                            type="submit"
                            :disabled="form.processing"
                            class="btn btn-primary mx-auto !flex h-11 w-full text-base sm:w-56"
                        >
                            <LoaderCircle v-if="form.processing" class="h-4 w-4 animate-spin" aria-hidden="true" />
                            Login
                        </button>
                    </form>
                </div>
            </div>
        </div>
    </div>
</template>
