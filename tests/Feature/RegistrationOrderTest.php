<?php

namespace Tests\Feature;

use App\Filament\Resources\Companies\Pages\ListCompanies;
use App\Filament\Resources\MasterClients\Pages\ListMasterClients;
use App\Models\Company;
use App\Models\MasterClient;
use App\Models\User;
use Database\Seeders\AccessControlSeeder;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class RegistrationOrderTest extends TestCase
{
    use RefreshDatabase;

    public function test_new_registrations_precede_the_historical_list_and_unmatched_records(): void
    {
        $this->seed(AccessControlSeeder::class);
        $admin = User::factory()->create();
        $admin->assignRole('super_admin');
        $this->actingAs($admin);
        Filament::setCurrentPanel('administracion');
        $this->freezeTime();

        foreach ([Company::class => ListCompanies::class, MasterClient::class => ListMasterClients::class] as $model => $page) {
            $records = [];
            foreach ([2, 1, 0, null, null] as $key => $position) {
                $record = $model::create(['legal_name' => 'Registro '.$key, 'tax_id' => '2012345678'.$key]);
                $record->forceFill(['historical_position' => $position])->save();
                $records[] = $record;
            }

            $records[1]->forceFill(['updated_at' => now()->addDay()])->save();
            $expected = [$records[4], $records[3], $records[0], $records[1], $records[2]];
            Livewire::test($page)->call('loadTable')
                ->assertCanSeeTableRecords($expected, inOrder: true)
                ->sortTable('legal_name')
                ->assertCanSeeTableRecords($records, inOrder: true);
        }

        $company = Company::firstOrFail();
        foreach ($records as $client) {
            $company->clients()->create(['master_client_id' => $client->id]);
        }
        $this->assertSame(collect($expected)->pluck('id')->all(), $company->clients()->newestRegistrations()->pluck('master_client_id')->all());
    }
}
