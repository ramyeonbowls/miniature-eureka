<template>
    <div class="page-heading member-auth member-auth-page">
            <div class="col-md-5 col-12 member-auth-column">
            <div id="auth-left" class="member-auth-card">
                    <router-link to="/" class="member-auth-home-link">
                        <i class="bi bi-arrow-left" aria-hidden="true"></i>
                        <span>Kembali ke beranda</span>
                    </router-link>
                    <h1 class="auth-title">Masuk</h1>
                <p class="auth-subtitle mb-4">Masuk dengan email yang di daftarkan</p>

                <form @submit.prevent="handleLogin">
                    <div class="form-group position-relative has-icon-left mb-4">
                        <input
                            type="text"
                            class="form-control form-control-md"
                            :class="{'is-invalid': errors.email}"
                            placeholder="Email"
                            v-model="email"
                        />
                        <div class="form-control-icon">
                            <i class="bi bi-envelope"></i>
                        </div>
                        <div v-if="errors.email" class="invalid-feedback">{{ errors.email[0] }}</div>
                    </div>
                    <div class="form-group position-relative has-icon-left mb-4">
                        <input
                            type="password"
                            class="form-control form-control-md"
                            :class="{'is-invalid': errors.password}"
                            placeholder="Kata Sandi"
                            v-model="password"
                        />
                        <div class="form-control-icon">
                            <i class="bi bi-shield-lock"></i>
                        </div>
                        <div v-if="errors.password" class="invalid-feedback">{{ errors.password[0] }}</div>
                    </div>
                    
                    <button type="submit" class="btn btn-primary btn-block btn-md shadow-md mt-3 member-auth-submit">Masuk</button>
                </form>
                <div class="col-12 mt-3">
                    <div class="text-center text-md fs-10 member-auth-links">
                        <p class="text-gray-600" v-if="register">
                            Belum punya akun?
                            <router-link :to="{ name: 'mregister' }" class="font-bold">Daftar</router-link>
                        </p>
						<p class="text-gray-600">
							<a class="font-bold" href="/password/reset">Lupa Kata Sandi?</a>
                        </p>
                    </div>
                </div>
            </div>
        </div>
    </div>
</template>

<script>
import '../../../css/member-auth.css';

export default {
    props: {
        register: {
            type: Boolean,
            required: true
        }
    },
    data() {
        return {
            email: '',
            password: '',
            errors: {},
            csrfToken: '',
        };
    },
    mounted() {
        this.csrfToken = document.head.querySelector('meta[name="csrf-token"]').content;
    },

    methods: {
        async handleLogin() {
            let loader = this.$loading.show()
            try {
                const response = await axios.post('/login', {
                    _token: this.csrfToken,
                    email: this.email,
                    password: this.password,
                    from: 'member'
                })
                loader.hide()
                window.location.href = response.data.redirect || '/'
            } catch (error) {
                loader.hide();
                if (error.response && error.response.status === 422) {
                    this.errors = error.response.data.errors || {}
                    this.password = ''
                } else if (error.response && error.response.status === 403) {
                    this.$swal({
                        title: "Gagal Masuk",
                        text: error.response.data.message,
                        icon: 'error',
                        allowOutsideClick: false,
                        allowEscapeKey: false,
                        showCloseButton: false,
                        showCancelButton: false
                    })

                    this.password = ''
                } else {
                    this.errors = 'Terjadi error, silahkan refresh halaman'
                    console.error('An unknown error occurred:', error)
                }
            }
        }
    }
};
</script>
