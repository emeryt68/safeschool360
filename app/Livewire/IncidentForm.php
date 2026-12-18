<?php

namespace App\Livewire;

use App\Enums\Priority;
use App\Http\Requests\StoreIncidentRequest;
use App\Livewire\Concerns\FocusesFirstError;
use App\Models\Category;
use App\Models\Incident;
use App\Models\Location;
use App\Modules\Incidents\AttachmentService;
use App\Modules\Incidents\IncidentService;
use Illuminate\Support\Str;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\Features\SupportFileUploads\TemporaryUploadedFile;
use Livewire\WithFileUploads;
use Symfony\Component\HttpKernel\Exception\ConflictHttpException;

/**
 * F-09, F-10, F-26: formularz zgłoszenia. Klucz idempotencji tworzony przy otwarciu formularza
 * i używany przy każdym ponowieniu – podwójne kliknięcie lub ponowienie po błędzie sieci nie tworzy duplikatu.
 */
#[Layout('components.layouts.app', ['title' => 'Zgłoś zdarzenie'])]
class IncidentForm extends Component
{
    use FocusesFirstError, WithFileUploads;

    #[Url(as: 'location')]
    public ?string $location_id = null;

    #[Url(as: 'help')]
    public bool $help = false;

    public ?int $category_id = null;

    public int $priority = 2;

    public string $description = '';

    public string $idempotency_key = '';

    public string $locationSearch = '';

    /** @var array<int, TemporaryUploadedFile> */
    public array $photos = [];

    public ?array $created = null;

    public function mount(): void
    {
        $this->authorize('create', Incident::class);
        $this->idempotency_key = (string) Str::ulid();
        if ($this->help) {
            $this->priority = Priority::Urgent->value; // „Poproś o pomoc” = ten sam formularz z P3 (F-10)
        }
    }

    public function pickLocation(string $id): void
    {
        $this->location_id = $id;
        $this->locationSearch = '';
    }

    public function submit(IncidentService $svc, AttachmentService $att)
    {
        $this->authorize('create', Incident::class);
        $data = $this->validate(StoreIncidentRequest::rulesFor() + [
            'photos' => ['array', 'max:'.config('safeschool.attachments.max_files')],
            'photos.*' => ['image', 'mimes:jpeg,png,webp', 'max:'.config('safeschool.attachments.max_kb')],
        ], StoreIncidentRequest::messagesFor() + ['photos.max' => 'Możesz dodać najwyżej 3 zdjęcia.', 'photos.*.max' => 'Zdjęcie może mieć najwyżej 5 MB.', 'photos.*.mimes' => 'Dozwolone formaty: JPEG, PNG, WebP.']);

        try {
            [$incident, $new] = $svc->create(auth()->user(), $data);
        } catch (ConflictHttpException $e) {
            $this->addError('description', 'Formularz zmienił się od poprzedniej próby wysłania. Odśwież stronę i wyślij ponownie.');

            return;
        }

        $category = Category::find($this->category_id);
        if ($new && $category?->photos_allowed) {
            foreach ($this->photos as $p) {
                $att->store(auth()->user(), $incident, $p);
            }
        }

        $this->created = ['number' => $incident->number, 'status' => $incident->status->label(), 'url' => route('incidents.show', $incident)];
        $this->reset(['description', 'photos', 'category_id']);
        $this->priority = $this->help ? Priority::Urgent->value : Priority::Standard->value;
        $this->idempotency_key = (string) Str::ulid(); // nowy formularz = nowy klucz
    }

    public function render()
    {
        $categories = Category::where('active', true)->orderBy('id')->get();
        $location = $this->location_id ? Location::with('floor')->where('public_id', $this->location_id)->where('active', true)->first() : null;
        $locResults = $this->locationSearch !== ''
            ? Location::where('active', true)->with('floor')->search($this->locationSearch)->orderBy('floor_id')->orderBy('code')->limit(12)->get()
            : collect();
        $photosAllowed = (bool) $categories->firstWhere('id', $this->category_id)?->photos_allowed;

        return view('livewire.incident-form', compact('categories', 'location', 'locResults', 'photosAllowed'))
            ->title($this->help ? 'Poproś o pomoc' : 'Zgłoś zdarzenie');
    }
}
