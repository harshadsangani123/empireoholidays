<template>
    <footer class="footer">
        <div class="footer-container">
            <div class="footer-content">
                <!-- Quick Links Section -->
                <div class="footer-section">
                    <h3>Quick Links</h3>
                    <div class="footer-links">
                        <Link href="/" class="footer-link">Home</Link>
                        <Link href="/about" class="footer-link">About Us</Link>
                        <Link href="/international" class="footer-link">International</Link>
                        <Link href="/domestic" class="footer-link">Domestic</Link>
                        <Link href="/contact" class="footer-link">Contact Us</Link>
                    </div>
                </div>
                
                <!-- About Us Section -->
                <div class="footer-section">
                    <h3>About Us</h3>
                    <div class="footer-links">
                        <Link href="/international" class="footer-link">International Packages</Link>
                        <Link href="/domestic" class="footer-link">Domestic Packages</Link>
                    </div>
                </div>
                
                <!-- Logo Section -->
                <div class="footer-section footer-logo-section">
                    <img :src="footerLogo" alt="Empireo Holidays" class="footer-logo" width="960" height="331" loading="lazy">
                </div>
                
                <!-- Tour Types Section -->
                <div class="footer-section">
                    <h3>Tour Types</h3>
                    <div class="footer-links">
                        <span class="footer-link">Couple Tour</span>
                        <span class="footer-link">Customize Tour</span>
                        <span class="footer-link">Family Tour</span>
                        <span class="footer-link">Summer Tour</span>
                    </div>
                </div>
                
                <!-- Contact Us Section -->
                <div class="footer-section">
                    <h3>Contact Us</h3>
                    <div class="footer-contact-item" v-if="footerContact.phone">
                        <span>📞</span>
                        <a :href="`tel:${footerContact.phone}`">{{ footerContact.phone }}</a>
                    </div>
                    <div class="footer-contact-item" v-if="footerContact.email">
                        <span>✉️</span>
                        <a :href="`mailto:${footerContact.email}`">{{ footerContact.email }}</a>
                    </div>
                    <div class="footer-contact-item" v-if="footerContact.whatsapp">
                        <span>💬</span>
                        <a :href="whatsappUrl" target="_blank">WhatsApp Us</a>
                    </div>

                    <!-- Social Icons -->
                    <div class="footer-social" v-if="hasSocialLinks">
                        <p class="footer-social-title">Follow Us</p>
                        <div class="footer-social-icons">
                            <a
                                v-if="socialLinks.facebook"
                                :href="socialLinks.facebook"
                                class="footer-social-icon footer-social-icon--facebook"
                                target="_blank"
                                rel="noopener"
                                aria-label="Follow us on Facebook"
                            >
                                <span>f</span>
                            </a>
                            <a
                                v-if="socialLinks.instagram"
                                :href="socialLinks.instagram"
                                class="footer-social-icon footer-social-icon--instagram"
                                target="_blank"
                                rel="noopener"
                                aria-label="Follow us on Instagram"
                            >
                                <img :src="instagramIcon" alt="Instagram" class="footer-social-image" width="28" height="28" loading="lazy" />
                            </a>
                            <a
                                v-if="socialLinks.linkedin"
                                :href="socialLinks.linkedin"
                                class="footer-social-icon footer-social-icon--linkedin"
                                target="_blank"
                                rel="noopener"
                                aria-label="Follow us on LinkedIn"
                            >
                                <span>in</span>
                            </a>
                        </div>
                    </div>
                </div>
            </div>
            
            <div class="footer-bottom">
                <div style="display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 16px;">
                    <p style="margin: 0;">© 2026 EmpireoHolidays. All rights reserved.</p>
                </div>
            </div>
        </div>
    </footer>
</template>

<script>
import { Link, usePage } from '@inertiajs/vue3';
import instagramIcon from '../../images/icon-instagram.svg';
import footerLogo from '../../images/empireo-footer-logo.webp';

export default {
    components: {
        Link,
    },
    data() {
        return {
            instagramIcon,
            footerLogo,
        };
    },
    computed: {
        footerContact() {
            return usePage().props.footerContact || {};
        },
        whatsappUrl() {
            const message = encodeURIComponent("Hi, I'm interested in your travel packages.");
            return `https://wa.me/${this.footerContact.whatsapp}?text=${message}`;
        },
        socialLinks() {
            return this.footerContact.social || {};
        },
        hasSocialLinks() {
            return Object.values(this.socialLinks).some(Boolean);
        },
    },
};
</script>

