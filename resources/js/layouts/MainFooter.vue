<template>
    <footer class="library-footer">
        <div class="library-footer-inner">
            <div class="footer-grid">
                <div class="footer-brand">
                    <router-link v-if="hasLogo" to="/" class="footer-logo-link" :aria-label="appname || 'Beranda'">
                        <img src="/storage/images/logo/logo.png" :alt="appname" class="footer-logo" @error="hasLogo = false">
                    </router-link>
                    <strong class="footer-app-name">{{ appname }}</strong>
                    <span v-if="settings.public_slogan" class="footer-slogan">{{ settings.public_slogan }}</span>
                    <p v-if="settings.public_description">{{ settings.public_description }}</p>
                </div>
                <div class="footer-column">
                    <h2>Jelajahi</h2>
                    <router-link to="/">Beranda</router-link>
                    <router-link to="/koleksi-buku">Koleksi Buku</router-link>
                    <router-link :to="{ name: 'artikel', params: { idart: 'TU' } }">Tajuk Utama</router-link>
                    <router-link :to="{ name: 'artikel', params: { idart: 'WA' } }">Wawasan</router-link>
                    <router-link :to="{ name: 'artikel', params: { idart: 'RB' } }">Review Buku</router-link>
                    <router-link v-if="isAuthenticated && (additionalFeatures === 2 || additionalFeatures === 3)" to="/quiz">Quiz</router-link>
                    <router-link v-if="isAuthenticated && (additionalFeatures === 1 || additionalFeatures === 3)" to="/list-games">Permainan</router-link>
                </div>
                <div class="footer-column">
                    <h2>Informasi</h2>
                    <p v-if="profile.address" class="footer-address"><i class="bi bi-geo-alt" aria-hidden="true"></i><span>{{ profile.address }}</span></p>
                    <router-link v-if="isAuthenticated" to="/history-pinjaman">Riwayat Pinjaman</router-link>
                    <router-link v-if="isAuthenticated" to="/profile">Akun Saya</router-link>
                </div>
                <div v-if="socialLinks.length || contactLinks.length" class="footer-column">
                    <template v-if="socialLinks.length">
                        <h2>Media Sosial</h2>
                        <div class="footer-icon-list">
                            <a v-for="link in socialLinks" :key="link.label" :href="link.href" :aria-label="link.label" :title="link.label" target="_blank" rel="noopener noreferrer">
                                <i :class="link.icon" aria-hidden="true"></i>
                            </a>
                        </div>
                    </template>
                    <template v-if="contactLinks.length">
                        <h2 :class="{ 'contact-heading': socialLinks.length }">Kontak</h2>
                        <div class="footer-icon-list">
                            <a v-for="link in contactLinks" :key="link.label" :href="link.href" :aria-label="link.label" :title="link.label" :target="link.external ? '_blank' : null" :rel="link.external ? 'noopener noreferrer' : null">
                                <i :class="link.icon" aria-hidden="true"></i>
                            </a>
                        </div>
                    </template>
                </div>
            </div>
            <div class="footer-copyright">
                &copy; {{ new Date().getFullYear() }}
                <a href="https://pustakanusantara.id" target="_blank" rel="noopener noreferrer">Pustaka Nusantara</a>. All rights reserved.
            </div>
        </div>
    </footer>
</template>

<script>
export default {
    name: 'footerItems',
    props: {
        isAuthenticated: { type: Boolean, required: true },
        additionalFeatures: { type: Number, required: true },
        appname: { type: String, required: true },
        profile: { type: Object, required: true },
    },
    data() {
        return { hasLogo: true };
    },
    computed: {
        settings() {
            return this.profile.settings;
        },
        socialLinks() {
            return [
                { label: 'Instagram', icon: 'bi bi-instagram', href: this.settings.public_instagram },
                { label: 'Facebook', icon: 'bi bi-facebook', href: this.settings.public_facebook },
                { label: 'TikTok', icon: 'bi bi-tiktok', href: this.settings.public_tiktok },
                { label: 'YouTube', icon: 'bi bi-youtube', href: this.settings.public_youtube },
            ].filter((link) => /^https?:\/\//i.test(link.href || ''));
        },
        contactLinks() {
            const links = [];
            if (this.settings.public_email && /^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(this.settings.public_email)) {
                links.push({ label: 'Email', icon: 'bi bi-envelope', href: 'mailto:' + this.settings.public_email, external: false });
            }
            if (/^[1-9][0-9]{7,14}$/.test(this.settings.public_whatsapp || '')) {
                links.push({ label: 'WhatsApp', icon: 'bi bi-whatsapp', href: 'https://wa.me/' + this.settings.public_whatsapp, external: true });
            }
            return links;
        },
    },
};
</script>

<style scoped>
.library-footer {
    color: var(--member-ink, #202a27);
    background: var(--member-soft, #edf4ef);
    border-top: 1px solid var(--member-line, #e4e8e2);
}
.library-footer-inner {
    max-width: 1500px;
    margin: 0 auto;
    padding: 2.5rem clamp(1.25rem, 3vw, 3rem) 1.25rem;
}
.footer-grid {
    display: grid;
    grid-template-columns: minmax(200px, 1.6fr) repeat(3, minmax(120px, 1fr));
    gap: clamp(1.5rem, 3vw, 3rem);
}
.footer-logo-link {
    display: inline-block;
    max-width: 100%;
    color: inherit;
    text-decoration: none;
}
.footer-logo {
    display: block;
    width: auto;
    max-width: min(100%, 240px);
    max-height: 85px;
    object-fit: contain;
    object-position: left center;
}
.footer-app-name,
.footer-slogan {
    display: block;
}
.footer-app-name {
    margin-top: .9rem;
    font-size: 1rem;
    font-weight: 800;
}
.footer-slogan {
    margin-top: .2rem;
    color: var(--member-accent-dark, #174b3d);
    font-size: .8rem;
}
.footer-brand p {
    max-width: 330px;
    margin: 1rem 0 0;
    color: var(--member-muted, #64716c);
    line-height: 1.65;
    font-size: .88rem;
}
.footer-column {
    display: flex;
    min-width: 0;
    flex-direction: column;
    align-items: flex-start;
    gap: .55rem;
}
.footer-column h2 {
    margin: 0 0 .4rem;
    color: inherit;
    font-size: .9rem;
    font-weight: 800;
}
.footer-column > a,
.footer-address {
    margin: 0;
    color: var(--member-muted, #64716c);
    font-size: .84rem;
    line-height: 1.5;
    text-decoration: none;
}
.footer-column > a:hover,
.footer-copyright a:hover {
    color: var(--member-accent, #236b58);
    text-decoration: underline;
}
.footer-address {
    display: flex;
    gap: .5rem;
    overflow-wrap: anywhere;
}
.footer-column h2.contact-heading {
    margin-top: .9rem;
}
.footer-icon-list {
    display: flex;
    flex-wrap: wrap;
    gap: .5rem;
}
.footer-icon-list a {
    display: grid;
    width: 44px;
    height: 44px;
    place-items: center;
    color: var(--member-accent-dark, #174b3d);
    background: var(--member-surface, #fff);
    border: 1px solid var(--member-line, #dfe6df);
    border-radius: 4px;
    font-size: 1.1rem;
    text-decoration: none;
    transition: border-color .2s ease, transform .2s ease;
}
.footer-icon-list a:hover,
.footer-icon-list a:focus-visible {
    border-color: var(--member-accent, #236b58);
    transform: translateY(-2px);
}
.footer-copyright {
    margin-top: 2rem;
    padding-top: 1rem;
    border-top: 1px solid var(--member-line, #dfe6df);
    color: var(--member-muted, #64716c);
    font-size: .78rem;
}
.footer-copyright a {
    color: inherit;
    font-weight: 700;
}
@media (max-width: 900px) {
    .footer-grid {
        grid-template-columns: repeat(2, minmax(0, 1fr));
    }
}
@media (max-width: 575px) {
    .library-footer-inner {
        padding: 2rem 1rem 1.25rem;
    }
    .footer-brand {
        grid-column: 1 / -1;
    }
    .footer-grid {
        gap: 1.5rem 1rem;
    }
}
@media (prefers-reduced-motion: reduce) {
    .footer-icon-list a {
        transition: none;
    }
}
</style>
