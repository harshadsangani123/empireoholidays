<template>
    <div class="package-card">
        <Link :href="detailUrl" class="package-card-link">
            <img :src="packageData.image" :alt="packageData.name" class="package-card-image" width="800" height="600" :loading="eager ? 'eager' : 'lazy'" />
            <div class="package-card-content">
                <component :is="headingTag" class="package-card-title">{{ packageData.name }}</component>
                <p class="package-card-description">{{ packageData.description }}</p>
                <!-- Duration display commented out - not showing to users currently -->
                <!-- <div v-if="packageData.duration" class="package-card-duration">
                    <span>{{ packageData.duration }}</span>
                </div> -->
            </div>
        </Link>
        <Link :href="inquiryUrl" class="package-card-button" @click.stop>
            Inquiry Now
        </Link>
    </div>
</template>

<script>
import { Link } from '@inertiajs/vue3';

export default {
    components: {
        Link,
    },
    props: {
        package: {
            type: Object,
            required: true,
        },
        type: {
            type: String,
            default: null,
        },
        headingTag: {
            type: String,
            default: 'h3',
        },
        // True for cards visible on the first screen
        eager: {
            type: Boolean,
            default: false,
        },
    },
    computed: {
        packageData() {
            return this.package;
        },
        packageType() {
            if (this.type) {
                return this.type;
            }
            // Try to determine from package data
            if (this.packageData.country && this.packageData.country !== 'Multiple Countries') {
                return 'international';
            }
            if (this.packageData.state) {
                return 'domestic';
            }
            return 'international'; // default
        },
        detailUrl() {
            return `/package/${this.packageType}/${this.packageData.id}`;
        },
        inquiryUrl() {
            return `/package/${this.packageType}/${this.packageData.id}/inquiry`;
        },
    },
};
</script>

