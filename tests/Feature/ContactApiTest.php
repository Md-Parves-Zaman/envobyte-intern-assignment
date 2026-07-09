<?php

namespace Tests\Feature;

use App\Models\Contact;
use App\Models\User;
use App\Models\Vault;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Testing\Fluent\AssertableJson;
use Illuminate\Support\Facades\DB;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class ContactApiTest extends TestCase
{
    use RefreshDatabase;

    private function createAuthenticatedUserWithVault(): array
    {
        $vault = Vault::factory()->create();
        $contact = Contact::factory()->create(['vault_id' => $vault->id, 'listed' => true]);

        $user = User::factory()->create();
        $user->vaults()->attach($vault->id, [
            'permission' => Vault::PERMISSION_VIEW,
            'contact_id' => $contact->id,
        ]);

        Sanctum::actingAs($user, ['*']);

        return ['user' => $user, 'vault' => $vault];
    }

    public function test_can_mark_contact_as_favorite(): void
    {
        ['vault' => $vault] = $this->createAuthenticatedUserWithVault();

        $contact = Contact::factory()->create([
            'vault_id' => $vault->id,
            'listed' => true,
            'is_favorite' => false,
        ]);

        DB::table('user_vault')->insert([
            'vault_id' => $vault->id,
            'user_id' => auth()->id(),
            'contact_id' => $contact->id,
            'permission' => Vault::PERMISSION_VIEW,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $response = $this->postJson(route('api.contacts.favorite.store', ['contact' => $contact->id]));

        $response->assertOk();
        $response->assertJson(fn (AssertableJson $json) =>
            $json->where('data.id', $contact->id)
                ->where('data.is_favorite', true)
                ->etc()
        );

        $this->assertDatabaseHas('contacts', [
            'id' => $contact->id,
            'is_favorite' => true,
        ]);
    }

    public function test_can_update_contact_personal_note(): void
    {
        ['vault' => $vault] = $this->createAuthenticatedUserWithVault();

        $contact = Contact::factory()->create([
            'vault_id' => $vault->id,
            'listed' => true,
            'personal_note' => null,
        ]);

        DB::table('user_vault')->insert([
            'vault_id' => $vault->id,
            'user_id' => auth()->id(),
            'contact_id' => $contact->id,
            'permission' => Vault::PERMISSION_VIEW,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $response = $this->putJson(route('api.contacts.note.update', ['contact' => $contact->id]), [
            'personal_note' => 'New thoughtful note',
        ]);

        $response->assertOk();
        $response->assertJson(fn (AssertableJson $json) =>
            $json->where('data.id', $contact->id)
                ->where('data.personal_note', 'New thoughtful note')
                ->etc()
        );

        $this->assertDatabaseHas('contacts', [
            'id' => $contact->id,
            'personal_note' => 'New thoughtful note',
        ]);
    }

    public function test_index_filters_favorite_contacts(): void
    {
        ['vault' => $vault] = $this->createAuthenticatedUserWithVault();

        $favorite = Contact::factory()->create([
            'vault_id' => $vault->id,
            'listed' => true,
            'is_favorite' => true,
        ]);

        $notFavorite = Contact::factory()->create([
            'vault_id' => $vault->id,
            'listed' => true,
            'is_favorite' => false,
        ]);

        $response = $this->getJson(route('api.contacts.index', ['favorite' => 1]));

        $response->assertOk();
        $response->assertJson(fn (AssertableJson $json) =>
            $json->has('data', 1)
                ->where('data.0.id', $favorite->id)
                ->etc()
        );

        $this->assertDatabaseHas('contacts', ['id' => $favorite->id, 'is_favorite' => true]);
        $this->assertDatabaseHas('contacts', ['id' => $notFavorite->id, 'is_favorite' => false]);
    }
}
