<?php

declare(strict_types=1);

namespace App\Livewire\Auth;

use App\Domain\Scheduling\Rules;
use App\Http\Controllers\AuthProvidersController;
use App\Models\Tenant;
use App\Models\User;
use DateTimeZone;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\Rule;
use Livewire\Component;
use Throwable;

final class FormRegister extends Component
{
    private const array RESERVED_DOMAINS = ['www', 'admin', 'api', 'app', 'mail'];

    public string $name = '';

    public string $email = '';

    public string $cellphone = '';

    public string $documents = '';

    public string $password = '';

    public string $passwordConfirmation = '';

    public string $nameBusiness = '';

    public string $domain = '';

    public string $timezone = '';

    public function mount(): void
    {
        $this->timezone = (new Rules)->timezone;
    }

    public function updatedDocuments(): void
    {
        $this->validateOnly('documents');
    }

    public function save(): void
    {
        $this->email = mb_strtolower(trim($this->email));
        $this->documents = (string) preg_replace('/\D/', '', $this->documents);
        $data = $this->validate();

        try {
            $user = DB::transaction(fn (): User => $this->createBusiness($data));
        } catch (Throwable $exception) {
            Log::channel('daily')->error('[ERROR] failed to register the business', [
                'exception' => $exception::class,
                'message' => $exception->getMessage(),
                'file' => $exception->getFile(),
                'line' => $exception->getLine(),
            ]);
            $this->addError('form', 'Não foi possível criar a conta agora. Nada foi gravado. Tente de novo.');

            return;
        }

        $this->redirect(AuthProvidersController::enter($user));
    }

    /**
     * @return array<string, list<mixed>>
     */
    protected function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:40', 'regex:/^\s*\S+\s+\S+.*$/'],
            'email' => ['required', 'string', 'email', 'max:100', 'unique:users,email'],
            'cellphone' => ['required', 'string', 'min:14', 'max:15'],
            'documents' => ['required', 'string', 'cpf_ou_cnpj', 'unique:tenants,documents'],
            'password' => ['required', 'string', 'min:8'],
            'passwordConfirmation' => ['required', 'same:password'],
            'nameBusiness' => ['required', 'string', 'min:3', 'max:60'],
            'domain' => ['required', 'string', 'min:3', 'max:30', 'regex:/^[a-z0-9]+(-[a-z0-9]+)*$/D', Rule::notIn(self::RESERVED_DOMAINS), 'unique:domains,domain'],
            'timezone' => ['required', 'timezone:all'],
        ];
    }

    /**
     * @return array<string, string>
     */
    protected function messages(): array
    {
        return [
            'name.regex' => 'Informe nome e sobrenome.',
            'documents.cpf_ou_cnpj' => 'CPF ou CNPJ inválido.',
            'domain.regex' => 'Use letras minúsculas, números e hífen no meio.',
            'domain.not_in' => 'Esse endereço é reservado. Escolha outro.',
            'domain.unique' => 'Esse endereço já é de outro negócio.',
            'passwordConfirmation.same' => 'As senhas não são iguais.',
        ];
    }

    /**
     * @return array<string, string>
     */
    protected function validationAttributes(): array
    {
        return [
            'name' => 'nome completo',
            'email' => 'e-mail',
            'cellphone' => 'celular',
            'documents' => 'CPF ou CNPJ',
            'password' => 'senha',
            'passwordConfirmation' => 'confirmação da senha',
            'nameBusiness' => 'nome do negócio',
            'domain' => 'endereço',
            'timezone' => 'fuso',
        ];
    }

    /**
     * @param  array<string, string>  $data
     */
    private function createBusiness(array $data): User
    {
        $user = User::query()->create([
            'name' => $data['name'],
            'email' => $data['email'],
            'password' => $data['password'],
            'cellphone' => $data['cellphone'],
        ]);

        $rules = new Rules(timezone: $data['timezone']);
        $tenant = Tenant::query()->create([
            'name' => $data['nameBusiness'],
            'main_user_id' => $user->id,
            'documents' => $data['documents'],
            'timezone' => $rules->timezone,
            'slot_interval' => $rules->slotInterval,
            'min_notice_minutes' => $rules->minNoticeMinutes,
            'max_advance_days' => $rules->maxAdvanceDays,
            'cancel_until_hours' => $rules->cancelUntilHours,
        ]);
        $tenant->domains()->create(['domain' => $data['domain']]);

        $user->update(['tenant_id' => $tenant->id]);
        $user->assignRole(User::ROLE_OWNER);

        return $user;
    }

    public function render(): View
    {
        return view('livewire.auth.form-register', [
            'timezones' => DateTimeZone::listIdentifiers(),
        ]);
    }
}
