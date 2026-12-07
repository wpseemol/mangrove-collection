<?php

namespace App\Livewire\Pages\Account;

use App\Http\Requests\AddressRequest;
use App\Http\Resources\AddressResource;
use App\Livewire\Concerns\RedirectsStaffToDashboard;
use App\Models\Address;
use App\Services\AccountService;
use App\Support\Resources;
use App\Support\Seo;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Arr;
use Livewire\Attributes\Locked;
use Livewire\Component;

class Addresses extends Component
{
    use RedirectsStaffToDashboard;

    private const ADDRESS_FIELDS = ['name', 'email', 'phone', 'region', 'city', 'zone', 'landmark', 'full_address'];

    public bool $showForm = false;

    /** Address being edited; null while adding a new one. */
    #[Locked]
    public ?int $editingId = null;

    public string $label = '';

    public bool $isDefault = false;

    /** @var array<string, string> */
    public array $address = [];

    public function create(): void
    {
        $this->resetValidation();
        $this->editingId = null;
        $this->label = '';
        $this->isDefault = ! auth()->user()->addresses()->exists();
        $this->address = array_fill_keys(self::ADDRESS_FIELDS, '');
        $this->showForm = true;
    }

    public function edit(int $id): void
    {
        $model = $this->find($id);

        $this->resetValidation();
        $this->editingId = $model->id;
        $this->label = (string) $model->label;
        $this->isDefault = (bool) $model->is_default;
        $this->address = array_map(fn ($value) => (string) $value, $model->only(self::ADDRESS_FIELDS));
        $this->showForm = true;
    }

    public function save(AccountService $account): void
    {
        $rules = AddressRequest::fieldRules(creating: true);

        $validated = $this->validate([
            'label' => $rules['label'],
            'isDefault' => ['boolean'],
            ...collect(self::ADDRESS_FIELDS)->mapWithKeys(fn ($field) => ["address.$field" => $rules[$field]])->all(),
        ], [], collect(self::ADDRESS_FIELDS)->mapWithKeys(fn ($field) => ["address.$field" => str_replace('_', ' ', $field)])->all());

        $data = [
            ...array_map(fn ($value) => filled($value) ? $value : null, Arr::only($validated['address'], self::ADDRESS_FIELDS)),
            'label' => filled($this->label) ? $this->label : null,
            'is_default' => $this->isDefault,
        ];

        $user = auth()->user();

        $this->editingId
            ? $account->updateAddress($user, $this->find($this->editingId), $data)
            : $account->createAddress($user, $data);

        $this->showForm = false;
        $this->editingId = null;
        $this->dispatch('toast', type: 'success', message: 'Address saved.');
    }

    public function makeDefault(int $id, AccountService $account): void
    {
        $account->updateAddress(auth()->user(), $this->find($id), ['is_default' => true]);
    }

    public function delete(int $id, AccountService $account): void
    {
        $account->deleteAddress(auth()->user(), $this->find($id));

        $this->dispatch('toast', type: 'success', message: 'Address removed.');
    }

    protected function find(int $id): Address
    {
        return auth()->user()->addresses()->findOrFail($id);
    }

    public function render(): View
    {
        return view('livewire.pages.account.addresses', [
            'addresses' => Resources::many(AddressResource::collection(
                auth()->user()->addresses()->orderByDesc('is_default')->latest()->get()
            )),
        ])->layout('layouts::app', ['seo' => Seo::make('Addresses | My account')->noindex()]);
    }
}
