<template>
    <div class="reader">
        <header class="reader-header">
            <div class="reader-brand">
                <span class="reader-brand-icon" aria-hidden="true"><i class="bi bi-book"></i></span>
                <div class="reader-heading">
                    <span class="reader-eyebrow">{{ book.applicationName || 'Ruang baca' }}</span>
                    <h1 :title="book.title">{{ book.title || 'Ruang Baca' }}</h1>
                    <p v-if="book.writer">{{ book.writer }}</p>
                </div>
            </div>
            <button type="button" class="reader-finish" :disabled="finishing" @click="finishReading">
                <i class="bi bi-box-arrow-left" aria-hidden="true"></i>
                <span>Selesai Baca</span>
            </button>
        </header>

        <main class="reader-main">
            <div class="reader-intro">
                <div>
                    <span class="reader-eyebrow">RUANG BACA</span>
                    <p>Nikmati waktu membaca Anda.</p>
                </div>
                <span v-if="pdfDocument" class="reader-progress">Halaman {{ currentPage }} dari {{ totalPages }}</span>
            </div>

            <div v-if="errorMessage" class="reader-message reader-error" role="alert">{{ errorMessage }}</div>
            <div v-if="isLoading" class="reader-message" role="status">Menyiapkan buku...</div>
            <div v-else-if="!pdfDocument && !errorMessage" class="reader-message" role="status">Menunggu buku...</div>

            <div
                ref="stage"
                class="reader-stage"
                :class="{ 'reader-stage-empty': !pdfDocument }"
                @touchstart.passive="handleTouchStart"
                @touchend.passive="handleTouchEnd"
            >
                <div v-show="pdfDocument" ref="pageContainer" class="reader-page" :aria-busy="isRendering">
                    <canvas ref="pdfCanvas" aria-label="Halaman buku"></canvas>
                    <div ref="textLayer" class="textLayer"></div>
                </div>
            </div>

            <div class="reader-bottom">
                <p class="reader-hint"><i class="bi bi-info-circle" aria-hidden="true"></i> Pilih teks untuk menyalin hingga 50 kata beserta sumbernya. Teks pada PDF hasil pindai mungkin tidak dapat dipilih.</p>
                <p class="reader-notice" role="status" aria-live="polite">{{ notice }}</p>
            </div>
        </main>

        <nav v-if="pdfDocument" class="reader-controls" aria-label="Kontrol halaman buku">
            <button type="button" class="reader-control" :disabled="currentPage <= 1" aria-label="Halaman sebelumnya" @click="prevPage">
                <i class="bi bi-chevron-left" aria-hidden="true"></i><span>Sebelumnya</span>
            </button>
            <div class="reader-page-count" aria-live="polite"><strong>{{ currentPage }}</strong><span>/ {{ totalPages }}</span></div>
            <button type="button" class="reader-control" :disabled="currentPage >= totalPages" aria-label="Halaman berikutnya" @click="nextPage">
                <span>Berikutnya</span><i class="bi bi-chevron-right" aria-hidden="true"></i>
            </button>
            <div class="reader-control-divider" aria-hidden="true"></div>
            <label class="reader-zoom">
                <i class="bi bi-zoom-in" aria-hidden="true"></i>
                <span class="visually-hidden">Ukuran halaman</span>
                <select v-model.number="zoom" @change="requestRender">
                    <option :value="0.75">75%</option>
                    <option :value="1">100%</option>
                    <option :value="1.25">125%</option>
                    <option :value="1.5">150%</option>
                    <option :value="2">200%</option>
                </select>
            </label>
        </nav>
        <div class="reader-print-note">Buku ini tidak dapat dicetak.</div>
    </div>
</template>

<script setup>
import { ref, shallowRef, watch, onMounted, onUnmounted } from 'vue'
import { useRoute, useRouter } from 'vue-router'
import * as pdfjsLib from 'pdfjs-dist'
import 'pdfjs-dist/web/pdf_viewer.css'
import '@fontsource/nunito/400.css'
import '@fontsource/nunito/700.css'
import '@fontsource/nunito/800.css'
import Swal from 'sweetalert2'
import { formatReaderCopy } from '../../utils/readerCopy.js'

pdfjsLib.GlobalWorkerOptions.workerSrc = new URL('pdfjs-dist/build/pdf.worker.mjs', import.meta.url).toString()

const route = useRoute()
const router = useRouter()
const stage = ref(null)
const pageContainer = ref(null)
const pdfCanvas = ref(null)
const textLayer = ref(null)
const pdfDocument = shallowRef(null)
const book = ref({ title: '', writer: '', applicationName: '' })
const currentPage = ref(1)
const totalPages = ref(0)
const zoom = ref(1)
const isLoading = ref(false)
const isRendering = ref(false)
const finishing = ref(false)
const errorMessage = ref('')
const notice = ref('')

let bookId = ''
let startTime = ''
let loadVersion = 0
let renderVersion = 0
let renderTask = null
let textTask = null
let renderQueue = Promise.resolve()
let inactivityTimer
let activityInterval
let resizeTimer
let touchStart = null
let readingStarted = false
let readingFinished = false
let disposed = false
let stopWatching

const requestRender = () => {
    if (!pdfDocument.value) return
    const version = ++renderVersion
    renderTask?.cancel()
    textTask?.cancel()
    isRendering.value = true
    renderQueue = renderQueue.then(async () => {
        if (version !== renderVersion || !pdfDocument.value) return
        const page = await pdfDocument.value.getPage(currentPage.value)
        if (version !== renderVersion) return

        const baseViewport = page.getViewport({ scale: 1 })
        const availableWidth = Math.max(stage.value.clientWidth - 32, 1)
        const scale = Math.min(availableWidth, 820) / baseViewport.width * zoom.value
        const viewport = page.getViewport({ scale })
        const canvas = pdfCanvas.value
        const context = canvas.getContext('2d')
        const outputScale = window.devicePixelRatio || 1

        canvas.width = Math.floor(viewport.width * outputScale)
        canvas.height = Math.floor(viewport.height * outputScale)
        canvas.style.width = `${viewport.width}px`
        canvas.style.height = `${viewport.height}px`
        pageContainer.value.style.width = `${viewport.width}px`
        pageContainer.value.style.height = `${viewport.height}px`
        pageContainer.value.style.setProperty('--scale-factor', scale)
        textLayer.value.replaceChildren()

        renderTask = page.render({
            canvasContext: context,
            viewport,
            transform: outputScale === 1 ? null : [outputScale, 0, 0, outputScale, 0, 0],
        })
        await renderTask.promise
        if (version !== renderVersion) return

        textTask = new pdfjsLib.TextLayer({
            textContentSource: page.streamTextContent(),
            container: textLayer.value,
            viewport,
        })
        await textTask.render()
    }).catch(error => {
        if (error.name !== 'RenderingCancelledException' && error.name !== 'AbortException') {
            console.error('Gagal menampilkan halaman buku:', error)
            errorMessage.value = 'Halaman buku tidak dapat ditampilkan. Silakan muat ulang halaman.'
        }
    }).finally(() => {
        if (version === renderVersion) {
            renderTask = null
            textTask = null
            isRendering.value = false
        }
    })
}

const sendLastRead = async (active) => {
    try {
        const response = await window.axios.post('/LastRead', { start: startTime, token: bookId, active })
        if (response.data.code !== '1' && response.data.code !== 1) {
            throw new Error('Pencatatan aktivitas membaca gagal.')
        }
        return true
    } catch (error) {
        console.error('Gagal mencatat aktivitas membaca:', error)
        notice.value = 'Aktivitas membaca belum dapat disimpan. Periksa koneksi Anda.'
        return false
    }
}

const loadBook = async (id) => {
    const version = ++loadVersion
    ++renderVersion
    renderTask?.cancel()
    textTask?.cancel()
    await renderQueue
    if (version !== loadVersion) return
    if (pdfDocument.value) await pdfDocument.value.destroy()
    pdfDocument.value = null
    bookId = id
    readingStarted = false
    currentPage.value = 1
    totalPages.value = 0
    book.value = { title: '', writer: '', applicationName: '' }
    errorMessage.value = ''
    notice.value = ''
    if (!id || typeof id !== 'string') {
        isLoading.value = false
        errorMessage.value = 'Buku tidak ditemukan. Silakan buka kembali dari katalog.'
        return
    }
    isLoading.value = true
    try {
        const [pdfResponse, infoResponse] = await Promise.all([
            window.axios.get('/book-pdf', { responseType: 'arraybuffer', params: { token: id } }),
            window.axios.get('/book-reader-info', { params: { token: id } }),
        ])
        const document = await pdfjsLib.getDocument({ data: pdfResponse.data }).promise
        if (version !== loadVersion) {
            await document.destroy()
            return
        }
        book.value = {
            title: infoResponse.data.title || 'Judul tidak tersedia',
            writer: infoResponse.data.writer || 'Penulis tidak diketahui',
            applicationName: infoResponse.data.application_name || 'Perpustakaan',
        }
        pdfDocument.value = document
        totalPages.value = document.numPages
        readingStarted = true
        sendLastRead('N')
        requestRender()
    } catch (error) {
        if (version === loadVersion) {
            console.error('Gagal membuka buku:', error)
            errorMessage.value = 'Buku tidak dapat dibuka. Silakan coba kembali dari katalog.'
        }
    } finally {
        if (version === loadVersion) isLoading.value = false
    }
}

const prevPage = () => {
    if (currentPage.value > 1) {
        currentPage.value--
        requestRender()
    }
}

const nextPage = () => {
    if (currentPage.value < totalPages.value) {
        currentPage.value++
        requestRender()
    }
}

const handleCopy = (event) => {
    const selection = window.getSelection()
    if (!selection || selection.isCollapsed || !selection.rangeCount || !textLayer.value) return
    const originalRange = selection.getRangeAt(0)
    const range = originalRange.cloneRange()
    if (!range.intersectsNode(textLayer.value)) return
    const needsClipping = !textLayer.value.contains(range.startContainer) || !textLayer.value.contains(range.endContainer)
    if (needsClipping) {
        if (!textLayer.value.contains(range.startContainer)) range.setStart(textLayer.value, 0)
        if (!textLayer.value.contains(range.endContainer)) range.setEnd(textLayer.value, textLayer.value.childNodes.length)
        selection.removeAllRanges()
        selection.addRange(range)
    }
    const selectedText = selection.toString()
    if (needsClipping) {
        selection.removeAllRanges()
        selection.addRange(originalRange)
    }
    if (!selectedText.trim()) return
    event.preventDefault()
    if (!event.clipboardData) {
        notice.value = 'Teks tidak dapat disalin di browser ini.'
        return
    }
    const result = formatReaderCopy(selectedText, {
        ...book.value,
        origin: window.location.origin,
    })
    event.clipboardData.setData('text/plain', result.text)
    notice.value = result.limited
        ? 'Pilihan melebihi 50 kata. Hanya 50 kata pertama dan sumber yang disalin.'
        : 'Teks dan sumber berhasil disalin.'
}

const handleKeydown = (event) => {
    if ((event.ctrlKey || event.metaKey) && ['s', 'p'].includes(event.key.toLowerCase())) {
        event.preventDefault()
    }
    if (event.target.closest('button, select, input, textarea, [contenteditable="true"]')) return
    if (event.key === 'ArrowRight') nextPage()
    if (event.key === 'ArrowLeft') prevPage()
}

const handleTouchStart = (event) => {
    const touch = event.changedTouches[0]
    touchStart = { x: touch.screenX, y: touch.screenY }
}

const handleTouchEnd = (event) => {
    if (!touchStart || zoom.value > 1 || !window.getSelection().isCollapsed) return
    const touch = event.changedTouches[0]
    const dx = touch.screenX - touchStart.x
    const dy = touch.screenY - touchStart.y
    touchStart = null
    if (Math.abs(dx) < 70 || Math.abs(dx) <= Math.abs(dy)) return
    if (dx < 0) nextPage()
    else prevPage()
}

const finishReading = async () => {
    if (finishing.value) return
    finishing.value = true
    if (!readingStarted || await sendLastRead('Y')) {
        readingFinished = true
        window.location.href = '/'
    } else {
        finishing.value = false
    }
}

const handleUnload = () => {
    if (!readingStarted || readingFinished) return
    const csrfToken = document.querySelector('meta[name="csrf-token"]')?.content
    const data = JSON.stringify({ start: startTime, token: bookId, active: 'Y', _token: csrfToken })
    if (!navigator.sendBeacon || !navigator.sendBeacon('/LastRead', new Blob([data], { type: 'application/json' }))) {
        const request = new XMLHttpRequest()
        request.open('POST', '/LastRead', false)
        request.setRequestHeader('Content-Type', 'application/json;charset=UTF-8')
        request.setRequestHeader('X-CSRF-TOKEN', csrfToken)
        request.send(data)
    }
}

const resetInactivityTimer = () => {
    clearTimeout(inactivityTimer)
    inactivityTimer = setTimeout(() => {
        Swal.fire({
            title: 'Masih membaca?',
            text: 'Apakah Anda masih membaca buku ini?',
            icon: 'question',
            timer: 60000,
            showCancelButton: true,
            confirmButtonText: 'Ya, lanjutkan',
            cancelButtonText: 'Selesai membaca',
        }).then(result => {
            if (result.isConfirmed) resetInactivityTimer()
            else finishReading()
        })
    }, 300000)
}

const handleResize = () => {
    clearTimeout(resizeTimer)
    resizeTimer = setTimeout(requestRender, 150)
}

onMounted(async () => {
    const now = new Date()
    const pad = number => String(number).padStart(2, '0')
    startTime = `${now.getFullYear()}-${pad(now.getMonth() + 1)}-${pad(now.getDate())} ${pad(now.getHours())}:${pad(now.getMinutes())}:${pad(now.getSeconds())}`
    document.addEventListener('copy', handleCopy)
    document.addEventListener('keydown', handleKeydown)
    for (const event of ['mousemove', 'keydown', 'click', 'scroll', 'touchstart']) {
        document.addEventListener(event, resetInactivityTimer, { passive: true })
    }
    window.addEventListener('resize', handleResize)
    window.addEventListener('beforeunload', handleUnload)
    activityInterval = setInterval(() => {
        if (readingStarted && !readingFinished) sendLastRead('N')
    }, 300000)
    resetInactivityTimer()
    await router.isReady()
    if (!disposed) stopWatching = watch(() => route.query.pdfToken, loadBook, { immediate: true })
})

onUnmounted(() => {
    disposed = true
    stopWatching?.()
    ++loadVersion
    ++renderVersion
    renderTask?.cancel()
    textTask?.cancel()
    renderQueue.finally(() => pdfDocument.value?.destroy())
    document.removeEventListener('copy', handleCopy)
    document.removeEventListener('keydown', handleKeydown)
    for (const event of ['mousemove', 'keydown', 'click', 'scroll', 'touchstart']) {
        document.removeEventListener(event, resetInactivityTimer)
    }
    window.removeEventListener('resize', handleResize)
    window.removeEventListener('beforeunload', handleUnload)
    clearTimeout(inactivityTimer)
    clearTimeout(resizeTimer)
    clearInterval(activityInterval)
})
</script>

<style scoped>
.reader {
    min-height: 100vh;
    color: #23332c;
    background: #f3f5ef;
    font-family: 'Nunito', sans-serif;
}
.reader-header {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 1rem;
    min-height: 80px;
    padding: .8rem clamp(1rem, 4vw, 3rem);
    background: #fff;
    border-bottom: 1px solid #e3e9e1;
}
.reader-brand { display: flex; align-items: center; gap: .85rem; min-width: 0; }
.reader-brand-icon {
    display: grid;
    flex: 0 0 42px;
    height: 42px;
    place-items: center;
    color: #236b58;
    background: #eaf3ed;
    border-radius: 8px;
    font-size: 1.15rem;
}
.reader-heading { min-width: 0; }
.reader-heading h1 {
    overflow: hidden;
    margin: .1rem 0 0;
    font-size: clamp(1rem, 1.7vw, 1.25rem);
    font-weight: 800;
    line-height: 1.25;
    text-overflow: ellipsis;
    white-space: nowrap;
}
.reader-heading p { overflow: hidden; margin: .1rem 0 0; color: #708077; font-size: .78rem; text-overflow: ellipsis; white-space: nowrap; }
.reader-eyebrow { color: #35735e; font-size: .65rem; font-weight: 800; letter-spacing: .12em; text-transform: uppercase; }
.reader-finish, .reader-control, .reader-zoom select { font: inherit; }
.reader-finish {
    display: inline-flex;
    flex: 0 0 auto;
    align-items: center;
    gap: .5rem;
    padding: .6rem .9rem;
    color: #236b58;
    background: #fff;
    border: 1px solid #cbdcd1;
    border-radius: 7px;
    font-size: .84rem;
    font-weight: 800;
}
.reader-finish:hover { background: #edf5ef; }
.reader-main { width: min(100%, 1120px); margin: 0 auto; padding: 1.35rem 1rem 8rem; }
.reader-intro { display: flex; align-items: end; justify-content: space-between; gap: 1rem; margin-bottom: 1rem; }
.reader-intro p { margin: .2rem 0 0; color: #67776c; font-size: .88rem; }
.reader-progress { color: #66776c; font-size: .78rem; font-weight: 700; white-space: nowrap; }
.reader-stage {
    display: flex;
    min-height: 45vh;
    overflow: auto;
    padding: 1rem;
    background: #e5eae2;
    border: 1px solid #dce5d9;
    border-radius: 10px;
}
.reader-stage-empty { min-height: 16rem; }
.reader-page { position: relative; flex: 0 0 auto; margin: auto; background: #fff; box-shadow: 0 10px 30px rgba(37, 57, 43, .14); }
.reader-page canvas { display: block; max-width: none; }
.reader-page :deep(.textLayer) { z-index: 1; }
.reader-bottom { display: flex; flex-wrap: wrap; justify-content: space-between; gap: .35rem 1rem; margin-top: .9rem; }
.reader-hint, .reader-notice { margin: 0; color: #66776c; font-size: .78rem; }
.reader-notice { color: #236b58; font-weight: 700; }
.reader-message { margin-bottom: 1rem; padding: .75rem 1rem; color: #315d4a; background: #e8f2e9; border-radius: 7px; }
.reader-error { color: #8d322e; background: #fff0ee; }
.reader-controls {
    position: fixed;
    z-index: 20;
    bottom: 1.1rem;
    left: 50%;
    display: flex;
    align-items: center;
    gap: .3rem;
    max-width: calc(100vw - 1rem);
    padding: .45rem;
    background: #fff;
    border: 1px solid #dfe8de;
    border-radius: 10px;
    box-shadow: 0 8px 28px rgba(31, 48, 38, .16);
    transform: translateX(-50%);
}
.reader-control {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    gap: .4rem;
    padding: .55rem .7rem;
    color: #315648;
    background: transparent;
    border: 0;
    border-radius: 6px;
    font-size: .8rem;
    font-weight: 800;
    white-space: nowrap;
}
.reader-control:hover:not(:disabled) { background: #edf5ef; }
.reader-control:disabled, .reader-finish:disabled { opacity: .4; cursor: not-allowed; }
.reader-page-count { min-width: 4.5rem; color: #849087; font-size: .85rem; text-align: center; white-space: nowrap; }
.reader-page-count strong { color: #243f32; }
.reader-control-divider { width: 1px; height: 24px; margin: 0 .25rem; background: #e4eae3; }
.reader-zoom { display: flex; align-items: center; gap: .3rem; padding: 0 .35rem; color: #648172; }
.reader-zoom select { padding: .45rem .1rem; color: #315648; background: transparent; border: 0; font-size: .8rem; font-weight: 800; }
.reader :is(button, select):focus-visible { outline: 2px solid #236b58; outline-offset: 2px; }
.reader-print-note { display: none; }
@media (max-width: 600px) {
    .reader-header { min-height: 72px; padding: .7rem 1rem; }
    .reader-brand-icon { flex-basis: 36px; height: 36px; }
    .reader-finish { gap: .35rem; padding: .55rem .65rem; font-size: .76rem; }
    .reader-main { padding: 1rem .7rem 7rem; }
    .reader-stage { padding: .5rem; }
    .reader-intro p { font-size: .8rem; }
    .reader-progress { font-size: .72rem; }
    .reader-controls { bottom: .7rem; gap: .1rem; }
    .reader-control { padding: .55rem .6rem; }
    .reader-control span { display: none; }
    .reader-page-count { min-width: 4rem; }
}
@media print {
    .reader > :not(.reader-print-note) { display: none !important; }
    .reader-print-note { display: block; }
}
</style>
