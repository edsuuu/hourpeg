<?php

declare(strict_types=1);

use App\Actions\CancelBooking;
use App\Actions\ReserveTime;
use App\Mail\BookingCancelled;
use App\Mail\BookingConfirmed;
use App\Mail\BusinessBookingCreated;
use App\Models\Booking;
use App\Models\Customer;
use App\Models\ProcedureCategory;
use App\Models\Procedures;
use App\Models\ProductCategory;
use App\Models\Products;
use App\Models\Professional;
use App\Models\Tenant;
use App\Models\TimeOff;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Contracts\Console\Kernel;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;

/*
 * Negócios inventados com um caso de cada estado das telas do cliente, do painel e do acesso. Só para o banco que
 * qa/server.mjs cria. Escreve em JSON o que os roteiros precisam abrir.
 */
require __DIR__.'/../vendor/autoload.php';
$app = require __DIR__.'/../bootstrap/app.php';
$app->make(Kernel::class)->bootstrap();
restore_exception_handler();
if (! $app->environment('testing')) {
    fwrite(STDERR, "Runs only with APP_ENV=testing.\n");
    exit(1);
}

const CUSTOMER = ['name' => 'Ana Lima', 'phone' => '(92) 90000-0001', 'email' => 'ana@example.com'];

function business(string $slug, string $name, string $owner, array $data = []): Tenant
{
    $tenant = Tenant::query()->forceCreate(['name' => $name, 'timezone' => 'America/Sao_Paulo', ...$data]);
    $tenant->domains()->create(['domain' => $slug]);
    $owner = User::factory()->create(['tenant_id' => $tenant->id, 'name' => $owner, 'email' => "owner@{$slug}.example"]);
    $tenant->update(['main_user_id' => $owner->id]);
    tenancy()->initialize($tenant);

    return $tenant;
}

function procedure(string $name, int $minutes, string $price, ?string $description = null): Procedures
{
    return Procedures::query()->create(['name' => $name, 'duration_minutes' => $minutes, 'price' => $price, 'description' => $description]);
}

function professional(string $name, array $periods = [['09:00', '12:00'], ['13:00', '18:00']], array $weekdays = [0, 1, 2, 3, 4, 5, 6]): Professional
{
    $professional = Professional::query()->create(['name' => $name]);
    $professional->procedures()->attach(Procedures::query()->pluck('id'));
    foreach ($weekdays as $weekday) {
        foreach ($periods as [$starts, $ends]) {
            $professional->workHours()->create(['weekday' => $weekday, 'starts' => $starts, 'ends' => $ends]);
        }
    }

    return $professional;
}

function book(Professional $professional, Procedures $procedure, CarbonImmutable $day, string $time, array $customer = CUSTOMER): Booking
{
    return app(ReserveTime::class)->booking($professional, $procedure, $day->setTimeFromTimeString($time), $customer);
}

$day = CarbonImmutable::now('America/Sao_Paulo')->startOfDay()->addDays(3);
$output = ['date' => $day->toDateString(), 'pages' => []];

business('studio', 'Studio Aurora', 'Helena Prates', [
    'title' => 'Studio Aurora',
    'since' => '2015-03-01',
    'description' => 'Corte, cor e barba com hora marcada, no centro da cidade.',
    'whatsapp' => '11900000000',
    'instagram' => 'https://instagram.com/studio.example',
    'address' => 'Rua das Acácias', 'number' => '120', 'neighborhood' => 'Centro', 'city' => 'São Paulo', 'uf' => 'SP', 'zip_code' => '01001-000',
]);
$cut = procedure('Corte', 45, '70.00', 'Lavagem, corte e finalização.');
procedure('Coloração', 120, '220.00', 'Cor inteira, com tratamento.');
procedure('Barba', 30, '40.00');
$lia = professional('Lia Prado', [['08:00', '12:00'], ['13:00', '20:00']], array_unique([1, 2, 3, 4, 5, 6, $day->dayOfWeek]));
$caio = professional('Caio Nunes');
// Nomes diferentes na agenda que aparece no vídeo de site/.
foreach (['09:00' => 'Rafael Souza', '14:00' => 'Júlia Ramos'] as $time => $name) {
    book($lia, $cut, $day, $time, [...CUSTOMER, 'name' => $name, 'email' => Str::slug($name).'@example.com']);
}
$output['open'] = book($lia, $cut, $day, '10:30')->manageUrl();
$cancelled = book($caio, $cut, $day, '10:30');
app(CancelBooking::class)->cancel($cancelled, Booking::BY_BUSINESS);
$output['cancelled'] = $cancelled->manageUrl();
$output['toCancel'] = book($caio, $cut, $day, '15:00')->manageUrl();
$sample = book($caio, $cut, $day, '17:00');
$output['pages']['email-confirmed'] = (new BookingConfirmed($sample))->render();
$output['pages']['email-business'] = (new BusinessBookingCreated($sample))->render();
$output['pages']['email-cancelled'] = (new BookingCancelled($cancelled->refresh()))->render();
$output['pages']['email-password'] = (string) (new MailMessage)
    ->subject('Crie outra senha')
    ->line('Alguém pediu para trocar a senha da sua conta.')
    ->action('Criar outra senha', 'https://example.example/senha')
    ->line('Se não foi você, ignore este e-mail.')
    ->render();

$output['booking'] = Booking::query()->where('professional_id', $lia->id)->where('starts_at', $day->setTime(10, 30)->utc())->sole()->id;
$output['cancelledBooking'] = $cancelled->id;

$hair = ProcedureCategory::query()->create(['name' => 'Cabelo']);
$cut->update(['procedure_category_id' => $hair->id]);
$care = ProductCategory::query()->create(['name' => 'Finalização']);
Products::query()->create(['name' => 'Pomada', 'price' => '38.00', 'quantity' => 12, 'product_category_id' => $care->id]);
Products::query()->create(['name' => 'Óleo para barba', 'price' => '29.90', 'quantity' => 0]);
Customer::query()->create(['name' => 'Bruno Reis', 'phone' => '(11) 90000-0002', 'email' => 'bruno@example.com']);
TimeOff::query()->create(['starts_on' => $day->addDays(20)->toDateString(), 'ends_on' => $day->addDays(27)->toDateString(), 'professional_id' => $caio->id, 'reason' => 'Férias']);
app(ReserveTime::class)->block($lia, $day->setTime(15, 0), $day->setTime(16, 0), 'Curso de coloração');

// Reservas de hoje: o relógio volta para antes do expediente, senão a antecedência as recusa.
CarbonImmutable::setTestNow($day->subDays(3)->setTime(5, 0));
$today = $day->subDays(3);
book($caio, $cut, $today, '09:00');
book($caio, $cut, $today, '10:30');
book($caio, $cut, $today, '14:00');
app(ReserveTime::class)->block($caio, $today->setTime(16, 0), $today->setTime(17, 0), null);
CarbonImmutable::setTestNow();

business('empty', 'Oficina Nova', 'Jorge Amaro');

// Um fuso em que agora são 11 e pouco: a linha de agora aparece a qualquer hora em que o roteiro rode.
$offset = CarbonImmutable::now('UTC')->hour - 11;
$noon = CarbonImmutable::now(sprintf('Etc/GMT%+d', $offset));
business('noon', 'Barbearia do Meio-Dia', 'Otávio Lins', ['timezone' => $noon->timezoneName, 'slot_interval' => 15]);
$quick = procedure('Pezinho', 15, '20.00');
$shave = procedure('Barba e cabelo', 60, '95.00');
CarbonImmutable::setTestNow($noon->setTime(5, 0));
foreach (['Otávio Lins' => ['09:00', '10:15', '13:00'], 'Ravi Teles' => ['09:30', '11:00', '15:30']] as $name => $times) {
    $barber = professional($name);
    foreach ($times as $index => $time) {
        book($barber, $index === 1 ? $quick : $shave, $noon, $time);
    }
}
CarbonImmutable::setTestNow();

// Folga com clientes já marcados, o primeiro no começo do quadro, e uma pausa de meia hora.
business('dayoff', 'Estúdio Vereda', 'Clara Vidal', ['slot_interval' => 15]);
$trim = procedure('Corte', 45, '70.00');
procedure('Sobrancelha', 15, '25.00');
$resting = professional('Lia Prado', [['08:00', '12:00'], ['13:00', '18:00']]);
professional('Davi Melo', [['08:00', '12:00'], ['12:30', '18:00']]);
book($resting, $trim, $day, '08:00');
book($resting, $trim, $day, '14:00');
TimeOff::query()->create(['starts_on' => $day->toDateString(), 'ends_on' => $day->toDateString(), 'professional_id' => $resting->id, 'reason' => 'Consulta']);

$long = business('long', 'Clínica Integrada de Fisioterapia, Reabilitação e Bem-Estar Nossa Senhora da Conceição', 'Sônia Barreto', [
    'description' => str_repeat('Atendimento com hora marcada para adultos, crianças e idosos. ', 5),
    'path' => 'logos/qa.svg',
    'max_advance_days' => 365,
    'slot_interval' => 15,
]);
foreach (range(1, 24) as $number) {
    $service = procedure("Sessão {$number} de reabilitação postural com avaliação individual completa", $number * 15, number_format($number * 95.5, 2, '.', ''), $number % 3 === 0 ? str_repeat('Inclui avaliação inicial e plano de exercícios para casa. ', 3) : null);
}
foreach (['Maria Aparecida dos Santos Albuquerque de Figueiredo Vasconcelos', 'Bartolomeuanastaciodesobrenomesemespaco', 'João', 'Teodora', 'Ismael', 'Cecília', 'Noel', 'Rute'] as $name) {
    $last = professional($name, [['07:00', '22:00']]);
}
$output['long'] = book($last, Procedures::query()->orderBy('id')->first(), $day, '07:15')->manageUrl();
$broken = book($last, Procedures::query()->orderBy('id')->first(), $day, '08:00');
DB::statement("CREATE TRIGGER qa_failure BEFORE UPDATE ON bookings WHEN old.id = '{$broken->id}' BEGIN SELECT RAISE(ABORT, 'forced failure'); END");
$output['broken'] = $broken->manageUrl();
// Nome comprido num bloco curto e num de uma hora.
foreach (['20:00' => 0, '20:30' => 3] as $time => $position) {
    book($last, Procedures::query()->orderBy('id')->skip($position)->first(), $day, $time, [...CUSTOMER, 'name' => 'Maria Aparecida dos Santos Albuquerque de Figueiredo Vasconcelos']);
}
$output['longBooking'] = $broken->id;
foreach (range(1, 24) as $number) {
    Customer::query()->create(['name' => "Cliente {$number} de Albuquerque e Figueiredo Vasconcelos", 'phone' => '(92) 90000-0001', 'email' => "cliente.numero.{$number}.com.endereco.bem.comprido@example.com"]);
}
$category = ProcedureCategory::query()->create(['name' => 'Reabilitação postural e fortalecimento muscular orientado']);
Procedures::query()->update(['procedure_category_id' => $category->id]);
foreach (range(1, 14) as $number) {
    Products::query()->create(['name' => "Faixa elástica de resistência progressiva número {$number}", 'price' => '89.90', 'quantity' => $number * 137]);
}
TimeOff::query()->create(['starts_on' => $day->addDays(9)->toDateString(), 'ends_on' => $day->addDays(9)->toDateString(), 'reason' => str_repeat('Manutenção do prédio. ', 4)]);
app(ReserveTime::class)->block($last, $day->setTime(12, 0), $day->setTime(12, 5), str_repeat('Reunião de equipe. ', 5));
CarbonImmutable::setTestNow($day->subDays(3)->setTime(5, 0));
foreach (['07:00', '11:00', '15:00'] as $time) {
    book($last, Procedures::query()->orderBy('id')->first(), $day->subDays(3), $time);
}
CarbonImmutable::setTestNow();

business('full', 'Barbearia do Porto', 'Rui Tavares', ['timezone' => 'America/Manaus']);
$beard = procedure('Barba', 30, '40.00');
professional('Rui Tavares', [['09:00', '09:15']]);

business('deadline', 'Estúdio Lume', 'Mia Rocha', ['cancel_until_hours' => 168]);
$session = procedure('Sessão', 60, '90.00');
$mia = professional('Mia Rocha');
$output['late'] = book($mia, $session, $day, '10:00')->manageUrl();

business('gone', 'Ateliê Sereno', 'Davi Melo');
$session = procedure('Prova de roupa', 60, '0.00');
$gone = professional('Davi Melo');
$output['gone'] = book($gone, $session, $day, '10:00')->manageUrl();
$gone->update(['active' => false]);

$limited = business('limited', 'Pet Shop Bolinha', 'Nina Costa');
procedure('Banho', 60, '80.00');
professional('Nina Costa');
for ($attempt = 0; $attempt <= config('booking.rate_limit'); $attempt++) {
    RateLimiter::hit("booking:{$limited->id}:127.0.0.1", 3600);
}
tenancy()->end();

User::factory()->create(['name' => 'Administração', 'email' => 'admin@example.com'])->assignRole(User::ROLE_ADMIN);

foreach ([403, 419, 429, 500, 503] as $code) {
    $output['pages']["error-{$code}"] = view("errors.{$code}")->render();
}

echo json_encode($output, JSON_THROW_ON_ERROR);
