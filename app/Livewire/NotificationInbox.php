<?php

namespace App\Livewire;

use Livewire\Attributes\Layout;
use Livewire\Attributes\On;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

/** F-13: trwała skrzynka; przeczytane/nieprzeczytane. Odświeżana przez Reverb lub odpytywanie (F-14, F-15). */
#[Layout('components.layouts.app', ['title' => 'Powiadomienia'])]
class NotificationInbox extends Component
{
    use WithPagination;

    protected $paginationTheme = 'bootstrap';

    #[Url]
    public string $filter = '';

    #[On('inbox-updated')]
    public function refresh(): void {}

    public function markAllRead(): void
    {
        auth()->user()->inbox()->whereNull('read_at')->update(['read_at' => now()]);
    }

    public function render()
    {
        $q = auth()->user()->inbox()->with('incident:id,public_id,number')
            ->when($this->filter === 'unread', fn ($w) => $w->whereNull('read_at'))
            ->when($this->filter === 'read', fn ($w) => $w->whereNotNull('read_at'));

        return view('livewire.notification-inbox', ['items' => $q->latest()->latest('id')->paginate(25)]);
    }
}
