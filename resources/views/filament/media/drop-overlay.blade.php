{{--
    Page-wide drop zone of the media library. Files dragged in from the computer open the
    upload action and go into its file field, so a drop takes the same path as the button:
    same validation, naming, dashboard and folder. Once FilePond has uploaded them, the
    modal is submitted for the editor, unless a file was rejected; then the modal stays open.
--}}
<div
    x-data="{
        dragging: false,
        depth: 0,
        carriesFiles(event) {
            return Array.from(event.dataTransfer?.types ?? []).includes('Files')
        },
        modalOpen() {
            return document.querySelector('.fi-modal.fi-modal-open') !== null
        },
        enter(event) {
            if (! this.carriesFiles(event) || this.modalOpen()) return
            this.depth++
            this.dragging = true
        },
        leave(event) {
            if (! this.dragging) return
            this.depth = Math.max(0, this.depth - 1)
            if (this.depth === 0) this.dragging = false
        },
        async drop(event) {
            const wasDragging = this.dragging
            this.dragging = false
            this.depth = 0
            if (! wasDragging || ! event.dataTransfer.files.length) return
            const transfer = new DataTransfer()
            Array.from(event.dataTransfer.files).forEach((file) => transfer.items.add(file))
            await $wire.mountAction('curator_multi_upload')
            const input = await this.waitFor(() => document.querySelector('.fi-modal.fi-modal-open input.filepond--browser'))
            if (! input) return
            const form = input.closest('form')
            form?.addEventListener('form-processing-finished', () => this.submitWhenValid(form), { once: true })
            input.files = transfer.files
            input.dispatchEvent(new Event('change', { bubbles: true }))
        },
        submitWhenValid(form) {
            // A file FilePond rejected (type, size) would be left out silently, so the editor decides
            if (form.querySelector('.filepond--item[data-filepond-item-state*=error], .filepond--item[data-filepond-item-state*=invalid]')) return
            form.requestSubmit()
        },
        async waitFor(find, tries = 100) {
            for (let i = 0; i < tries; i++) {
                const found = find()
                if (found) return found
                await new Promise((resolve) => setTimeout(resolve, 50))
            }
            return null
        },
    }"
    x-on:dragenter.window="enter($event)"
    x-on:dragleave.window="leave($event)"
    {{-- Without this the browser would open a file dropped next to the overlay in place of the admin --}}
    x-on:dragover.window="if (dragging) $event.preventDefault()"
    x-on:drop.window="if (dragging) { $event.preventDefault(); drop($event) }"
    aria-live="polite"
>
    <div
        x-cloak
        x-show="dragging"
        x-transition.opacity
        class="pointer-events-none fixed inset-0 z-50 flex items-center justify-center bg-primary-600/20 p-6 backdrop-blur-sm"
    >
        <div class="flex flex-col items-center gap-y-3 rounded-xl border-2 border-dashed border-primary-600 bg-white px-12 py-10 text-center shadow-lg dark:border-primary-400 dark:bg-gray-900">
            <x-filament::icon icon="heroicon-o-arrow-up-tray" class="h-10 w-10 text-primary-600 dark:text-primary-400" />
            <p class="text-lg font-semibold text-gray-950 dark:text-white">{{ __('filament.media.drop_files') }}</p>
            <p class="text-sm text-gray-600 dark:text-gray-300">{{ __('filament.media.drop_files_hint') }}</p>
        </div>
    </div>
</div>
