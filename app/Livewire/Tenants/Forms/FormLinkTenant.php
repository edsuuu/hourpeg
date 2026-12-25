<?php

declare(strict_types=1);

namespace App\Livewire\Tenants\Forms;

use App\Livewire\Concerns\InteractsWithTenant;
use App\Services\CepFinderService;
use App\Traits\WithUIEvents;
use Illuminate\Contracts\View\View;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Livewire\Component;
use Livewire\WithFileUploads;
use RuntimeException;

final class FormLinkTenant extends Component
{
    use InteractsWithTenant, WithFileUploads, WithUIEvents;

    private const array PAGE_FIELDS = ['title', 'since', 'description', 'whatsapp', 'instagram', 'facebook', 'youtube', 'tiktok'];

    private const array ADDRESS_FIELDS = ['zip_code', 'address', 'neighborhood', 'number', 'complement', 'city', 'uf'];

    /** @var UploadedFile|null */
    public $logoFile = null;

    /** @var array<string, string> */
    public array $page = [];

    /** @var array<string, string> */
    public array $address = [];

    public function mount(): void
    {
        foreach (self::PAGE_FIELDS as $field) {
            $this->page[$field] = (string) tenant($field);
        }
        foreach (self::ADDRESS_FIELDS as $field) {
            $this->address[$field] = (string) tenant($field);
        }
    }

    /**
     * Só ajuda a preencher. Se a consulta falhar, a pessoa digita o endereço e salva do mesmo jeito.
     * CEP de cidade pequena vem sem rua: o que já foi digitado fica.
     */
    public function updatedAddressZipCode(CepFinderService $cepFinder): void
    {
        $found = $cepFinder->find($this->address['zip_code']);
        if (is_null($found)) {
            $this->addError('address.zip_code', 'Não encontramos esse CEP. Preencha o endereço abaixo.');

            return;
        }

        $this->address['address'] = $found['street'] ?: $this->address['address'];
        $this->address['neighborhood'] = $found['neighborhood'] ?: $this->address['neighborhood'];
        $this->address['city'] = $found['city'];
        $this->address['uf'] = $found['uf'];
    }

    public function save(): void
    {
        $data = $this->validate([
            'page.title' => ['required', 'string', 'max:40'],
            'page.since' => ['nullable', 'date_format:Y-m-d'],
            'page.description' => ['required', 'string', 'max:150'],
            'page.whatsapp' => ['nullable', 'string', 'regex:/^[0-9()\s-]{14,15}$/'],
            'page.instagram' => ['nullable', 'string', 'max:255', 'url:http,https'],
            'page.facebook' => ['nullable', 'string', 'max:255', 'url:http,https'],
            'page.youtube' => ['nullable', 'string', 'max:255', 'url:http,https'],
            'page.tiktok' => ['nullable', 'string', 'max:255', 'url:http,https'],
            'address.zip_code' => ['required', 'string', 'regex:/^\d{5}-?\d{3}$/'],
            'address.address' => ['required', 'string', 'max:60'],
            'address.neighborhood' => ['required', 'string', 'max:60'],
            'address.number' => ['required', 'string', 'max:10'],
            'address.complement' => ['nullable', 'string', 'max:10'],
            'address.city' => ['required', 'string', 'max:60'],
            'address.uf' => ['required', 'string', 'size:2'],
            'logoFile' => ['nullable', 'image', 'mimes:jpg,png,webp', 'max:4096'],
        ], attributes: [
            'page.title' => 'título',
            'page.since' => 'data de início',
            'page.description' => 'descrição',
            'page.whatsapp' => 'WhatsApp',
            'page.instagram' => 'Instagram',
            'page.facebook' => 'Facebook',
            'page.youtube' => 'YouTube',
            'page.tiktok' => 'TikTok',
            'address.zip_code' => 'CEP',
            'address.address' => 'rua',
            'address.neighborhood' => 'bairro',
            'address.number' => 'número',
            'address.complement' => 'complemento',
            'address.city' => 'cidade',
            'address.uf' => 'estado',
            'logoFile' => 'logo',
        ]);

        if ($this->persisted(fn () => $this->store([...$data['page'], ...$data['address']]))) {
            $this->closeModalRight('business-page-changed');
        }
    }

    /**
     * @param  array<string, string>  $attributes
     *
     * @throws RuntimeException
     */
    private function store(array $attributes): void
    {
        $previousLogo = tenant('path');
        if (! is_null($this->logoFile)) {
            $path = $this->logoFile->store('logos/'.tenant('id'), config('filesystems.logos'));
            if ($path === false) {
                throw new RuntimeException('The disk refused the logo.');
            }
            $attributes['path'] = $path;
        }

        tenant()->forceFill($attributes)->save();

        if (isset($attributes['path']) && filled($previousLogo)) {
            Storage::disk(config('filesystems.logos'))->delete($previousLogo);
        }
    }

    public function render(): View
    {
        return view('livewire.tenants.forms.form-link-tenant');
    }
}
