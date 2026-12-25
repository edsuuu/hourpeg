<?php

declare(strict_types=1);

namespace App\Livewire\Tenants;

use App\Livewire\Tenants\Forms\FormLinkTenant;
use App\Models\Procedures;
use App\Traits\WithUIEvents;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Storage;
use Livewire\Component;

/**
 * Página pública do negócio. O botão de editar só abre o formulário, que confere login e negócio.
 */
final class LinkTenant extends Component
{
    use WithUIEvents;

    private const array NETWORKS = ['instagram' => 'Instagram', 'facebook' => 'Facebook', 'youtube' => 'YouTube', 'tiktok' => 'TikTok'];

    /** @var array<string, string> */
    protected $listeners = ['business-page-changed' => '$refresh'];

    public function openModalEdit(): void
    {
        $this->openModalRight(FormLinkTenant::class);
    }

    /**
     * @return array<string, string> nome da rede => endereço
     */
    private function links(): array
    {
        $links = [];
        $whatsapp = (string) preg_replace('/\D/', '', (string) tenant('whatsapp'));
        if ($whatsapp !== '') {
            $links['WhatsApp'] = "https://wa.me/55{$whatsapp}";
        }

        foreach (self::NETWORKS as $field => $name) {
            if (filled(tenant($field))) {
                $links[$name] = tenant($field);
            }
        }

        return $links;
    }

    public function render(): View
    {
        $tenant = tenant();
        $address = filled($tenant->address)
            ? "{$tenant->address}, {$tenant->number}, {$tenant->neighborhood}, {$tenant->city} - {$tenant->uf}, {$tenant->zip_code}"
            : null;

        return view('livewire.tenants.link-tenant', [
            'title' => $tenant->title ?: $tenant->name,
            'since' => filled($tenant->since) ? substr($tenant->since, 0, 4) : null,
            'description' => $tenant->description,
            'logoUrl' => filled($tenant->path) ? Storage::disk(config('filesystems.logos'))->url($tenant->path) : null,
            'procedures' => Procedures::menu(),
            'links' => $this->links(),
            'address' => $address,
            'mapUrl' => is_null($address) ? null : 'https://www.google.com/maps/search/?'.http_build_query(['api' => 1, 'query' => $address]),
        ]);
    }
}
