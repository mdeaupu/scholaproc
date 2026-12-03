<div>
    <x-mary-header title="Manajemen Sumber Dana"
        subtitle="Kelola sumber dana yang dapat digunakan dalam pengajuan pengadaan." />

    <div class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-3 gap-4 mb-6">
        <div class="bg-white rounded-xl border border-gray-100 shadow-sm p-5 flex items-center gap-4">
            <span
                class="shrink-0 w-12 h-12 rounded-full bg-[#0046FF]/10 text-[#0046FF] flex items-center justify-center">
                <x-mary-icon name="o-banknotes" class="w-6 h-6" />
            </span>
            <div class="min-w-0">
                <p class="text-sm text-gray-500">Total Sumber Dana</p>
                <p class="text-2xl sm:text-3xl font-extrabold text-gray-900 leading-tight mt-0.5">{{ $stats['total'] }}
                </p>
                <p class="text-xs text-gray-400 mt-1">{{ $stats['active'] }} aktif | {{ $stats['inactive'] }} nonaktif
                </p>
            </div>
        </div>

        <div class="bg-white rounded-xl border border-gray-100 shadow-sm p-5 flex items-center gap-4">
            <span class="shrink-0 w-12 h-12 rounded-full bg-green-100 text-green-600 flex items-center justify-center">
                <x-mary-icon name="o-check-circle" class="w-6 h-6" />
            </span>
            <div class="min-w-0">
                <p class="text-sm text-gray-500">Sumber Dana Aktif</p>
                <p class="text-2xl sm:text-3xl font-extrabold text-gray-900 leading-tight mt-0.5">{{ $stats['active'] }}
                </p>
            </div>
        </div>

        <div class="bg-white rounded-xl border border-gray-100 shadow-sm p-5 flex items-center gap-4">
            <span class="shrink-0 w-12 h-12 rounded-full bg-red-100 text-red-500 flex items-center justify-center">
                <x-mary-icon name="o-x-circle" class="w-6 h-6" />
            </span>
            <div class="min-w-0">
                <p class="text-sm text-gray-500">Sumber Dana Nonaktif</p>
                <p class="text-2xl sm:text-3xl font-extrabold text-gray-900 leading-tight mt-0.5">
                    {{ $stats['inactive'] }}</p>
            </div>
        </div>
    </div>

    <x-mary-card shadow class="mb-6">
        <div class="flex flex-wrap items-center gap-3">
            <x-mary-input placeholder="Cari nama sumber dana..." wire:model.live.debounce.300ms="search"
                icon="o-magnifying-glass" class="w-full sm:w-80 lg:w-[28rem]" />
            <x-mary-select wire:model.live="filterStatus" :options="[
                ['id' => '', 'name' => 'Semua'],
                ['id' => 'active', 'name' => 'Aktif'],
                ['id' => 'inactive', 'name' => 'Nonaktif'],
            ]" class="w-full sm:w-44" />
            <x-mary-button label="Tambah Sumber Dana" icon="o-plus" wire:click="openModal"
                class="bg-[#0046FF] hover:bg-[#0046FF]/90 text-white border-none w-full sm:w-auto sm:ml-auto" />
        </div>
    </x-mary-card>

    <x-mary-card title="Daftar Sumber Dana" separator shadow>
        <x-mary-table :headers="$headers" :rows="$sources" :sort-by="$sortBy" container-class="overflow-visible" class="w-full">
            @scope('cell_row_no', $source)
                <span class="text-sm text-gray-400">{{ $source->row_no }}</span>
            @endscope
            @scope('cell_name', $source)
                <span class="text-sm font-medium text-gray-800">{{ $source->name }}</span>
            @endscope
            @scope('cell_is_active', $source)
                @if ($source->is_active)
                    <x-mary-badge value="Aktif" class="bg-green-100 text-green-700 border-none badge-sm font-semibold" />
                @else
                    <x-mary-badge value="Nonaktif" class="bg-red-100 text-red-600 border-none badge-sm font-semibold" />
                @endif
            @endscope
            @scope('cell_actions', $source)
                <div class="flex items-center justify-end gap-1.5">
                    <x-mary-button icon="o-pencil-square" title="Edit Sumber Dana"
                        wire:click="openModal({{ $source->id }})"
                        class="btn-ghost btn-sm btn-square text-gray-400 hover:text-[#0046FF]" />
                    <x-mary-button :title="$source->is_active ? 'Nonaktifkan' : 'Aktifkan'" :icon="$source->is_active ? 'o-eye-slash' : 'o-eye'"
                        wire:click="toggleActive({{ $source->id }})"
                        class="btn-ghost btn-sm btn-square text-gray-400 hover:text-[#0046FF]" />
                    <x-mary-button title="Hapus" icon="o-trash"
                        wire:click="delete({{ $source->id }})" wire:confirm="Yakin ingin menghapus sumber dana ini?"
                        class="btn-ghost btn-sm btn-square text-red-500 hover:bg-red-50" />
                </div>
            @endscope
        </x-mary-table>

        @if ($sources->total() > 0)
            <div class="mt-4">{{ $sources->links('pagination.table', ['label' => 'sumber dana']) }}</div>
        @endif
    </x-mary-card>

    <x-mary-modal wire:model="modal" :title="$fundingSource?->exists ? 'Edit Sumber Dana' : 'Tambah Sumber Dana'" class="backdrop-blur text-black" box-class="max-w-2xl"
        title-class="text-[#0046FF]">
        <x-mary-form wire:submit="save" class="space-y-4">
            <x-mary-input label="Nama Sumber Dana" wire:model="nama_sumber_dana" required maxlength="100" />
            <label class="flex items-center gap-3 cursor-pointer">
                <input type="checkbox" wire:model="is_active" class="toggle toggle-success" />
                <span class="text-sm font-medium text-gray-700">Sumber dana aktif</span>
            </label>
            <x-slot:actions>
                <x-mary-button label="Batal" wire:click="$set('modal', false)" class="btn-ghost" />
                <x-mary-button label="Simpan" icon="o-check" type="submit" spinner="save"
                    class="bg-[#0046FF] hover:bg-[#0046FF]/90 text-white border-none" />
            </x-slot:actions>
        </x-mary-form>
    </x-mary-modal>
</div>
