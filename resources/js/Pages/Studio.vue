<script setup>
import { computed, onMounted, onUnmounted, ref } from 'vue';
import { router, useForm } from '@inertiajs/vue3';

const props = defineProps({ pricing: Object, generations: Array, user: Object });
const form = useForm({ prompt: '', size: '1024x1024', quality: 'medium', reference_images: [] });
const imageInput = ref('');
const pricing = props.pricing;
const estimate = computed(() => {
    const tokens = pricing.tokens;
    const rates = pricing.rates;
    const counts = {
        input_text_tokens: Math.ceil([...form.prompt].length / tokens.characters_per_text_token),
        input_image_tokens: form.reference_images.length * tokens.per_reference_image,
        output_tokens: tokens.output[form.quality][form.size],
        reasoning_tokens: Math.floor((tokens.reasoning[form.quality].min + tokens.reasoning[form.quality].max) / 2),
    };
    // UI-only preview. The server performs billing with exact integer arithmetic.
    const cost = Object.keys(counts).reduce((total, type) => total + counts[type] * Number(rates[type]) / 1000000, 0);
    return (cost * 1.25).toFixed(4);
});
const active = computed(() => props.generations.some((item) => ['queued', 'processing'].includes(item.status)));
let timer;
onMounted(() => { timer = setInterval(() => { if (active.value) router.reload({ only: ['generations'], preserveScroll: true }); }, 5000); });
onUnmounted(() => clearInterval(timer));

function addImage() {
    const url = imageInput.value.trim();
    if (url && /^https?:\/\//i.test(url) && form.reference_images.length < 4) {
        form.reference_images.push(url);
        imageInput.value = '';
    }
}
function submit() {
    form.post('/generations', { onSuccess: () => form.reset() });
}
function money(value) { return value === null ? '—' : '$' + Number(value).toFixed(4); }
</script>

<template>
    <div class="app-shell">
        <header class="topbar"><div class="brand">✦ PIXELFORGE <span>STUDIO</span></div><div class="account"><a v-if="user.is_admin" href="/admin/reports" class="text-button">Admin report</a><span>{{ user.email }}</span><button class="text-button" @click="router.post('/logout')">Sign out ↗</button></div></header>
        <main class="workspace">
            <section class="intro"><div class="eyebrow">THE CREATIVE WORKSPACE <span> / 01</span></div><h1>Imagine it.<br /><em>Make it real.</em></h1><p>From a few words to a one-of-a-kind image. Create, explore, repeat.</p></section>
            <div class="columns">
                <section class="panel composer"><div class="panel-heading"><span class="panel-icon">✦</span><div><h2>Create an image</h2><p>Describe what you want to see</p></div></div>
                    <form @submit.prevent="submit">
                        <label>Your prompt <span class="muted">{{ form.prompt.length }}/4000</span><textarea v-model="form.prompt" placeholder="A quiet greenhouse at golden hour, soft light falling on the leaves..." maxlength="4000" required rows="6"></textarea></label>
                        <div class="two-fields"><label>Image size<select v-model="form.size"><option value="1024x1024">Square · 1024 × 1024</option><option value="1536x1024">Landscape · 1536 × 1024</option><option value="1024x1536">Portrait · 1024 × 1536</option></select></label><label>Quality<select v-model="form.quality"><option value="low">Low</option><option value="medium">Medium</option><option value="high">High</option></select></label></div>
                        <label>Reference images <span class="muted">Optional · up to 4 URLs</span><div class="inline-input"><input v-model="imageInput" type="url" placeholder="https://example.com/image.png" :disabled="form.reference_images.length >= 4" /><button type="button" @click="addImage">Add</button></div></label>
                        <div v-for="(url, index) in form.reference_images" :key="url" class="url-chip"><span>{{ url }}</span><button type="button" @click="form.reference_images.splice(index, 1)">×</button></div>
                        <p v-if="Object.keys(form.errors).length" class="error">{{ Object.values(form.errors)[0] }}</p>
                        <div class="price-box"><div><strong>Estimated price</strong><small>Actual cost varies with text and reasoning tokens. Includes 25% markup.</small></div><div class="price">${{ estimate }}</div></div>
                        <button class="primary" :disabled="form.processing">{{ form.processing ? 'Adding to queue…' : 'Generate image' }} <span>↗</span></button>
                    </form>
                </section>
                <section class="history"><div class="history-heading"><div><div class="eyebrow">YOUR GALLERY <span> / 02</span></div><h2>Recent creations</h2></div><span class="count">{{ generations.length }} images</span></div>
                    <div v-if="!generations.length" class="empty"><div class="empty-symbol">✳</div><h3>A blank canvas awaits.</h3><p>Your creations will appear here once you generate an image.</p></div>
                    <div v-else class="gallery">
                        <article v-for="item in generations" :key="item.id" class="generation">
                            <div class="image-frame">
                                <a v-if="item.image_url" class="image-link" :href="item.image_url" target="_blank" rel="noopener noreferrer" :aria-label="`Open full image: ${item.prompt}`" title="Open full image in a new tab"><img :src="item.image_url" :alt="item.prompt" /></a>
                                <div v-else class="placeholder"><span>{{ item.status === 'failed' ? '×' : '✦' }}</span><small>{{ item.status === 'failed' ? 'No image generated' : 'Making your image' }}</small></div>
                            </div>
                            <div class="generation-info">
                                <div class="status-row"><span class="status" :class="item.status">● {{ item.status }}</span><small>{{ new Date(item.created_at).toLocaleDateString() }}</small></div>
                                <details class="prompt-details">
                                    <summary>{{ item.prompt }}</summary>
                                    <p>{{ item.size }} · {{ item.quality }}</p>
                                    <p v-if="item.error" class="error">{{ item.error }}</p>
                                </details>
                                <div class="cost-row"><span>Estimate <strong>{{ money(item.estimated) }}</strong></span><span>Actual <strong>{{ money(item.actual) }}</strong></span></div>
                            </div>
                        </article>
                    </div>
                </section>
            </div>
        </main>
    </div>
</template>
