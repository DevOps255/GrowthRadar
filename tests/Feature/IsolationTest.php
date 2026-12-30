<?php
namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Tests\TestCase;

class IsolationTest extends TestCase
{
    use RefreshDatabase;

    private function site(string $name): int {
        return DB::table('sites')->insertGetId(['name' => $name, 'url' => 'https://example.com', 'key' => Str::uuid()]);
    }

    public function test_client_is_confined_to_own_site(): void {
        $own = $this->site('Alpha');
        $other = $this->site('Bravo');
        $client = User::factory()->create();
        $client->forceFill(['site_id' => $own])->save();

        $this->actingAs($client)->get('/dashboard')->assertOk()->assertSee('Alpha')->assertDontSee('Bravo');
        $this->get("/sites/$other/report")->assertForbidden();
        $this->post('/sites', ['name' => 'X', 'url' => 'https://example.com'])->assertForbidden();
        $this->post("/sites/$own/audit")->assertForbidden();
        $this->post('/logo')->assertForbidden();
        $this->post("/sites/$other/client")->assertForbidden();
        $this->put("/sites/$own")->assertForbidden();
        $this->delete("/sites/$own")->assertForbidden();
        $this->delete("/clients/{$client->id}")->assertForbidden();
    }

    public function test_guest_cannot_open_dashboard(): void {
        $this->get('/dashboard')->assertUnauthorized();
    }
}
