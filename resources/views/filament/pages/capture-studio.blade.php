@php
    use App\Services\Media\SpinGenerator;

    $product = $this->getRecord();
    $existingFrames = $product->spinFrameCount();
    $previewUrl = $product->spinPreviewUrl();
@endphp

<x-filament-panels::page>
    <div
        x-data="captureStudio({
            frameUrl: @js(route('filament.admin.media.capture.frame', ['product' => $product])),
            finalizeUrl: @js(route('filament.admin.media.capture.finalize', ['product' => $product])),
            csrf: @js(csrf_token()),
            strings: @js([
                'cameraBlocked' => __('naqsha.capture.camera_blocked'),
                'cameraDenied' => __('naqsha.capture.camera_denied'),
                'uploadFailed' => __('naqsha.capture.upload_failed'),
                'frameOf' => __('naqsha.capture.frame_of'),
            ]),
        })"
        x-init="init()"
        class="space-y-6"
    >
        {{-- What to do, in the order you do it. Written for someone holding a phone. --}}
        <x-filament::section :heading="__('naqsha.capture.how_to')" collapsible>
            <ol class="list-decimal space-y-1 text-sm ps-5">
                <li>{{ __('naqsha.capture.step_surface') }}</li>
                <li>{{ __('naqsha.capture.step_phone') }}</li>
                <li>{{ __('naqsha.capture.step_turn') }}</li>
                <li>{{ __('naqsha.capture.step_upload') }}</li>
            </ol>

            <div class="mt-4">
                <x-filament::link
                    :href="route('filament.admin.media.turntable-guide', ['product' => $product]) . '?frames=' . SpinGenerator::FRAME_COUNT_OPTIONS[2]"
                    target="_blank"
                    icon="heroicon-o-printer"
                >
                    {{ __('naqsha.capture.print_guide') }}
                </x-filament::link>
            </div>
        </x-filament::section>

        {{-- Settings --}}
        <x-filament::section :heading="__('naqsha.capture.settings')">
            <div class="grid gap-4 sm:grid-cols-3">
                <div>
                    <label class="text-sm font-medium">{{ __('naqsha.capture.mode') }}</label>
                    <x-filament::input.wrapper class="mt-1">
                        <x-filament::input.select x-model="mode" x-on:change="reset()">
                            <option value="spin">{{ __('naqsha.capture.mode_spin') }}</option>
                            <option value="gallery">{{ __('naqsha.capture.mode_gallery') }}</option>
                        </x-filament::input.select>
                    </x-filament::input.wrapper>
                </div>

                <div x-show="mode === 'spin'">
                    <label class="text-sm font-medium">{{ __('naqsha.capture.frame_count') }}</label>
                    <x-filament::input.wrapper class="mt-1">
                        <x-filament::input.select x-model.number="frameCount">
                            @foreach (SpinGenerator::FRAME_COUNT_OPTIONS as $option)
                                <option value="{{ $option }}" @selected($option === 24)>
                                    {{ __('naqsha.capture.frames_n', ['count' => $option]) }}
                                </option>
                            @endforeach
                        </x-filament::input.select>
                    </x-filament::input.wrapper>
                </div>

                <div x-show="mode === 'spin'" class="flex items-end">
                    <label class="flex items-center gap-2 text-sm">
                        <input type="checkbox" x-model="autoTrim"
                               class="fi-checkbox-input rounded border-gray-300 text-primary-600">
                        {{ __('naqsha.capture.auto_trim') }}
                    </label>
                </div>
            </div>

            <p x-show="mode === 'spin'" class="mt-3 text-xs text-gray-500">
                {{ __('naqsha.capture.auto_trim_help') }}
            </p>
        </x-filament::section>

        {{-- Camera --}}
        <x-filament::section :heading="__('naqsha.capture.camera')">
            {{-- Live viewfinder: needs HTTPS or localhost, so it is not always available. --}}
            <template x-if="cameraReady">
                <div class="space-y-4">
                    <div class="relative mx-auto aspect-square w-full max-w-md overflow-hidden rounded-xl bg-black">
                        <video x-ref="video" autoplay playsinline muted
                               class="h-full w-full object-cover"></video>

                        {{-- The first frame, held faintly over the live view, so every later
                             shot can be lined up against it. --}}
                        <img x-show="ghost && frames.length > 0" :src="frames[0]?.url" alt=""
                             class="pointer-events-none absolute inset-0 h-full w-full object-cover opacity-30">

                        <div class="pointer-events-none absolute inset-0 border-2 border-white/30"></div>

                        <div class="absolute inset-x-0 bottom-0 flex items-center justify-between bg-black/50 px-3 py-2 text-xs text-white">
                            <span x-text="`${frames.length} / ${mode === 'spin' ? frameCount : '—'}`"></span>
                            <span x-show="autoRunning" x-text="`${countdown}`" class="font-bold"></span>
                        </div>
                    </div>

                    <div class="flex flex-wrap items-center justify-center gap-3">
                        <x-filament::button x-on:click="shoot()" icon="heroicon-o-camera"
                                            x-bind:disabled="isFull()">
                            {{ __('naqsha.capture.shoot') }}
                        </x-filament::button>

                        <x-filament::button x-show="mode === 'spin'" color="gray"
                                            x-on:click="toggleAuto()"
                                            x-bind:disabled="isFull() && !autoRunning">
                            <span x-show="!autoRunning">{{ __('naqsha.capture.auto_start') }}</span>
                            <span x-show="autoRunning">{{ __('naqsha.capture.auto_stop') }}</span>
                        </x-filament::button>

                        <label class="flex items-center gap-2 text-sm">
                            <input type="checkbox" x-model="ghost"
                                   class="fi-checkbox-input rounded border-gray-300 text-primary-600">
                            {{ __('naqsha.capture.ghost') }}
                        </label>
                    </div>

                    <div x-show="mode === 'spin'" class="mx-auto max-w-xs">
                        <label class="text-xs text-gray-500">
                            {{ __('naqsha.capture.interval') }}:
                            <span x-text="interval"></span>s
                        </label>
                        <input type="range" min="1" max="8" step="1" x-model.number="interval"
                               class="w-full accent-primary-600">
                    </div>
                </div>
            </template>

            {{-- Fallback: the phone's own camera app through a file input. Works on plain
                 HTTP, where the browser refuses to hand a web page the live camera. --}}
            <template x-if="!cameraReady">
                <div class="space-y-4">
                    <div class="rounded-lg bg-amber-50 px-4 py-3 text-sm text-amber-800 dark:bg-amber-400/10 dark:text-amber-400">
                        <p x-text="cameraMessage"></p>
                        <p class="mt-1">{{ __('naqsha.capture.fallback_help') }}</p>
                    </div>

                    <input type="file" accept="image/*" capture="environment" multiple
                           x-ref="fileInput"
                           x-on:change="addFiles($event.target.files)"
                           class="block w-full text-sm file:me-3 file:rounded-lg file:border-0 file:bg-primary-600 file:px-4 file:py-2 file:text-white">

                    <p class="text-xs text-gray-500">{{ __('naqsha.capture.fallback_order') }}</p>
                </div>
            </template>
        </x-filament::section>

        {{-- Review --}}
        <x-filament::section :heading="__('naqsha.capture.review')" x-show="frames.length > 0">
            <div class="grid grid-cols-4 gap-2 sm:grid-cols-6 lg:grid-cols-8">
                <template x-for="(frame, index) in frames" :key="frame.id">
                    <div class="group relative aspect-square overflow-hidden rounded-lg border border-gray-200 dark:border-white/10">
                        <img :src="frame.url" alt="" class="h-full w-full object-cover">
                        <span class="absolute bottom-0 start-0 bg-black/60 px-1 text-[10px] text-white"
                              x-text="index + 1"></span>
                        <button type="button" x-on:click="removeFrame(index)"
                                class="absolute end-0 top-0 bg-danger-600 px-1.5 text-xs text-white opacity-0 transition group-hover:opacity-100 focus:opacity-100">
                            ×
                        </button>
                    </div>
                </template>
            </div>

            <div class="mt-4 flex flex-wrap items-center gap-3">
                <x-filament::button x-on:click="upload()" x-bind:disabled="uploading || frames.length === 0"
                                    icon="heroicon-o-cloud-arrow-up">
                    <span x-show="!uploading">{{ __('naqsha.capture.upload') }}</span>
                    <span x-show="uploading" x-text="`${uploadedCount} / ${frames.length}`"></span>
                </x-filament::button>

                <x-filament::button color="gray" x-on:click="reset()" x-bind:disabled="uploading">
                    {{ __('naqsha.capture.discard') }}
                </x-filament::button>

                <span class="text-xs text-gray-500" x-text="sizeLabel()"></span>
            </div>

            <div x-show="uploading" class="mt-3 h-2 w-full overflow-hidden rounded-full bg-gray-200 dark:bg-white/10">
                <div class="h-full rounded-full bg-primary-600 transition-all"
                     :style="`width: ${progress}%`"></div>
            </div>

            <p x-show="error" x-text="error"
               class="mt-3 rounded-lg bg-danger-50 px-3 py-2 text-sm text-danger-700 dark:bg-danger-400/10"></p>
        </x-filament::section>

        {{-- What is already published --}}
        <x-filament::section :heading="__('naqsha.capture.current')">
            @if ($existingFrames >= 2)
                <div class="flex flex-wrap items-center gap-6">
                    @if ($previewUrl)
                        <img src="{{ $previewUrl }}" alt="{{ $product->name }}"
                             class="h-40 w-40 rounded-xl border border-gray-200 object-contain dark:border-white/10">
                    @endif

                    <div class="text-sm">
                        <p>{{ __('naqsha.capture.current_frames', ['count' => $existingFrames]) }}</p>
                        <p class="mt-1 text-gray-500">{{ __('naqsha.capture.current_help') }}</p>
                    </div>
                </div>
            @else
                <p class="text-sm text-gray-500">{{ __('naqsha.capture.no_spin_yet') }}</p>
            @endif
        </x-filament::section>
    </div>

    @script
    <script>
        Alpine.data('captureStudio', (config) => ({
            mode: 'spin',
            frameCount: 24,
            autoTrim: true,
            ghost: true,
            interval: 3,

            frames: [],
            cameraReady: false,
            cameraMessage: '',
            stream: null,

            autoRunning: false,
            countdown: 0,
            timer: null,

            uploading: false,
            uploadedCount: 0,
            progress: 0,
            error: '',

            async init() {
                // getUserMedia is only handed out on a secure origin. Over plain HTTP on a
                // phone the live viewfinder is simply unavailable, so fall back rather than
                // leaving a dead screen.
                if (!window.isSecureContext || !navigator.mediaDevices?.getUserMedia) {
                    this.cameraMessage = config.strings.cameraBlocked;
                    return;
                }

                try {
                    this.stream = await navigator.mediaDevices.getUserMedia({
                        video: { facingMode: { ideal: 'environment' }, width: { ideal: 1920 }, height: { ideal: 1920 } },
                        audio: false,
                    });

                    this.cameraReady = true;
                    await this.$nextTick();
                    this.$refs.video.srcObject = this.stream;
                } catch (e) {
                    this.cameraMessage = config.strings.cameraDenied;
                }

                this.$watch('mode', () => this.stopAuto());
            },

            destroy() {
                this.stopAuto();
                this.stream?.getTracks().forEach((track) => track.stop());
            },

            isFull() {
                return this.mode === 'spin' && this.frames.length >= this.frameCount;
            },

            /** Square centre crop straight off the video, downscaled before it ever uploads. */
            async shoot() {
                if (this.isFull()) return;

                const video = this.$refs.video;
                const side = Math.min(video.videoWidth, video.videoHeight);
                const target = Math.min(side, 1400);

                const canvas = document.createElement('canvas');
                canvas.width = target;
                canvas.height = target;

                canvas.getContext('2d').drawImage(
                    video,
                    (video.videoWidth - side) / 2, (video.videoHeight - side) / 2, side, side,
                    0, 0, target, target,
                );

                const blob = await new Promise((resolve) => canvas.toBlob(resolve, 'image/jpeg', 0.82));

                this.pushFrame(blob);
                this.beep();

                if (this.isFull()) this.stopAuto();
            },

            pushFrame(blob) {
                this.frames.push({
                    id: `${Date.now()}-${Math.random().toString(36).slice(2)}`,
                    blob,
                    url: URL.createObjectURL(blob),
                });
            },

            /** Files chosen from the camera roll, downscaled the same way a live shot is. */
            async addFiles(fileList) {
                const files = Array.from(fileList).sort((a, b) => a.name.localeCompare(b.name, 'en', { numeric: true }));

                for (const file of files) {
                    if (this.isFull()) break;

                    const bitmap = await createImageBitmap(file);
                    const side = Math.min(bitmap.width, bitmap.height);
                    const target = Math.min(side, 1400);

                    const canvas = document.createElement('canvas');
                    canvas.width = target;
                    canvas.height = target;

                    canvas.getContext('2d').drawImage(
                        bitmap,
                        (bitmap.width - side) / 2, (bitmap.height - side) / 2, side, side,
                        0, 0, target, target,
                    );

                    bitmap.close();

                    const blob = await new Promise((resolve) => canvas.toBlob(resolve, 'image/jpeg', 0.82));
                    this.pushFrame(blob);
                }

                this.$refs.fileInput.value = '';
            },

            toggleAuto() {
                this.autoRunning ? this.stopAuto() : this.startAuto();
            },

            startAuto() {
                this.autoRunning = true;
                this.countdown = this.interval;

                this.timer = setInterval(() => {
                    this.countdown -= 1;

                    if (this.countdown <= 0) {
                        this.shoot();
                        this.countdown = this.interval;
                    }
                }, 1000);
            },

            stopAuto() {
                this.autoRunning = false;
                clearInterval(this.timer);
                this.timer = null;
            },

            /** A short tone, because in auto mode you are looking at the product, not the screen. */
            beep() {
                try {
                    const ctx = new (window.AudioContext || window.webkitAudioContext)();
                    const osc = ctx.createOscillator();
                    const gain = ctx.createGain();

                    osc.frequency.value = 880;
                    gain.gain.value = 0.05;
                    osc.connect(gain).connect(ctx.destination);
                    osc.start();
                    osc.stop(ctx.currentTime + 0.08);

                    setTimeout(() => ctx.close(), 200);
                } catch (e) { /* silence is fine */ }
            },

            removeFrame(index) {
                URL.revokeObjectURL(this.frames[index].url);
                this.frames.splice(index, 1);
            },

            reset() {
                this.stopAuto();
                this.frames.forEach((frame) => URL.revokeObjectURL(frame.url));
                this.frames = [];
                this.error = '';
                this.progress = 0;
                this.uploadedCount = 0;
            },

            sizeLabel() {
                const bytes = this.frames.reduce((total, frame) => total + frame.blob.size, 0);
                return `${(bytes / 1024 / 1024).toFixed(1)} MB`;
            },

            /** One request per frame, then one to assemble — see the controller for why. */
            async upload() {
                this.stopAuto();
                this.uploading = true;
                this.error = '';
                this.uploadedCount = 0;
                this.progress = 0;

                const session = `${Date.now()}-${Math.random().toString(36).slice(2, 10)}`;

                try {
                    for (const [index, frame] of this.frames.entries()) {
                        const body = new FormData();
                        body.append('session', session);
                        body.append('index', index);
                        body.append('frame', frame.blob, `frame-${index}.jpg`);

                        await this.post(config.frameUrl, body);

                        this.uploadedCount = index + 1;
                        // The last slice of the bar belongs to generating the spin itself.
                        this.progress = Math.round(((index + 1) / this.frames.length) * 90);
                    }

                    const body = new FormData();
                    body.append('session', session);
                    body.append('mode', this.mode);
                    body.append('auto_trim', this.autoTrim ? '1' : '0');

                    const result = await this.post(config.finalizeUrl, body);

                    this.progress = 100;
                    window.location.reload();

                    return result;
                } catch (e) {
                    this.error = e.message || config.strings.uploadFailed;
                } finally {
                    this.uploading = false;
                }
            },

            async post(url, body) {
                const response = await fetch(url, {
                    method: 'POST',
                    body,
                    headers: { 'X-CSRF-TOKEN': config.csrf, 'Accept': 'application/json' },
                    credentials: 'same-origin',
                });

                const payload = await response.json().catch(() => ({}));

                if (!response.ok) {
                    throw new Error(payload.message || config.strings.uploadFailed);
                }

                return payload;
            },
        }));
    </script>
    @endscript
</x-filament-panels::page>
