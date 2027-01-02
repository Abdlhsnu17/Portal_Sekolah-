@extends('layouts.admin')

@section('title', 'Galeri')

@section('content')
    <div class="grid gap-6 lg:grid-cols-4">
        <div class="lg:col-span-1">
            <form method="POST" action="{{ $editing ? route('admin.galleries.update', $editing) : route('admin.galleries.store') }}" enctype="multipart/form-data"
                  class="space-y-4 rounded-2xl border border-slate-200 bg-white p-5 shadow-card">
                @csrf
                @if ($editing) @method('PUT') @endif
                <div class="flex items-center justify-between gap-2">
                    <h2 class="text-base font-bold text-brand-950">{{ $editing ? 'Edit Foto' : 'Tambah Foto' }}</h2>
                    @if ($editing)<a href="{{ route('admin.galleries.index', request()->only('kategori')) }}" class="text-xs font-semibold text-slate-500 hover:text-brand-700">Batal</a>@endif
                </div>

                <x-form.input name="judul" label="Judul" required :value="old('judul', $editing?->judul)" />
                <x-form.select name="kategori" label="Kategori" required
                               :options="collect(\App\Models\Gallery::KATEGORI)->mapWithKeys(fn ($k) => [$k => ucfirst($k)])" :value="old('kategori', $editing?->kategori)" />
                <x-form.textarea name="deskripsi" label="Deskripsi" rows="2" :value="old('deskripsi', $editing?->deskripsi)" />

                <div>
                    <label for="gambar" class="block text-sm font-medium text-slate-700">Foto @unless($editing)<span class="text-rose-500">*</span>@endunless</label>
                    @if ($editing && \Illuminate\Support\Facades\Storage::disk('public')->exists($editing->path))<img src="{{ asset('storage/' . $editing->path) }}" alt="{{ $editing->judul }}" class="mt-2 mb-2 h-24 w-full rounded-lg object-cover">@endif
                    <input type="file" name="gambar" id="gambar" @required(! $editing) accept=".jpg,.jpeg,.png,.webp"
                           class="mt-1.5 w-full rounded-lg border border-slate-200 px-3 py-2 text-sm file:mr-3 file:rounded-md file:border-0 file:bg-brand-50 file:px-3 file:py-1.5 file:text-sm file:font-semibold file:text-brand-800">
                    <p class="mt-1 text-xs text-slate-500">{{ $editing ? 'Pilih file hanya jika ingin mengganti foto. ' : '' }}JPG/PNG/WEBP, maksimal 2 MB.</p>
                    @error('gambar')<p class="mt-1 text-xs text-rose-600">{{ $message }}</p>@enderror
                </div>

                <button class="w-full rounded-lg bg-brand-700 px-4 py-2.5 text-sm font-semibold text-white transition hover:bg-brand-800">
                    {{ $editing ? 'Simpan Perubahan' : 'Unggah Foto' }}
                </button>
            </form>
        </div>

        <div class="lg:col-span-3">
            <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-card">
                <div class="flex flex-wrap items-center justify-between gap-3">
                    <h2 class="text-base font-bold text-brand-950">Koleksi Foto ({{ $items->total() }})</h2>
                    <div class="flex flex-wrap gap-2">
                        <a href="{{ route('admin.galleries.index') }}"
                           class="rounded-lg px-3 py-1.5 text-sm font-medium transition {{ ! $filterKategori ? 'bg-brand-700 text-white' : 'bg-slate-100 text-slate-600 hover:bg-slate-200' }}">
                            Semua
                        </a>
                        @foreach (\App\Models\Gallery::KATEGORI as $kategori)
                            <a href="{{ route('admin.galleries.index', ['kategori' => $kategori]) }}"
                               class="rounded-lg px-3 py-1.5 text-sm font-medium capitalize transition {{ $filterKategori === $kategori ? 'bg-brand-700 text-white' : 'bg-slate-100 text-slate-600 hover:bg-slate-200' }}">
                                {{ $kategori }}
                            </a>
                        @endforeach
                    </div>
                </div>

                <div class="mt-5 grid grid-cols-2 gap-4 sm:grid-cols-3 lg:grid-cols-4">
                    @forelse ($items as $foto)
                        <figure class="overflow-hidden rounded-xl border border-slate-200">
                            <div class="aspect-4/3 bg-slate-100">
                                @if (\Illuminate\Support\Facades\Storage::disk('public')->exists($foto->path))
                                    <img src="{{ asset('storage/' . $foto->path) }}" alt="{{ $foto->judul }}" class="size-full object-cover">
                                @else
                                    <div class="grid size-full place-items-center text-slate-400"><x-icon name="photo" class="size-10" /></div>
                                @endif
                            </div>
                            <figcaption class="p-3">
                                <p class="truncate text-sm font-semibold text-brand-950">{{ $foto->judul }}</p>
                                <p class="mt-0.5 text-xs capitalize text-slate-500">{{ $foto->kategori }}</p>
                                <div class="mt-2 flex gap-1">
                                <a href="{{ route('admin.galleries.index', array_filter(['kategori' => $filterKategori, 'edit' => $foto->id])) }}" aria-label="Edit foto {{ $foto->judul }}" title="Edit" class="inline-flex size-9 items-center justify-center rounded-lg text-brand-700 transition hover:bg-brand-50 hover:text-brand-900 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-brand-500">
                                    <x-icon name="pencil" class="size-5" />
                                </a>
                                <form method="POST" action="{{ route('admin.galleries.destroy', $foto) }}" data-confirm-delete>
                                    @csrf @method('DELETE')
                                    <button aria-label="Hapus foto {{ $foto->judul }}" title="Hapus" class="inline-flex size-9 items-center justify-center rounded-lg text-rose-600 transition hover:bg-rose-50 hover:text-rose-800 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-rose-500">
                                        <x-icon name="trash" class="size-5" />
                                    </button>
                                </form>
                                </div>
                            </figcaption>
                        </figure>
                    @empty
                        <p class="col-span-full rounded-xl border border-dashed border-slate-300 p-12 text-center text-sm text-slate-500">
                            Belum ada foto pada kategori ini.
                        </p>
                    @endforelse
                </div>

                <div class="mt-6">{{ $items->links() }}</div>
            </div>
        </div>
    </div>
@endsection
