<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Livewire\Clients\Schedule;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\Support\CreatesBusiness;
use Tests\TestCase;

final class BusinessPageTest extends TestCase
{
    use CreatesBusiness, RefreshDatabase;

    protected function tearDown(): void
    {
        tenancy()->end();

        parent::tearDown();
    }

    public function test_page_lists_what_can_be_booked_and_the_link_arrives_with_it_chosen(): void
    {
        tenancy()->initialize($this->createBusiness('b'));
        $foreign = $this->createProcedure('Segredo');
        $this->createProfessional($foreign);

        tenancy()->initialize($this->createBusiness('a'));
        $offered = $this->createProcedure('Corte', 45);
        $this->createProfessional($offered);
        $this->createProcedure('Sem profissional');
        tenancy()->end();

        $this->get('http://a.localhost:8000/')
            ->assertOk()
            ->assertSee('Corte')
            ->assertSee('45 min')
            ->assertSee("procedimento={$offered->id}")
            ->assertDontSee('Sem profissional')
            ->assertDontSee('Segredo');

        $this->get("http://a.localhost:8000/c/agendar?procedimento={$offered->id}")->assertOk()->assertSee('Que dia?');
        foreach ([$foreign->id, 'abc', -1] as $forged) {
            $this->get("http://a.localhost:8000/c/agendar?procedimento={$forged}")
                ->assertOk()
                ->assertSee('O que você quer fazer?')
                ->assertDontSee('Segredo');
        }
    }

    public function test_a_lost_time_becomes_busy_on_the_ruler(): void
    {
        tenancy()->initialize($this->createBusiness('a'));
        $procedure = $this->createProcedure();
        $this->createProfessional($procedure);
        $date = now()->addDays(3)->toDateString();
        $choose = fn () => Livewire::test(Schedule::class)
            ->set('procedureId', $procedure->id)
            ->set(['date' => $date, 'time' => '10:00', 'name' => 'Ana Lima', 'phone' => '(92) 90000-0001', 'email' => 'ana@example.com']);

        $late = $choose()->assertSee('Seus dados');
        $choose()->call('confirm')->assertSee('Horário reservado');

        $late->call('confirm')
            ->assertSet('lostTime', '10:00')
            ->assertSeeHtml('slot-lost')
            ->assertDontSeeHtml('wire:key="time-10:00"')
            ->set('time', '10:30')
            ->assertSet('lostTime', null)
            ->assertDontSee('acabou de ser reservado');
    }
}
