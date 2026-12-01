<template>
    <action-bar :data="menu" :menu-label="menu.menu_label"></action-bar>

    <section class="section">
        <div class="row">
            <div class="col-12">
                <div class="alert alert-danger fade show" role="alert" v-if="change_request =='Y'">
                    Perubahan data sedang diajukan. Perubahan berikutnya akan memperbarui pengajuan tersebut.
                </div>
                <div class="card">
                    <div class="card-body">
                        <div class="d-flex justify-content-center align-items-center flex-column">
                            <div class="avatar avatar-2xl">
                                <img :src="'/storage/images/logo/logo_small.png?' + Math.floor(Math.random() * (999 - 100 + 1)) + 100" />
                            </div>

                            <h3 class="mt-3">{{ user.name }}</h3>
                            <p class="text-small">{{ user.email }}</p>

                            <div class="user-dropdown d-flex align-items-center dropend">
                                <button type="button" class="btn btn-success me-2" data-bs-toggle="modal" data-bs-target="#QrCodeModal">
                                    QR Code Perpustakaan Online
                                </button>
								<button type="button" class="btn btn-warning me-2" data-bs-toggle="modal" data-bs-target="#QrCodeModalOfflineServer">
									QR Code Perpustakaan Offline
								</button>
                                <button type="button" class="btn btn-primary me-2" data-bs-toggle="modal" data-bs-target="#QrCodeModalOffline">
                                    QR Code Pengunjung Fisik
                                </button>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            <div class="col-12">
                <div class="card">
                    <div class="card-header">
                        <h5 class="card-title">Logo</h5>
                    </div>
                    <div class="card-body">
                        <div class="row">
                            <div class="col-md-6 mb-4">
                                <label for="name" class="form-label">Logo Besar</label>
                                <br>
                                <div v-if="form.field.logo.big" class="mb-2">
                                    <img :src="form.field.logo.big + '?'+ Math.floor(Math.random() * (999 - 100 + 1)) + 100" height="100px" />
                                    <br>
                                    <button type="button" class="btn btn-sm btn-danger mt-2" @click="handleDeleteLogo('big')">Hapus Logo Besar</button>
                                </div>
                                <div v-else class="mb-2">
                                    <div class="avatar avatar-lg" style="width: 100px; height: 100px;">
                                        <span>{{ getInitials }}</span>
                                    </div>
                                </div>
                                <div class="form-group mt-2">
                                    <input type="file" class="logo-big" />
                                </div>
                            </div>
                            <div class="col-md-6 mb-4">
                                <label for="name" class="form-label">Logo Kecil</label>
                                <br>
                                <div v-if="form.field.logo.small" class="mb-2">
                                    <img :src="form.field.logo.small + '?'+ Math.floor(Math.random() * (999 - 100 + 1)) + 100" height="100px" />
                                    <br>
                                    <button type="button" class="btn btn-sm btn-danger mt-2" @click="handleDeleteLogo('small')">Hapus Logo Kecil</button>
                                </div>
                                <div v-else class="mb-2">
                                    <div class="avatar avatar-lg" style="width: 100px; height: 100px;">
                                        <span>{{ getInitials }}</span>
                                    </div>
                                </div>
                                <div class="form-group mt-2">
                                    <input type="file" class="logo-small" />
                                </div>
                            </div>
                        </div>
                        <div class="d-flex justify-content-end">
                            <button
                                type="button"
                                class="btn btn-primary"
                                :disabled="!form.field.logo.newsmall && !form.field.logo.newbig"
                                @click="handleUpdateLogo"
                            >Simpan Logo</button>
                        </div>
                    </div>
                </div>
            </div>
            <div class="col-12">
                <div class="card">
                    <div class="card-header">
                        <h5 class="card-title">Profil Perpustakaan</h5>
                    </div>
                    <div class="card-body">
                        <form class="form" @submit.prevent="handleUpdateProfile">
                            <div class="row">
                                <div class="col-md-6 mb-4">
                                    <div class="form-group">
                                        <label for="name" class="form-label">Nama Aplikasi</label>
                                        <input type="text" name="name" id="name" class="form-control" v-model="form.field.info.application_name" placeholder="Nama Aplikasi" />
                                    </div>
                                    <div class="form-group">
                                        <label for="name" class="form-label">Kabupaten/Kota</label>
                                        <input type="text" name="name" id="name" class="form-control" v-model="form.field.info.kabupaten_name" placeholder="Kabupaten/Kota" disabled/>
                                    </div>
                                    <div class="form-group">
                                        <label for="phone" class="form-label">Nama Penandatangan MOU <small class="text-danger">*</small></label>
                                        <input type="text" name="phone" id="phone" class="form-control" v-model="form.field.info.mou_sign_name" placeholder="Nama Penandatangan MOU"/>
                                    </div>
                                    <div class="form-group">
                                        <label for="phone" class="form-label">Nama Penanggung Jawab <small class="text-danger">*</small></label>
                                        <input type="text" name="phone" id="phone" class="form-control" v-model="form.field.info.pers_responsible" placeholder="Nama Penanggung Jawab"/>
                                    </div>
                                    <div class="form-group">
                                        <label for="phone" class="form-label">Nama Pengelola (Admin) <small class="text-danger">*</small></label>
                                        <input type="text" name="phone" id="phone" class="form-control" v-model="form.field.info.administrator_name" placeholder="Nama Pengelola" />
                                    </div>
                                    <div class="form-group">
                                        <label for="client-email" class="form-label">E-Mail</label>
                                        <input type="email" name="email" id="client-email" class="form-control" :class="{'is-invalid': errors.email}" v-model="form.field.info.email" placeholder="E-Mail" />
                                        <div v-if="errors.email" class="invalid-feedback">{{ errors.email[0] }}</div>
                                    </div>
                                    <div class="form-group">
                                        <label for="password-column">Kata Sandi</label>
                                        <div class="form-group position-relative has-icon-left mb-4">
                                            <input type="password" class="form-control form-control-md" :class="{'is-invalid': errors.password}" placeholder="Kata Sandi" v-model="form.field.info.password"/>
                                            <div class="form-control-icon">
                                                <i class="bi bi-shield-lock"></i>
                                            </div>
                                            <p class="text-subtitle text-muted">Isi jika ingin ubah kata sandi</p>
                                            <div v-if="errors.password" class="invalid-feedback">{{ errors.password[0] }}</div>
                                        </div>
                                    </div>
                                </div>
                                <div class="col-md-6 mb-4">
                                    <div class="form-group">
                                        <label for="name" class="form-label">Alamat</label>
                                        <input type="text" name="name" id="name" class="form-control" v-model="form.field.info.address" placeholder="Alamat" />
                                    </div>
                                    <div class="form-group">
                                        <label for="phone" class="form-label">NPWP</label>
                                        <input type="text" name="phone" id="phone" class="form-control" v-model="form.field.info.npwp" placeholder="NPWP" />
                                    </div>
                                    <div class="form-group">
                                        <label for="phone" class="form-label">Jabatan Penandatangan MOU <small class="text-danger">*</small></label>
                                        <input type="text" name="phone" id="phone" class="form-control" v-model="form.field.info.pos_sign_name" placeholder="Jabatan Penandatangan MOU"/>
                                    </div>
                                    <div class="form-group">
                                        <label for="phone" class="form-label">Jabatan Penanggung Jawab <small class="text-danger">*</small></label>
                                        <input type="text" name="phone" id="phone" class="form-control" v-model="form.field.info.pos_pers_responsible" placeholder="Jabatan Penanggung Jawab"/>
                                    </div>
                                    <div class="form-group">
                                        <label for="phone" class="form-label">Nomor HP/WA (Admin) <small class="text-danger">*</small></label>
                                        <input type="text" name="phone" id="phone" class="form-control" v-model="form.field.info.administrator_phone" placeholder="Nomor HP/WA" />
                                    </div>
                                    <div class="form-group">
                                        <label for="password-confirm-column">Ulangi Kata Sandi</label>
                                        <div class="form-group position-relative has-icon-left mb-4">
                                            <input type="password" class="form-control form-control-md" :class="{'is-invalid': errors.passwordConfirm}" placeholder="Ulangi Kata Sandi" v-model="form.field.info.passwordConfirm"/>
                                            <div class="form-control-icon">
                                                <i class="bi bi-shield-lock"></i>
                                            </div>
                                            <div v-if="errors.passwordConfirm" class="invalid-feedback">{{ errors.passwordConfirm[0] }}</div>
                                        </div>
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

    <!-- Modal for QRcode Preview -->
    <div class="modal fade text-left" id="QrCodeModal" tabindex="-1" role="dialog" aria-labelledby="QrCodeModalLabel" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered modal-dialog-scrollable modal-full" role="document">
            <div class="modal-content">
                <div class="modal-header">
                    <h4 class="modal-title" id="myModalLabel20">QR Code Pengunjung</h4>
                </div>
                <div class="modal-body" id="modalBodyContent">
                    <div class="qr-code-body">
                        <div class="container-offline">
                            <div class="texth">
                                {{ form.field.info.application_name }}
                                <br>Scan untuk mengunjungi aplikasi
                            </div>
                            <div class="qr-code">
                                <img src="/storage/images/logo/qrcode.png" style="max-width: 200px; max-height: 200px;"/>
                            </div>
                            <div class="textb">
                                {{ form.field.info.instansi_name }}
                                <br>{{ form.field.info.app_url }}
                            </div>
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-primary ms-1" @click="printModalContent()">
                        <i class="bx bx-check d-block d-sm-none"></i>
                        <span class="d-none d-sm-block">Cetak</span>
                    </button>
                    <button type="button" class="btn btn-light-secondary" data-bs-dismiss="modal">
                        <i class="bx bx-x d-block d-sm-none"></i>
                        <span class="d-none d-sm-block">Tutup</span>
                    </button>
                </div>
            </div>
        </div>
    </div>
    <!-- Modal for QRcode Preview -->

    <!-- Modal for QRcode Preview Offline -->
    <div class="modal fade text-left" id="QrCodeModalOffline" tabindex="-1" role="dialog" aria-labelledby="QrCodeModalOfflineLabel" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered modal-dialog-scrollable modal-full" role="document">
            <div class="modal-content">
                <div class="modal-header">
                    <h4 class="modal-title" id="myModalLabel20">QR Code Pengunjung Offline</h4>
                </div>
                <div class="modal-body" id="modalBodyContent">
                    <div class="qr-code-body">
                        <div class="container-offline">
                            <div class="texth">
                                {{ form.field.info.application_name }}
                                <br>Scan untuk kunjungan di lokasi
                            </div>
                            <div class="qr-code">
                                <img src="/storage/images/logo/qrcode_offline.png" style="max-width: 200px; max-height: 200px;"/>
                            </div>
                            <div class="textb">
                                {{ form.field.info.instansi_name }}
                                <br>{{ form.field.info.app_url }}/offline-visitor
                            </div>
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-primary ms-1" @click="printModalContent()">
                        <i class="bx bx-check d-block d-sm-none"></i>
                        <span class="d-none d-sm-block">Cetak</span>
                    </button>
                    <button type="button" class="btn btn-light-secondary" data-bs-dismiss="modal">
                        <i class="bx bx-x d-block d-sm-none"></i>
                        <span class="d-none d-sm-block">Tutup</span>
                    </button>
                </div>
            </div>
        </div>
    </div>
    <!-- Modal for QRcode Preview Offline -->

    <!-- Modal for QRcode Preview Offline Server -->
    <div class="modal fade text-left" id="QrCodeModalOfflineServer" tabindex="-1" role="dialog" aria-labelledby="QrCodeModalOfflineServerLabel" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered modal-dialog-scrollable modal-full" role="document">
            <div class="modal-content">
                <div class="modal-header">
                    <h4 class="modal-title" id="myModalLabel20">QR Code Perpustakaan Offline</h4>
                </div>
                <div class="modal-body" id="modalBodyContent">
                    <div class="qr-code-body">
                        <div class="container-offline">
                            <div class="texth">
                                {{ form.field.info.application_name }}
                                <br>Scan untuk mengunjungi aplikasi secara offline
                            </div>
                            <div class="qr-code">
                                <img src="/storage/images/logo/qrcode_apps_offline.png" style="max-width: 200px; max-height: 200px;"/>
                            </div>
                            <div class="textb">
                                {{ form.field.info.instansi_name }}
                                <br>{{ form.field.info.app_url_offline }}
                            </div>
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-primary ms-1" @click="printModalContent()">
                        <i class="bx bx-check d-block d-sm-none"></i>
                        <span class="d-none d-sm-block">Cetak</span>
                    </button>
                    <button type="button" class="btn btn-light-secondary" data-bs-dismiss="modal">
                        <i class="bx bx-x d-block d-sm-none"></i>
                        <span class="d-none d-sm-block">Tutup</span>
                    </button>
                </div>
            </div>
        </div>
    </div>
    <!-- Modal for QRcode Preview Offline Server -->

    <div id="printableArea" style="display: none;">
        <div id="printableContent"></div>
    </div>
</template>

<script>
import * as FilePond from 'filepond'
import 'filepond/dist/filepond.min.css'
import FilePondPluginFileValidateType from 'filepond-plugin-file-validate-type';
import FilePondPluginImagePreview from 'filepond-plugin-image-preview';
import 'filepond-plugin-image-preview/dist/filepond-plugin-image-preview.css';
import FilePondPluginImageValidateSize from 'filepond-plugin-image-validate-size';

FilePond.registerPlugin(FilePondPluginFileValidateType);
FilePond.registerPlugin(FilePondPluginImagePreview);
FilePond.registerPlugin(FilePondPluginImageValidateSize);

export default {
    data() {
        return {
            menu: {
                menu_label: 'Profil',
                menu_desc: 'Profil Perpustakaan',
                permission: {
                    create: false,
                    read: false,
                    update: false,
                    delete: false,
                    print: false,
                    approve: false,
                },
            },

            user: {},
            change_request: 'N',
            form:{
                field:{
                    logo:{
                        small: null,
                        big: null,
                        newsmall: '',
                        newbig: ''
                    },
                    info: {}
                }
            },
            errors: {}
        }
    },

    mounted() {
        // this.__MENU()
        this.userinfo()
        this.getProfile()
        this.getChangeRequest()

        try {
            const pondBig = FilePond.create(document.querySelector('.logo-big'), {
                credits: null,
                allowImagePreview: true,
                allowMultiple: false,
                allowFileEncode: false,
                required: false,
                storeAsFile: true,
                acceptedFileTypes: ['image/png', 'image/webp'],
                allowImageValidateSize: true,
                imageValidateSizeMaxWidth: 1500,
                imageValidateSizeMaxHeight: 510,
                onerror: (error) => {
                    pondBig.removeFiles();

                    this.$swal({
                        icon: 'error',
                        title: 'Gambar Tidak Valid',
                        text: 'Gambar melebihi ukuran maksimal 1500x510 piksel.'
                    });
                },
                onupdatefiles: (fileItems) => {
                    if (fileItems.length > 0) {
                        this.form.field.logo.newbig = fileItems[0].file; // Assign the valid file
                        this.$forceUpdate();
                    }
                }
            })

            const pondSmall = FilePond.create(document.querySelector('.logo-small'), {
                credits: null,
                allowImagePreview: true,
                allowMultiple: false,
                allowFileEncode: false,
                required: false,
                storeAsFile: true,
                acceptedFileTypes: ['image/png', 'image/webp'],
                allowImageValidateSize: true,
                imageValidateSizeMaxWidth: 510,
                imageValidateSizeMaxHeight: 510,
                onerror: (error) => {
                    pondSmall.removeFiles();

                    this.$swal({
                        icon: 'error',
                        title: 'Gambar Tidak Valid',
                        text: 'Gambar melebihi ukuran maksimal 510x510 piksel.'
                    });
                },
                onupdatefiles: (fileItems) => {
                    if (fileItems.length > 0) {
                        this.form.field.logo.newsmall = fileItems[0].file;
                        this.$forceUpdate();
                    }
                }
            })
        } catch (error) {
            console.error('FilePond initialization error:', error);
        }
    },

    methods: {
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

        userinfo() {
            this.user = {}

            window.axios
                .get('/userinfo')
                .then((response) => {
                    this.user = response.data
                })
                .catch((e) => {
                    console.error(e)
                })
        },

        getProfile() {
            let loader = this.$loading.show();
            window.axios
                .get('/setting/profile')
                .then((response) => {
                    loader.hide();
                    this.form.field.info = response.data;
                    
                    // Set logo based on file existence from backend
                    if (response.data.hasLogoBig) {
                        this.form.field.logo.big = '/storage/images/logo/logo.png';
                    } else {
                        this.form.field.logo.big = null;
                    }
                    
                    if (response.data.hasLogoSmall) {
                        this.form.field.logo.small = '/storage/images/logo/logo_small.png';
                    } else {
                        this.form.field.logo.small = null;
                    }
                })
                .catch((e) => {
                    loader.hide();
                    console.error(e)
                })
        },

        async handleUpdateProfile() {
            this.errors = {};
            if(this.form.field.info.password!=''){
                if (this.form.field.info.password !== this.form.field.info.passwordConfirm) {
                    this.errors.passwordConfirm = ['Kata sandi tidak sesuai!'];
                    return;
                }
            }

            let form_data = new FormData();
            Object.keys(this.form.field.info).forEach(value => {
                form_data.append(value, this.form.field.info[value]);
            });

            let loader = this.$loading.show();
            await window.axios.post('/setting/profile', form_data)
            .then((response) => {
                loader.hide();
                this.$swal({
                    title: "Update Profile",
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
                if (error.response && [400, 422].includes(error.response.status)) {
                    this.errors = error.response.data.errors;
                    let errorMessages = '';

                    for (let key in this.errors) {
                        if (this.errors.hasOwnProperty(key)) {
                            errorMessages += `${this.errors[key][0]}\n`;
                        }
                    }

                    this.$swal({
                        icon: 'error',
                        title: 'Kesalahan',
                        text: errorMessages,
                    });
                } else {
                    this.$swal({
                        icon: 'error',
                        title: 'Kesalahan',
                        text: 'Terjadi kesalahan, silakan coba lagi nanti.',
                    });
                }
            });
        },

        async handleUpdateLogo() {
            let form_data = new FormData();
            if (this.form.field.logo.newsmall) {
                form_data.append('logo_small', this.form.field.logo.newsmall);
            }
            if (this.form.field.logo.newbig) {
                form_data.append('logo', this.form.field.logo.newbig);
            }

            let loader = this.$loading.show();
            await window.axios.post('/setting/profile/logo', form_data)
                .then((response) => {
                    loader.hide();
                    this.$swal({
                        title: 'Logo Diperbarui',
                        text: response.data,
                        icon: 'success',
                    }).then(() => location.reload());
                })
                .catch((error) => {
                    loader.hide();
                    const message = error.response?.data?.message || error.response?.data || 'Gagal memperbarui logo.';
                    this.$swal({
                        icon: 'error',
                        title: 'Kesalahan',
                        text: typeof message === 'string' ? message : 'Periksa format dan ukuran file logo.',
                    });
                });
        },

        printModalContent() {
            var modalBody = document.getElementById("modalBodyContent").innerHTML;
            document.getElementById("printableContent").innerHTML = modalBody;

            var printWindow = window.open('', '', 'height=600,width=800');
            printWindow.document.write('<html><head>');

            printWindow.document.write(`
                <style>
                    @media print {
                        body {
                            -webkit-print-color-adjust: exact !important;
                            print-color-adjust: exact !important;
                        }

                        @page {
                            margin: 0;
                        }

                        .qr-code-body {
                            display: flex;
                            justify-content: center;
                            align-items: center;
                        }

                        .container-offline {
                            width: 450px;
                            height: 550px;
                            background-color: #fff;
                            box-shadow: 0px 2px 4px rgba(0, 0, 0, 0.2);
                            position: relative;
                        }

                        .qr-code {
                            width: 200px;
                            height: 200px;
                            background-color: #fff;
                            border-radius: 10px;
                            position: absolute;
                            top: 50%;
                            left: 50%;
                            transform: translate(-50%, -50%);
                        }

                        .texth {
                            position: absolute;
                            top: 20%;
                            left: 50%;
                            transform: translate(-50%, -50%);
                            color: #fff;
                            font-size: 20px;
                            font-weight: bold;
                            width: calc(100% - 20px);
                            text-align: center;
                            padding: 0 10px;
                            word-wrap: break-word;
                        }

                        .textb {
                            position: absolute;
                            bottom: 10%;
                            left: 50%;
                            transform: translate(-50%, -50%);
                            color: #ffc107;
                            font-size: 20px;
                            font-weight: bold;
                            width: calc(100% - 20px);
                            text-align: center;
                            padding: 0 10px;
                            word-wrap: break-word;
                        }

                        .container-offline::before {
                            content: "";
                            position: absolute;
                            display: flex;
                            justify-content: center;
                            align-items: center;
                            width: 100%;
                            height: 50%;
                            background-color: #ffc107;
                            clip-path: polygon(0 0, 100% 0, 100% 50%, 0 100%);
                        }
                    }
                </style>
            `);
            printWindow.document.write('</head><body>');
            printWindow.document.write(document.getElementById("printableContent").innerHTML);
            printWindow.document.write('</body></html>');

            printWindow.document.close();

            printWindow.onload = function() {
                printWindow.print();
                printWindow.close();
            };
        },

        getChangeRequest() {
            this.change_request = 'N';
            let loader = this.$loading.show()
            window.axios.get('/setting/profile/x0y0z0', {
                params: {
                    param: 'change-request',
                }
            })
            .then((response) => {
                loader.hide()
                this.change_request = response.data.change_request
            })
            .catch((e) => {
                loader.hide()
                console.error(e)
            });
        },

        async handleDeleteLogo(type) {
            const confirmDelete = await this.$swal({
                title: 'Hapus Logo?',
                text: `Apakah Anda yakin ingin menghapus logo ${type === 'big' ? 'besar' : 'kecil'}?`,
                icon: 'warning',
                showCancelButton: true,
                confirmButtonText: 'Ya, Hapus',
                cancelButtonText: 'Batal'
            });

            if (!confirmDelete.isConfirmed) return;

            let loader = this.$loading.show();
            try {
                await window.axios.delete('/setting/profile/logo', {
                    data: { type: type }
                });

                loader.hide();
                
                // Update state langsung
                if (type === 'big') {
                    this.form.field.logo.big = null;
                } else {
                    this.form.field.logo.small = null;
                }
                this.$forceUpdate();
                
                this.$swal({
                    title: 'Berhasil',
                    text: `Logo ${type === 'big' ? 'besar' : 'kecil'} berhasil dihapus.`,
                    icon: 'success',
                });
            } catch (error) {
                loader.hide();
                const message = error.response?.data || 'Gagal menghapus logo.';
                this.$swal({
                    icon: 'error',
                    title: 'Kesalahan',
                    text: typeof message === 'string' ? message : 'Terjadi kesalahan saat menghapus logo.',
                });
            }
        }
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

        getInitials() {
            const name = this.form.field.info.instansi_name || '';
            const parts = name.trim().split(/\s+/);
            if (parts.length >= 2) {
                return (parts[0].charAt(0) + parts[1].charAt(0)).toUpperCase();
            } else if (parts.length === 1) {
                return parts[0].substring(0, 2).toUpperCase();
            }
            return 'LB';
        }
    },

    watch: {
        'form.field.info.password'(newValue, oldValue) {
            if (this.errors.password) {
                this.errors.password = null;
            }
            if (newValue !== this.form.field.info.passwordConfirm) {
                this.errors.passwordConfirm = ['Kata sandi tidak sesuai!'];
            } else {
                this.errors.passwordConfirm = null;
            }
        },
        'form.field.info.passwordConfirm'(newValue, oldValue) {
            if (this.errors.passwordConfirm) {
                this.errors.passwordConfirm = null;
            }
            if (newValue !== this.form.field.info.password) {
                this.errors.passwordConfirm = ['Kata sandi tidak sesuai!'];
            } else {
                this.errors.passwordConfirm = null;
            }
        }
    }
}
</script>

<style scoped>
.qr-code-body {
    display: flex;
    justify-content: center;
    align-items: center;
}

.container-offline {
    width: 450px;
    height: 550px;
    background-color: #fff;
    box-shadow: 0px 2px 4px rgba(0, 0, 0, 0.2);
    position: relative;
}

.qr-code {
    width: 200px;
    height: 200px;
    background-color: #fff;
    border-radius: 10px;
    position: absolute;
    top: 50%;
    left: 50%;
    transform: translate(-50%, -50%);
}

.texth {
    position: absolute;
    top: 20%;
    left: 50%;
    transform: translate(-50%, -50%);
    color: #fff;
    font-size: 20px;
    font-weight: bold;
    width: calc(100% - 20px);
    text-align: center;
    padding: 0 10px;
    word-wrap: break-word;
}

.textb {
    position: absolute;
    bottom: 5%;
    left: 50%;
    transform: translate(-50%, -50%);
    color: #ffc107;
    font-size: 20px;
    font-weight: bold;
    width: calc(100% - 20px);
    text-align: center;
    padding: 0 10px;
    word-wrap: break-word;
}

.container-offline::before {
    content: "";
    position: absolute;
    display: flex;
    justify-content: center;
    align-items: center;
    width: 100%;
    height: 50%;
    background-color: #ffc107;
    clip-path: polygon(0 0, 100% 0, 100% 50%, 0 100%);
}
</style>
