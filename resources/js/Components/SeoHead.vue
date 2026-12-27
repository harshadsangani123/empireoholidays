<template>
    <!-- head-key values must match the "inertia" attributes in partials/seo.blade.php -->
    <Head v-if="seo">
        <title head-key="title">{{ escapedTitle }}</title>
        <meta head-key="description" name="description" :content="seo.description" />
        <meta head-key="robots" name="robots" :content="seo.robots" />
        <link head-key="canonical" rel="canonical" :href="seo.canonical" />
        <meta head-key="og:type" property="og:type" content="website" />
        <meta head-key="og:site_name" property="og:site_name" content="Empireo Holidays" />
        <meta head-key="og:title" property="og:title" :content="seo.title" />
        <meta head-key="og:description" property="og:description" :content="seo.description" />
        <meta head-key="og:url" property="og:url" :content="seo.canonical" />
        <meta head-key="og:image" property="og:image" :content="seo.image" />
        <meta head-key="twitter:card" name="twitter:card" content="summary_large_image" />
        <meta head-key="twitter:title" name="twitter:title" :content="seo.title" />
        <meta head-key="twitter:description" name="twitter:description" :content="seo.description" />
        <meta head-key="twitter:image" name="twitter:image" :content="seo.image" />
        <component :is="'script'" v-if="seo.jsonLd" head-key="json-ld" type="application/ld+json">{{ jsonLd }}</component>
    </Head>
</template>

<script>
import { Head, usePage } from '@inertiajs/vue3';

export default {
    components: {
        Head,
    },
    computed: {
        seo() {
            return usePage().props.seo;
        },
        // Inertia inserts tag text as raw HTML, so escape it here.
        escapedTitle() {
            return this.seo.title.replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;');
        },
        jsonLd() {
            return JSON.stringify(this.seo.jsonLd).replace(/</g, '\\u003C').replace(/>/g, '\\u003E');
        },
    },
};
</script>
