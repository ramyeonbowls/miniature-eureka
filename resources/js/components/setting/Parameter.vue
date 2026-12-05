<template>
    <action-bar :data="menu" :menu-label="menu.menu_label"></action-bar>

    <section class="section">
        <div class="row">
            <div class="col-12">
                <div class="card">
                    <div class="card-header">
                        <h5 class="card-title">Pengaturan Aplikasi</h5>
                    </div>
                    <div class="card">
                        <div class="card-header">
                            <h5 class="card-title">Tampilan Perpustakaan</h5>
                            <p class="text-muted mb-0">Atur informasi yang ditampilkan kepada pengunjung. Kolom kontak dan media sosial boleh dikosongkan.</p>
                        </div>
                        <div class="card-body">
                            <form class="form" @submit.prevent="savePublicProfile">
                                <div class="row">
                                    <div class="col-md-6 mb-4">
                                        <label for="public-slogan" class="form-label">Slogan header</label>
                                        <input id="public-slogan" v-model="publicProfile.public_slogan" class="form-control" type="text" maxlength="120">
                                    </div>
                                    <div class="col-md-6 mb-4">
                                        <label for="public-description" class="form-label">Deskripsi singkat footer</label>
                                        <textarea id="public-description" v-model="publicProfile.public_description" class="form-control" rows="3" maxlength="255"></textarea>
                                        <small class="text-muted">Deskripsi ini juga digunakan untuk pratinjau saat tautan dibagikan.</small>
                                    </div>
                                    <div v-for="field in socialFields" :key="field.name" class="col-md-6 mb-4">
                                        <label :for="field.name" class="form-label">{{ field.label }}</label>
                                        <input :id="field.name" v-model="publicProfile[field.name]" class="form-control" type="url" maxlength="255" placeholder="https://...">
                                    </div>
                                    <div class="col-md-6 mb-4">
                                        <label for="public-email" class="form-label">Email layanan publik</label>
                                        <input id="public-email" v-model="publicProfile.public_email" class="form-control" type="email" maxlength="255" placeholder="perpustakaan@contoh.id">
                                    </div>
                                    <div class="col-md-6 mb-4">
                                        <label for="public-whatsapp" class="form-label">WhatsApp layanan publik</label>
                                        <input id="public-whatsapp" v-model="publicProfile.public_whatsapp" class="form-control" type="tel" inputmode="numeric" pattern="[1-9][0-9]{7,14}" maxlength="15" placeholder="628123456789">
                                        <small class="text-muted">Gunakan kode negara, tanpa tanda + atau spasi. Contoh: 628123456789.</small>
                                    </div>
                                </div>
                                <div class="d-flex justify-content-end">
                                    <button type="submit" class="btn btn-primary" :disabled="!publicProfileLoaded || savingPublicProfile">Simpan Tampilan Perpustakaan</button>
                                </div>
                            </form>
                        </div>
                    </div>
                    <div class="card-body">
                        <form class="form" @submit.prevent="handleUpdateParam">
                            <div class="row">
                                <div class="col-md-6 mb-4" v-for="(data, key) in parameters">
                                    <div class="form-group">
                                        <label for="name" class="form-label">{{ data.description }}</label>
                                        <template v-if="data.name=='reg_member'">
                                            <select class="form-control col-3" :name="data.name" :id="data.name" v-model="form.param[data.name]">
                                                <option value="1">Ya</option>
                                                <option value="0">Tidak</option>
                                            </select>
                                        </template>
                                        <template v-else-if="data.name=='app_reg_member'">
                                            <select class="form-control col-3" :name="data.name" :id="data.name" v-model="form.param[data.name]">
                                                <option value="1">Manual</option>
                                                <option value="0">Auto</option>
                                            </select>
                                        </template>
                                        <template v-else>
                                            <input type="number" :name="data.name" :id="data.name" class="form-control" :placeholder="data.description" v-model="form.param[data.name]"/>
                                        </template>
                                    </div>
                                </div>
                            </div>
                            <div class="col-md-12 mb-4">
                                <div class="form-group my-2 d-flex justify-content-end">
                                    <button type="submit" class="btn btn-primary">Simpan Perubahan</button>
                                </div>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    </section>
</template>

<script>

export default {

    data() {
        return {
            menu: {
                menu_label: '',
                menu_desc: '',
                permission: {
                    create: false,
                    read: false,
                    update: false,
                    delete: false,
                    print: false,
                    approve: false,
                },
            },

            parameters: [],
            publicProfile: {
                public_slogan: '',
                public_description: '',
                public_instagram: '',
                public_facebook: '',
                public_tiktok: '',
                public_youtube: '',
                public_email: '',
                public_whatsapp: '',
            },
            socialFields: [
                { name: 'public_instagram', label: 'Tautan Instagram' },
                { name: 'public_facebook', label: 'Tautan Facebook' },
                { name: 'public_tiktok', label: 'Tautan TikTok' },
                { name: 'public_youtube', label: 'Tautan YouTube' },
            ],
            savingPublicProfile: false,
            publicProfileLoaded: false,
            user: {},
            form: {
                param: {},
            },
            errors: {}
        }
    },

    mounted() {
        this.__MENU()
        this.getParameter()
        this.getPublicProfile()
    },

    methods: {
        getPublicProfile() {
            window.axios.get('/setting/public-profile')
            .then((response) => {
                this.publicProfile = response.data;
                this.publicProfileLoaded = true;
            })
            .catch((error) => {
                console.error(error);
                this.$swal({ icon: 'error', title: 'Kesalahan', text: 'Gagal memuat pengaturan tampilan perpustakaan.' });
            });
        },

        async savePublicProfile() {
            this.savingPublicProfile = true;
            try {
                const response = await window.axios.put('/setting/public-profile', this.publicProfile);
                this.$swal({ icon: 'success', title: 'Berhasil', text: response.data.message });
            } catch (error) {
                console.error(error);
                const errors = error.response && error.response.data && error.response.data.errors;
                const message = errors ? Object.values(errors).flat().join(' ') : 'Gagal menyimpan pengaturan. Silakan coba lagi.';
                this.$swal({ icon: 'error', title: 'Kesalahan', text: message });
            } finally {
                this.savingPublicProfile = false;
            }
        },

        __MENU() {
            let loader = this.$loading.show()
            window.axios
                .get('/web-access-log/' + this.$route.name)
                .then((response) => {
                    loader.hide()

                    this.menu.menu_label = response.data.menu_label
                    this.menu.menu_desc = response.data.menu_desc
                    this.menu.permission = response.data.permission
                })
                .catch((e) => {
                    loader.hide()

                    console.error(e)
                })
        },

        getParameter() {
            this.user = {}

            window.axios.get('/setting/appparam')
            .then((response) => {
                this.parameters = response.data

                Object.keys(this.parameters).forEach((key) => {
                    const val = this.parameters[key];
                    this.form.param[val.name] = val.value;
                });
            })
            .catch((e) => {
                console.error(e)
            })
        },

        async handleUpdateParam() {
            let loader = this.$loading.show()

            let form_data = new FormData()
            Object.keys(this.form.param).forEach(value => {
                form_data.append(value, this.form.param[value])
            })
            
            await axios.post('/setting/appparam', form_data)
            .then((response) => {
                loader.hide();
                this.$swal({
                    title: "Update Pengaturan",
                    text: response.data,
                    icon: response.status === 201 ? 'success' : 'error',
                    allowOutsideClick: false,
                    allowEscapeKey: false,
                    showCloseButton: false,
                    showCancelButton: false
                }).then((result) => {
                    location.reload(); 
                });
            })
            .catch(error => {
                loader.hide();
                console.error(error)

                this.$swal({
                    icon: 'error',
                    title: 'Kesalahan',
                    text: 'Terjadi kesalahan, silakan coba lagi nanti.',
                })
            });
        },
    },

    computed: {
        cPermitted() {
            return this.menu.permission.create
        },

        rPermitted() {
            return this.menu.permission.read
        },

        uPermitted() {
            return this.menu.permission.update
        },

        dPermitted() {
            return this.menu.permission.delete
        },

        pPermitted() {
            return this.menu.permission.print
        },

        aPermitted() {
            return this.menu.permission.approve
        },
    },
}
</script>