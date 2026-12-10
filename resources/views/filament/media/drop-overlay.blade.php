{{--
    Page-wide drop zone of the media library. Files dragged in from the computer open the
    upload action and go into its file field, so a drop takes the same path as the button:
    same validation, naming, dashboard and folder. The modal is submitted for the editor only
    once FilePond has uploaded every dropped file; any rejected or failed file keeps it open.
--}}
<div
    x-data="{
        dragging: false,
        // A drag that started inside the page (an image, a link) is no upload, though Chrome lists it as 'Files'
        draggingFromPage: false,
        carriesFiles(event) {
            return ! this.draggingFromPage && Array.from(event.dataTransfer?.types ?? []).includes('Files')
        },
        openModal() {
            // A closed modal can keep its open class while hidden, so only a rendered one counts
            return Array.from(document.querySelectorAll('.fi-modal.fi-modal-open')).find((modal) => modal.getClientRects().length > 0)
        },
        reset() {
            this.dragging = false
        },
        enter(event) {
            if (this.carriesFiles(event) && ! this.openModal()) this.dragging = true
        },
        leave(event) {
            // relatedTarget is null only when the pointer leaves the window
            if (! event.relatedTarget) this.reset()
        },
        over(event) {
            // Without this the browser would open a dropped file in place of the admin, also while a modal is open
            if (this.carriesFiles(event)) event.preventDefault()
        },
        drop(event) {
            const wasDragging = this.dragging
            this.reset()
            if (! this.carriesFiles(event)) return
            event.preventDefault()
            if (wasDragging && event.dataTransfer.files.length) this.upload(Array.from(event.dataTransfer.files))
        },
        async upload(files) {
            await $wire.mountAction('curator_multi_upload')
            const field = await this.waitFor(() => {
                const root = this.openModal()?.querySelector('.filepond--root')
                return root && Alpine.$data(root).pond ? Alpine.$data(root) : null
            })
            const pond = field?.pond
            if (! pond) {
                new FilamentNotification().title(@js(__('filament.media.drop_failed'))).danger().send()
                return
            }
            // A rejected file stays in the list with its error, so the rejection itself needs no handling here
            await pond.addFiles(files).catch(() => {})
            const items = await this.waitFor(() => {
                if (! pond.element?.isConnected) return [] // the editor closed the modal
                const items = pond.getFiles()
                // FilePond reports its events a frame after the status changes; until the field has seen
                // them, the form still counts as processing and drops the submit
                return items.every((item) => this.settled.includes(item.status)) && ! field.isProcessingFiles ? items : null
            }, Infinity)
            if (items.length === files.length && items.every((item) => item.status === this.uploaded)) {
                pond.element.closest('form')?.requestSubmit()
            }
        },
        // FilePond.FileStatus: PROCESSING_COMPLETE, PROCESSING_ERROR, LOAD_ERROR, PROCESSING_REVERT_ERROR
        uploaded: 5,
        settled: [5, 6, 8, 10],
        async waitFor(find, tries = 100) {
            for (let i = 0; i < tries; i++) {
                const found = find()
                if (found) return found
                await new Promise((resolve) => setTimeout(resolve, 50))
            }
            return null
        },
    }"
    x-on:dragstart.window="draggingFromPage = true"
    x-on:dragend.window="draggingFromPage = false; reset()"
    x-on:dragenter.window="enter($event)"
    x-on:dragleave.window="leave($event)"
    x-on:dragover.window="over($event)"
    x-on:drop.window="drop($event)"
    x-on:keydown.escape.window="reset()"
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
            <p class="text-sm text-gray-600 dark:text-gray-300">{{ $inFolder ? __('filament.media.drop_files_hint_folder') : __('filament.media.drop_files_hint') }}</p>
        </div>
    </div>
</div>
