<x-filament-panels::page>
    {{-- Script untuk mem-bypass masalah kompilasi Tailwind di Laravel 11 / Filament v3 --}}
    <script src="https://unpkg.com/@tailwindcss/browser@4"></script>

    <form wire:submit="submit">
        <div class="space-y-6">
            
            {{-- Form Fields (Tanggal & Select Petugas) --}}
            <div>
                {{ $this->form }}
            </div>

            {{-- Card Utama Pemilihan Ruangan --}}
            <x-filament::section>
                <x-slot name="heading">
                    <div class="flex items-center gap-2">
                        <span>Pilih Ruangan</span>
                        @if($petugasGedung)
                            <span class="text-sm font-normal text-gray-500 dark:text-gray-400">
                                (Gedung {{ $petugasGedung }})
                            </span>
                        @endif
                    </div>
                </x-slot>

                <x-slot name="headerEnd">
                    <div class="flex items-center gap-2">
                        <x-filament::button size="sm" color="gray" wire:click="selectAllRuangan">
                            Pilih Semua
                        </x-filament::button>
                        <x-filament::button size="sm" color="gray" wire:click="deselectAllRuangan">
                            Batal Pilih
                        </x-filament::button>
                    </div>
                </x-slot>

                <div class="space-y-6">
                    {{-- Banner Informasi Gedung --}}
                    @if($petugasGedung)
                        <div class="flex items-start gap-3 p-4 bg-primary-50 dark:bg-primary-950/40 rounded-xl border border-primary-200 dark:border-primary-800/60 text-primary-800 dark:text-primary-300">
                            <x-heroicon-o-building-office-2 class="text-primary-600 dark:text-primary-400 shrink-0" style="width: 24px; height: 24px;" />
                            <div class="text-sm leading-relaxed">
                                Petugas bertanggung jawab di <strong class="font-semibold text-gray-900 dark:text-white">Gedung {{ $petugasGedung }}</strong>. 
                                <span class="block text-xs text-gray-600 dark:text-gray-400 mt-0.5">Hanya ruangan di gedung ini yang akan dijadwalkan.</span>
                            </div>
                        </div>
                    @endif

                    @php
                        if($petugasGedung) {
                            $ruanganList = \App\Models\RuangKelas::where('gedung', $petugasGedung)->get();
                        } else {
                            $ruanganList = \App\Models\RuangKelas::all();
                        }
                    @endphp

                    {{-- Grid Checkbox Ruangan --}}
                    <div class="grid grid-cols-1 sm:grid-cols-2 md:grid-cols-3 lg:grid-cols-4 gap-4">
                        @forelse($ruanganList as $ruang)
                            @php
                                $isSelected = in_array($ruang->id, $selectedRuangan);
                            @endphp
                            <label class="group relative flex items-start gap-3 p-4 rounded-xl border cursor-pointer transition-all duration-200 select-none bg-white dark:bg-gray-900
                                    {{ $isSelected 
                                        ? 'border-primary-600 ring-1 ring-primary-600 dark:border-primary-500 dark:ring-primary-500 bg-primary-50/30 dark:bg-primary-950/20' 
                                        : 'border-gray-200 dark:border-gray-800 hover:border-gray-300 dark:hover:border-gray-700 hover:bg-gray-50 dark:hover:bg-gray-800/50' }}">
                                
                                <div class="flex items-center h-5">
                                    <input type="checkbox" wire:model.live="selectedRuangan" value="{{ $ruang->id }}" class="w-4 h-4 rounded border-gray-300 text-primary-600 focus:ring-primary-500 dark:border-gray-700 dark:bg-gray-800" />
                                </div>
                                <div class="flex-1 min-w-0 -mt-0.5">
                                    <div class="text-sm font-semibold text-gray-900 dark:text-white truncate group-hover:text-primary-600 dark:group-hover:text-primary-400 transition-colors">
                                        {{ $ruang->nama_ruangan }}
                                    </div>
                                    <div class="text-xs text-gray-500 dark:text-gray-400 truncate mt-1">
                                        Gedung {{ $ruang->gedung }}
                                    </div>
                                </div>
                            </label>
                        @empty
                            <div class="col-span-full flex flex-col items-center justify-center py-12 px-4 border-2 border-dashed border-gray-200 dark:border-gray-800 rounded-xl text-center">
                                <x-heroicon-o-building-office class="text-gray-400 dark:text-gray-600 mb-3" style="width: 40px; height: 40px;" />
                                <p class="text-sm font-medium text-gray-500 dark:text-gray-400">Tidak ada ruangan di gedung ini</p>
                            </div>
                        @endforelse
                    </div>

                    {{-- Footer Status Seleksi Ruangan --}}
                    @if(count($selectedRuangan) > 0)
                        <div class="pt-4 border-t border-gray-100 dark:border-gray-800 flex items-center justify-between text-sm text-gray-600 dark:text-gray-400">
                            <div>
                                <span class="inline-flex items-center px-3 py-1 rounded-full text-xs font-medium bg-primary-50 text-primary-700 dark:bg-primary-950/60 dark:text-primary-300 border border-primary-200 dark:border-primary-900">
                                    {{ count($selectedRuangan) }} ruangan dipilih
                                </span>
                            </div>
                        </div>
                    @endif
                </div>
            </x-filament::section>

            {{-- Tombol Submit Form --}}
            <div class="flex justify-end pt-2">
                <x-filament::button type="submit" size="lg" icon="heroicon-m-calendar-days" :disabled="count($selectedRuangan) === 0">
                    Jadwalkan Semua Ruangan
                </x-filament::button>
            </div>
        </div>
    </form>
</x-filament-panels::page>