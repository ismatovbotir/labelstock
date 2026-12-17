<?php

declare(strict_types=1);

namespace App\Livewire\Admin\Super;

use App\Enums\SaleMode;
use App\Models\Category;
use App\Models\GalleryImage;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithFileUploads;
use Livewire\WithPagination;

/** Super admin: the site image gallery (product photos for printers, PDAs, scanners…). */
#[Layout('components.layouts.admin')]
class Gallery extends Component
{
    use WithFileUploads, WithPagination;

    /** @var array<int, \Livewire\Features\SupportFileUploads\TemporaryUploadedFile> */
    public array $photos = [];

    public string $title = '';

    public string $category_id = '';

    #[Url]
    public string $filter = '';

    #[Url]
    public string $search = '';

    public ?string $notice = null;

    public function mount(): void
    {
        $this->authorize('manage-catalog');
    }

    public function updating(string $name): void
    {
        if (in_array($name, ['filter', 'search'], true)) {
            $this->resetPage();
        }
    }

    public function upload(): void
    {
        $this->authorize('manage-catalog');
        $this->validate([
            'photos' => ['required', 'array', 'min:1', 'max:20'],
            'photos.*' => ['image', 'mimes:png,jpg,jpeg,webp', 'max:2048', 'dimensions:min_width=200,min_height=200,max_width=6000,max_height=6000'],
            'title' => ['required', 'string', 'max:150'],
            'category_id' => ['nullable', 'integer', 'exists:categories,id'],
        ], [], ['title' => __('Model / title'), 'photos' => __('Photos')]);

        foreach ($this->photos as $photo) {
            GalleryImage::create([
                'path' => $photo->store('gallery', 'public'),
                'title' => $this->title,
                'category_id' => $this->category_id ?: null,
            ])->forceFill(['uploaded_by' => auth()->id()])->save();
        }

        $this->notice = trans_choice(':count photo added.|:count photos added.', count($this->photos));
        $this->reset(['photos', 'title']);
    }

    public function rename(int $id, string $title): void
    {
        $title = trim($title);
        if ($title !== '' && mb_strlen($title) <= 150) {
            GalleryImage::findOrFail($id)->update(['title' => $title]);
        }
    }

    public function delete(int $id): void
    {
        $this->authorize('manage-catalog');
        GalleryImage::findOrFail($id)->delete(); // removed from every item that used it
    }

    public function render(): View
    {
        // Pictures are for sale-mode categories; labels are drawn from their specs.
        $categories = Category::whereNull('parent_id')->where('sale_mode', SaleMode::Sale->value)->ordered()->get();

        return view('livewire.admin.super.gallery', [
            'images' => GalleryImage::query()->withCount('listings')->with('category')
                ->when($this->filter !== '', fn ($q) => $q->where('category_id', (int) $this->filter))
                ->when(trim($this->search) !== '', fn ($q) => $q->where('title', 'like', '%'.trim($this->search).'%'))
                ->latest()->paginate(24),
            'categories' => $categories,
        ])->title(__('Image gallery'));
    }
}
