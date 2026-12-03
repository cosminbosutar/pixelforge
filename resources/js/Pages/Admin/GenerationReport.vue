<script setup>
import { router } from '@inertiajs/vue3';

defineProps({ days: Array, users: Array, totals: Object });

function dollars(amount) {
    return `$${amount}`;
}
</script>

<template>
    <div class="app-shell">
        <header class="topbar">
            <div class="brand">✦ PIXELFORGE <span>ADMIN</span></div>
            <div class="account"><a href="/" class="text-button">← Studio</a><button class="text-button" @click="router.post('/logout')">Sign out ↗</button></div>
        </header>
        <main class="workspace report-page">
            <div class="eyebrow">OPERATIONS <span> / BILLING</span></div>
            <h1>Generation report</h1>
            <p class="report-description">Only completed, successful generations are charged. Amounts are exact US dollars, grouped by Pixelforge's UTC completion day. Failed generations are free.</p>

            <div class="report-summary">
                <div><span>Customer spend</span><strong>{{ dollars(totals.charged) }}</strong></div>
                <div><span>Provider cost</span><strong>{{ dollars(totals.provider) }}</strong></div>
                <div><span>Profit</span><strong>{{ dollars(totals.profit) }}</strong></div>
                <div><span>Successful images</span><strong>{{ totals.generations }}</strong></div>
            </div>

            <section class="report-section">
                <div class="eyebrow">01 / DAILY TOTALS</div>
                <h2>Spend by day</h2>
                <div class="report-table-wrap"><table class="report-table">
                    <thead><tr><th>UTC date</th><th>Images</th><th>Customer spend</th><th>Provider cost</th><th>Profit</th></tr></thead>
                    <tbody><tr v-for="day in days" :key="day.day"><td>{{ day.day }}</td><td>{{ day.generations }}</td><td>{{ dollars(day.charged) }}</td><td>{{ dollars(day.provider) }}</td><td>{{ dollars(day.profit) }}</td></tr></tbody>
                </table><p v-if="!days.length" class="report-empty">No completed generations yet.</p></div>
            </section>

            <section class="report-section">
                <div class="eyebrow">02 / USER BREAKDOWN</div>
                <h2>Spend by day and user</h2>
                <div class="report-table-wrap"><table class="report-table">
                    <thead><tr><th>UTC date</th><th>User</th><th>Images</th><th>Customer spend</th><th>Provider cost</th><th>Profit</th></tr></thead>
                    <tbody><tr v-for="row in users" :key="`${row.day}-${row.email}`"><td>{{ row.day }}</td><td><strong>{{ row.name }}</strong><small>{{ row.email }}</small></td><td>{{ row.generations }}</td><td>{{ dollars(row.charged) }}</td><td>{{ dollars(row.provider) }}</td><td>{{ dollars(row.profit) }}</td></tr></tbody>
                </table><p v-if="!users.length" class="report-empty">No completed generations yet.</p></div>
            </section>
        </main>
    </div>
</template>
