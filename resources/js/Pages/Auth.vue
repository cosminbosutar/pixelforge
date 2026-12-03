<script setup>
import { ref } from 'vue';
import { useForm } from '@inertiajs/vue3';

const registering = ref(false);
const form = useForm({ name: '', email: '', password: '', password_confirmation: '' });
function submit() {
    form.post(registering.value ? '/register' : '/login', { onFinish: () => form.reset('password', 'password_confirmation') });
}
</script>

<template>
    <main class="auth-shell">
        <section class="auth-card">
            <div class="brand">✦ PIXELFORGE <span>STUDIO</span></div>
            <h1>{{ registering ? 'Make something new.' : 'Welcome back.' }}</h1>
            <p>Generate images with transparent, token-based pricing.</p>
            <form @submit.prevent="submit">
                <label v-if="registering">Name<input v-model="form.name" required autocomplete="name" /></label>
                <label>Email<input v-model="form.email" type="email" required autocomplete="email" /></label>
                <label>Password<input v-model="form.password" type="password" required :autocomplete="registering ? 'new-password' : 'current-password'" /></label>
                <label v-if="registering">Confirm password<input v-model="form.password_confirmation" type="password" required autocomplete="new-password" /></label>
                <p v-if="Object.keys(form.errors).length" class="error">{{ Object.values(form.errors)[0] }}</p>
                <button class="primary" :disabled="form.processing">{{ registering ? 'Create account' : 'Sign in' }} <span>↗</span></button>
            </form>
            <button class="text-button" @click="registering = !registering; form.clearErrors()">{{ registering ? 'Already have an account? Sign in' : 'New here? Create an account' }}</button>
        </section>
        <aside class="auth-art"><div class="art-circle"></div><div class="art-copy">YOUR NEXT IDEA<br /><em>STARTS HERE.</em></div></aside>
    </main>
</template>
