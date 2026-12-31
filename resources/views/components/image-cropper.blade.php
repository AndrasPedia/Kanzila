@props(['model', 'multiple' => false])

<div
    class="space-y-2"
    @keydown.escape.window="open && cancel()"
    x-data="{
        model: @js($model),
        multiple: @js((bool) $multiple),
        uid: 'crop-' + Math.random().toString(36).slice(2),
        open: false,
        queue: [],
        done: [],
        total: 0,
        index: 0,
        url: null,
        cropper: null,
        name: 'foto',

        loadLib() {
            if (window.Cropper) return Promise.resolve();
            if (window.__cropperLoading) return window.__cropperLoading;

            window.__cropperLoading = new Promise((resolve, reject) => {
                const css = document.createElement('link');
                css.rel = 'stylesheet';
                css.href = 'https://cdn.jsdelivr.net/npm/cropperjs@1.6.1/dist/cropper.min.css';
                document.head.appendChild(css);

                const js = document.createElement('script');
                js.src = 'https://cdn.jsdelivr.net/npm/cropperjs@1.6.1/dist/cropper.min.js';
                js.onload = resolve;
                js.onerror = () => { window.__cropperLoading = null; reject(); };
                document.head.appendChild(js);
            });

            return window.__cropperLoading;
        },

        pick(event) {
            const files = Array.from(event.target.files || []).filter((f) => f.type.startsWith('image/'));
            event.target.value = '';

            if (! files.length) return;

            this.queue = files;
            this.done = [];
            this.total = files.length;
            this.index = 0;

            this.loadLib().then(() => this.next()).catch(() => this.send(files));
        },

        next() {
            if (! this.queue.length) {
                this.finish();
                return;
            }

            const file = this.queue.shift();
            this.index++;
            this.name = file.name.replace(/\.[^.]+$/, '') || 'foto';

            this.cleanup();
            this.url = URL.createObjectURL(file);
            this.open = true;

            this.$nextTick(() => {
                const img = document.getElementById(this.uid);

                img.onload = () => {
                    this.cropper = new Cropper(img, {
                        aspectRatio: 1,
                        viewMode: 1,
                        dragMode: 'move',
                        autoCropArea: 1,
                        background: false,
                        toggleDragModeOnDblclick: false,
                    });
                };

                img.src = this.url;
            });
        },

        confirm() {
            if (! this.cropper) return;

            const data = this.cropper.getData(true);
            const size = Math.min(1000, Math.max(300, Math.round(data.width)));
            const canvas = this.cropper.getCroppedCanvas({
                width: size,
                height: size,
                fillColor: '#fff',
                imageSmoothingQuality: 'high',
            });

            canvas.toBlob((blob) => {
                if (blob) {
                    this.done.push(new File([blob], this.name + '.jpg', { type: 'image/jpeg' }));
                }

                this.next();
            }, 'image/jpeg', 0.9);
        },

        cancel() {
            this.queue = [];
            this.done = [];
            this.cleanup();
            this.open = false;
        },

        finish() {
            const files = this.done;

            this.done = [];
            this.cleanup();
            this.open = false;

            if (files.length) this.send(files);
        },

        send(files) {
            if (this.multiple) {
                this.$wire.uploadMultiple(this.model, files, () => {}, () => {}, () => {});
            } else {
                this.$wire.upload(this.model, files[0], () => {}, () => {}, () => {});
            }
        },

        cleanup() {
            if (this.cropper) {
                this.cropper.destroy();
                this.cropper = null;
            }

            if (this.url) {
                URL.revokeObjectURL(this.url);
                this.url = null;
            }
        },
    }"
>
    <input
        type="file"
        @change="pick($event)"
        @if ($multiple) multiple @endif
        accept="image/png,image/jpeg,image/webp"
        class="block w-full text-sm text-zinc-600 file:me-3 file:rounded-lg file:border-0 file:bg-zinc-100 file:px-3 file:py-2 file:text-sm file:font-medium file:text-zinc-700 hover:file:bg-zinc-200 dark:text-zinc-300 dark:file:bg-zinc-700 dark:file:text-zinc-100"
    >

    <p class="text-xs text-zinc-500 dark:text-zinc-400">Foto dipotong persegi (1:1) sebelum diunggah.</p>

    <template x-teleport="body">
        <div
            x-show="open"
            x-cloak
            class="fixed inset-0 z-[100] flex items-end justify-center bg-black/70 sm:items-center sm:p-4"
            role="dialog"
            aria-modal="true"
            aria-label="Potong foto"
        >
            <div class="flex max-h-full w-full max-w-lg flex-col overflow-hidden rounded-t-2xl bg-white shadow-xl sm:rounded-2xl dark:bg-zinc-900">
                <div class="flex items-center justify-between gap-3 px-5 py-4">
                    <h3 class="text-lg font-semibold text-blue-950 dark:text-white">Potong foto</h3>
                    <span class="text-sm text-zinc-500" x-text="multiple && total > 1 ? 'Foto ' + index + ' dari ' + total : ''"></span>
                </div>

                <div class="bg-zinc-900" style="height: min(60vh, 26rem)">
                    <img :id="uid" alt="" class="block max-w-full">
                </div>

                <div class="flex items-center justify-center gap-2 px-5 pt-4">
                    <button type="button" @click="cropper && cropper.zoom(-0.1)" aria-label="Perkecil" class="flex size-10 items-center justify-center rounded-full border border-zinc-300 text-lg text-zinc-700 hover:bg-zinc-100 dark:border-zinc-600 dark:text-zinc-200 dark:hover:bg-zinc-800">&minus;</button>
                    <button type="button" @click="cropper && cropper.zoom(0.1)" aria-label="Perbesar" class="flex size-10 items-center justify-center rounded-full border border-zinc-300 text-lg text-zinc-700 hover:bg-zinc-100 dark:border-zinc-600 dark:text-zinc-200 dark:hover:bg-zinc-800">+</button>
                    <button type="button" @click="cropper && cropper.rotate(90)" class="rounded-full border border-zinc-300 px-4 py-2 text-sm font-medium text-zinc-700 hover:bg-zinc-100 dark:border-zinc-600 dark:text-zinc-200 dark:hover:bg-zinc-800">Putar</button>
                </div>

                <p class="px-5 pt-2 text-center text-xs text-zinc-500">Geser foto, scroll untuk zoom, tarik sudut kotak untuk mengubah area potong.</p>

                <div class="flex justify-end gap-3 px-5 py-4">
                    <button type="button" @click="cancel()" class="rounded-full border border-zinc-300 px-5 py-2.5 text-sm font-semibold text-zinc-700 hover:bg-zinc-100 dark:border-zinc-600 dark:text-zinc-200 dark:hover:bg-zinc-800">Batal</button>
                    <button type="button" @click="confirm()" class="rounded-full bg-blue-800 px-6 py-2.5 text-sm font-semibold text-white hover:bg-blue-900">Pakai</button>
                </div>
            </div>
        </div>
    </template>
</div>