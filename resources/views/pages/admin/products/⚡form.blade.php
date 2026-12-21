<?php

use App\Models\Category;
use App\Models\Product;
use App\Models\ProductImage;
use Flux\Flux;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Locked;
use Livewire\Attributes\Title;
use Livewire\Component;
use Livewire\WithFileUploads;

new #[Layout('layouts.admin')] #[Title('Produk')] class extends Component {
    use WithFileUploads;

    private const MAX_EXTRA = 5;

    #[Locked]
    public ?int $productId = null;

    #[Locked]
    public ?string $currentImageUrl = null;

    /** @var array<int, int> id foto tambahan yang akan dihapus saat disimpan */
    #[Locked]
    public array $removedIds = [];

    public string $category_id = '';
    public string $name = '';
    public string $description = '';
    public string $price = '';
    public string $discount_type = '';
    public string $discount_value = '';
    public string $discount_starts_on = '';
    public string $discount_ends_on = '';
    public string $stock = '0';
    public bool $is_featured = false;
    public bool $is_active = true;
    public $image = null;

    /** Pilihan file terbaru dari input; langsung dipindah ke $photos. */
    public $newPhotos = [];

    /** Antrean foto tambahan yang belum disimpan. */
    public array $photos = [];

    public function mount(?Product $product = null): void
    {
        if (! $product?->exists) {
            return;
        }

        $this->productId = $product->id;
        $this->category_id = (string) $product->category_id;
        $this->name = $product->name;
        $this->description = $product->description ?? '';
        $this->price = (string) $product->price;
        $this->discount_type = $product->discount_type ?? '';
        $this->discount_value = $product->discount_value === null ? '' : (string) $product->discount_value;
        $this->discount_starts_on = $product->discount_starts_on === null ? '' : substr($product->discount_starts_on, 0, 10);
        $this->discount_ends_on = $product->discount_ends_on === null ? '' : substr($product->discount_ends_on, 0, 10);
        $this->stock = (string) $product->stock;
        $this->is_featured = $product->is_featured;
        $this->is_active = $product->is_active;
        $this->currentImageUrl = $product->imageUrl();
    }

    /**
     * @return array<string, array<int, mixed>>
     */
    protected function rules(): array
    {
        $endRules = ['nullable', 'date_format:Y-m-d'];

        if (filled($this->discount_starts_on)) {
            $endRules[] = 'after_or_equal:discount_starts_on';
        }

        return [
            'category_id' => ['required', 'exists:categories,id'],
            'name' => ['required', 'string', 'max:150'],
            'description' => ['nullable', 'string', 'max:5000'],
            'price' => ['required', 'integer', 'min:0', 'max:999999999'],
            'discount_type' => ['nullable', Rule::in([Product::DISCOUNT_PERCENT, Product::DISCOUNT_FIXED])],
            'discount_value' => [
                Rule::requiredIf(fn () => $this->discount_type !== ''),
                'nullable',
                'integer',
                'min:1',
                function (string $attribute, mixed $value, \Closure $fail): void {
                    if ($this->discount_type === Product::DISCOUNT_PERCENT && (int) $value > 90) {
                        $fail('Diskon persen maksimal 90%.');
                    }

                    if ($this->discount_type === Product::DISCOUNT_FIXED && (int) $value >= (int) $this->price) {
                        $fail('Potongan harus lebih kecil dari harga produk.');
                    }
                },
            ],
            'discount_starts_on' => ['nullable', 'date_format:Y-m-d'],
            'discount_ends_on' => $endRules,
            'stock' => ['required', 'integer', 'min:0', 'max:1000000'],
            'is_featured' => ['boolean'],
            'is_active' => ['boolean'],
            'image' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
            'photos' => ['array'],
            'photos.*' => ['image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
        ];
    }

    /**
     * @return array<string, string>
     */
    protected function validationAttributes(): array
    {
        return [
            'discount_type' => 'jenis diskon',
            'discount_value' => 'besar diskon',
            'discount_starts_on' => 'tanggal mulai',
            'discount_ends_on' => 'tanggal selesai',
        ];
    }

    /**
     * Harga setelah diskon untuk pratinjau di form; null bila belum lengkap.
     */
    public function previewPrice(): ?int
    {
        if ($this->discount_type === '' || ! ctype_digit($this->discount_value) || ! ctype_digit($this->price)) {
            return null;
        }

        $price = (int) $this->price;

        return $price - Product::calculateDiscount($price, $this->discount_type, (int) $this->discount_value);
    }

    /**
     * Validasi gambar segera setelah dipilih, sebelum disimpan.
     */
    public function updatedImage(): void
    {
        $this->validateOnly('image');
    }

    /**
     * Foto tambahan yang baru dipilih divalidasi, lalu dimasukkan ke antrean
     * selama masih ada tempat (maksimal 5 foto tambahan per produk).
     */
    public function updatedNewPhotos(): void
    {
        $this->resetErrorBag('newPhotos');

        $incoming = is_array($this->newPhotos) ? array_values($this->newPhotos) : [$this->newPhotos];
        $this->newPhotos = $incoming;

        try {
            $this->validate(
                ['newPhotos.*' => ['image', 'mimes:jpg,jpeg,png,webp', 'max:2048']],
                [],
                ['newPhotos.*' => 'foto'],
            );
        } catch (ValidationException $e) {
            // File yang salah tidak dimasukkan; pesan kesalahannya disimpan agar tampil di form.
            $this->setErrorBag($e->validator->errors());
            $this->newPhotos = [];

            return;
        }

        $room = $this->remaining();

        foreach ($incoming as $index => $file) {
            if ($index >= $room) {
                $this->addError('newPhotos', 'Maksimal '.self::MAX_EXTRA.' foto tambahan per produk.');
                break;
            }

            $this->photos[] = $file;
        }

        $this->newPhotos = [];
    }

    /**
     * Sisa tempat untuk foto tambahan.
     */
    public function remaining(): int
    {
        return max(0, self::MAX_EXTRA - $this->existingImages->count() - count($this->photos));
    }

    public function removeQueued(int $index): void
    {
        unset($this->photos[$index]);

        $this->photos = array_values($this->photos);
        $this->resetErrorBag('newPhotos');
    }

    public function removeExisting(int $id): void
    {
        if ($this->existingImages->contains('id', $id)) {
            $this->removedIds[] = $id;
        }

        unset($this->existingImages);
        $this->resetErrorBag('newPhotos');
    }

    #[Computed]
    public function categories(): Collection
    {
        return Category::orderBy('name')->get(['id', 'name']);
    }

    /**
     * Foto tambahan yang sudah tersimpan dan belum ditandai untuk dihapus.
     *
     * @return Collection<int, ProductImage>
     */
    #[Computed]
    public function existingImages(): Collection
    {
        if (! $this->productId) {
            return new Collection();
        }

        return ProductImage::query()
            ->where('product_id', $this->productId)
            ->whereNotIn('id', $this->removedIds)
            ->orderBy('position')
            ->orderBy('id')
            ->get();
    }

    public function save(): void
    {
        $validated = $this->validate();

        if ($this->existingImages->count() + count($this->photos) > self::MAX_EXTRA) {
            $this->addError('newPhotos', 'Maksimal '.self::MAX_EXTRA.' foto tambahan per produk.');

            return;
        }

        $product = $this->productId ? Product::findOrFail($this->productId) : new Product();
        $oldImage = $product->image_path;

        $hasDiscount = $this->discount_type !== '';

        $data = [
            'category_id' => (int) $validated['category_id'],
            'name' => trim($validated['name']),
            'description' => ($validated['description'] ?? null) ?: null,
            'price' => (int) $validated['price'],
            'discount_type' => $hasDiscount ? $this->discount_type : null,
            'discount_value' => $hasDiscount ? (int) $this->discount_value : null,
            'discount_starts_on' => $hasDiscount && filled($this->discount_starts_on) ? $this->discount_starts_on : null,
            'discount_ends_on' => $hasDiscount && filled($this->discount_ends_on) ? $this->discount_ends_on : null,
            'stock' => (int) $validated['stock'],
            'is_featured' => $validated['is_featured'],
            'is_active' => $validated['is_active'],
        ];

        if (! $product->exists) {
            $data['slug'] = Product::uniqueSlug($data['name']);
        }

        if ($this->image) {
            $data['image_path'] = $this->image->store('products', 'public');
        }

        $product->fill($data)->save();

        if ($this->image && $oldImage) {
            Storage::disk('public')->delete($oldImage);
        }

        // Hapus foto tambahan yang ditandai (hanya milik produk ini).
        foreach ($product->images()->whereIn('id', $this->removedIds)->get() as $removed) {
            Storage::disk('public')->delete($removed->path);
            $removed->delete();
        }

        // Simpan antrean foto baru setelah foto yang sudah ada.
        $position = (int) $product->images()->max('position');

        foreach ($this->photos as $photo) {
            $product->images()->create([
                'path' => $photo->store('products', 'public'),
                'position' => ++$position,
            ]);
        }

        Flux::toast(
            variant: 'success',
            text: $this->productId ? 'Produk berhasil diperbarui.' : 'Produk berhasil ditambahkan.',
        );

        $this->redirectRoute('admin.products.index', navigate: true);
    }
}; ?>

<section class="w-full">
    <form wire:submit="save" novalidate>
        <div class="grid gap-6 lg:grid-cols-3">
            <div class="space-y-6 lg:col-span-2">
                <x-admin.panel
                    :title="$productId ? 'Edit Produk' : 'Tambah Produk'"
                    description="Isi informasi produk dengan lengkap."
                >
                    <div class="space-y-6">
                        <flux:input wire:model="name" label="Nama produk" type="text" autofocus />

                        <flux:field>
                            <flux:label>Kategori</flux:label>
                            <x-admin.select wire:model="category_id">
                                <option value="">Pilih kategori</option>
                                @foreach ($this->categories as $option)
                                    <option value="{{ $option->id }}">{{ $option->name }}</option>
                                @endforeach
                            </x-admin.select>
                            <flux:error name="category_id" />
                        </flux:field>

                        <div class="grid gap-6 sm:grid-cols-2">
                            <flux:input wire:model.live.debounce.300ms="price" label="Harga (Rp)" type="number" inputmode="numeric" placeholder="Contoh: 150000" />
                            <flux:input wire:model="stock" label="Stok" type="number" inputmode="numeric" />
                        </div>

                        <flux:textarea wire:model="description" label="Deskripsi" rows="6" />
                    </div>
                </x-admin.panel>

                <x-admin.panel title="Diskon" description="Opsional. Harga coret dan lencana tampil otomatis di toko selama diskon aktif.">
                    <div class="space-y-6">
                        <flux:field>
                            <flux:label>Jenis diskon</flux:label>
                            <x-admin.select wire:model.live="discount_type">
                                <option value="">Tanpa diskon</option>
                                <option value="percent">Persen (%)</option>
                                <option value="fixed">Nominal (Rp)</option>
                            </x-admin.select>
                            <flux:error name="discount_type" />
                        </flux:field>

                        @if ($discount_type !== '')
                            <div class="grid gap-6 sm:grid-cols-2">
                                <flux:input
                                    wire:model.live.debounce.300ms="discount_value"
                                    :label="$discount_type === 'percent' ? 'Besar diskon (%)' : 'Potongan (Rp)'"
                                    type="number"
                                    inputmode="numeric"
                                    min="1"
                                />

                                <div>
                                    <div class="text-sm font-medium text-zinc-800 dark:text-white">Harga setelah diskon</div>
                                    <div class="mt-2 text-lg font-semibold text-blue-800 dark:text-blue-400">
                                        {{ $this->previewPrice() !== null ? \App\Support\Rupiah::format($this->previewPrice()) : '-' }}
                                    </div>
                                </div>
                            </div>

                            <div class="grid gap-6 sm:grid-cols-2">
                                <flux:input wire:model="discount_starts_on" label="Mulai tanggal (opsional)" type="date" />
                                <flux:input wire:model="discount_ends_on" label="Sampai tanggal (opsional)" type="date" />
                            </div>

                            <flux:text class="text-xs">
                                Kosongkan tanggal bila diskon berlaku terus. Tanggal dihitung menurut WIB, dan tanggal selesai berlaku sampai akhir harinya.
                            </flux:text>
                        @endif
                    </div>
                </x-admin.panel>
            </div>

            <div class="space-y-6">
                <x-admin.panel title="Foto Utama">
                    <div class="space-y-4">
                        <div class="flex aspect-square items-center justify-center overflow-hidden rounded-lg bg-zinc-100 dark:bg-zinc-800">
                            @if ($image && ! $errors->has('image'))
                                <img src="{{ $image->temporaryUrl() }}" alt="Pratinjau gambar" class="size-full object-cover">
                            @elseif ($currentImageUrl)
                                <img src="{{ $currentImageUrl }}" alt="Gambar produk saat ini" class="size-full object-cover">
                            @else
                                <flux:icon name="photo" class="size-12 text-zinc-400" />
                            @endif
                        </div>

                        <flux:field>
                            <input
                                type="file"
                                wire:model="image"
                                accept="image/png,image/jpeg,image/webp"
                                class="block w-full text-sm text-zinc-600 file:me-3 file:rounded-lg file:border-0 file:bg-zinc-100 file:px-3 file:py-2 file:text-sm file:font-medium file:text-zinc-700 hover:file:bg-zinc-200 dark:text-zinc-300 dark:file:bg-zinc-700 dark:file:text-zinc-100"
                            >
                            <flux:text class="text-xs">JPG, PNG, atau WebP. Maksimal 2 MB.</flux:text>
                            <div wire:loading wire:target="image" class="text-sm text-zinc-500">Mengunggah...</div>
                            <flux:error name="image" />
                        </flux:field>
                    </div>
                </x-admin.panel>

                <x-admin.panel title="Foto Tambahan" description="Tampil sebagai galeri di halaman produk. Maksimal 5 foto.">
                    <div class="space-y-4">
                        @if ($this->existingImages->isNotEmpty() || $photos !== [])
                            <div class="grid grid-cols-3 gap-3">
                                @foreach ($this->existingImages as $existing)
                                    <div class="relative aspect-square overflow-hidden rounded-lg bg-zinc-100 dark:bg-zinc-800" wire:key="existing-{{ $existing->id }}">
                                        <img src="{{ $existing->url() }}" alt="Foto tambahan" class="size-full object-cover">
                                        <button
                                            type="button"
                                            wire:click="removeExisting({{ $existing->id }})"
                                            aria-label="Hapus foto"
                                            class="absolute end-1 top-1 flex size-6 items-center justify-center rounded-full bg-black/60 text-white hover:bg-red-600"
                                        >
                                            <flux:icon name="x-mark" class="size-4" />
                                        </button>
                                    </div>
                                @endforeach

                                @foreach ($photos as $index => $photo)
                                    <div class="relative aspect-square overflow-hidden rounded-lg bg-zinc-100 ring-2 ring-blue-300 dark:bg-zinc-800" wire:key="queued-{{ $index }}-{{ $photo->getFilename() }}">
                                        <img src="{{ $photo->temporaryUrl() }}" alt="Pratinjau foto baru" class="size-full object-cover">
                                        <button
                                            type="button"
                                            wire:click="removeQueued({{ $index }})"
                                            aria-label="Batalkan foto"
                                            class="absolute end-1 top-1 flex size-6 items-center justify-center rounded-full bg-black/60 text-white hover:bg-red-600"
                                        >
                                            <flux:icon name="x-mark" class="size-4" />
                                        </button>
                                    </div>
                                @endforeach
                            </div>

                            @if ($photos !== [])
                                <flux:text class="text-xs">Foto berbingkai biru baru tersimpan setelah kamu klik Simpan.</flux:text>
                            @endif
                        @endif

                        @if ($this->remaining() > 0)
                            <flux:field>
                                <input
                                    type="file"
                                    wire:model="newPhotos"
                                    multiple
                                    accept="image/png,image/jpeg,image/webp"
                                    class="block w-full text-sm text-zinc-600 file:me-3 file:rounded-lg file:border-0 file:bg-zinc-100 file:px-3 file:py-2 file:text-sm file:font-medium file:text-zinc-700 hover:file:bg-zinc-200 dark:text-zinc-300 dark:file:bg-zinc-700 dark:file:text-zinc-100"
                                >
                                <flux:text class="text-xs">Bisa pilih beberapa sekaligus. Sisa tempat: {{ $this->remaining() }}. Maksimal 2 MB per foto.</flux:text>
                                <div wire:loading wire:target="newPhotos" class="text-sm text-zinc-500">Mengunggah...</div>
                            </flux:field>
                        @else
                            <flux:text class="text-xs">Batas 5 foto tambahan tercapai. Hapus salah satu untuk menambah yang baru.</flux:text>
                        @endif

                        @error('newPhotos')
                            <flux:text class="text-sm text-red-600">{{ $message }}</flux:text>
                        @enderror

                        @foreach ($errors->get('newPhotos.*') as $messages)
                            @foreach ($messages as $message)
                                <flux:text class="text-sm text-red-600">{{ $message }}</flux:text>
                            @endforeach
                        @endforeach

                        @foreach ($errors->get('photos.*') as $messages)
                            @foreach ($messages as $message)
                                <flux:text class="text-sm text-red-600">{{ $message }}</flux:text>
                            @endforeach
                        @endforeach
                    </div>
                </x-admin.panel>

                <x-admin.panel title="Pengaturan">
                    <div class="space-y-4">
                        <flux:checkbox wire:model="is_active" label="Produk aktif" description="Produk nonaktif tidak tampil di toko." />
                        <flux:checkbox wire:model="is_featured" label="Produk unggulan" description="Ditampilkan di bagian unggulan beranda." />
                    </div>
                </x-admin.panel>
            </div>
        </div>

        <div class="mt-6 flex items-center gap-3">
            <flux:button type="submit" variant="primary" wire:loading.attr="disabled" wire:target="save">Simpan</flux:button>
            <flux:button :href="route('admin.products.index')" wire:navigate>Batal</flux:button>
        </div>
    </form>
</section>