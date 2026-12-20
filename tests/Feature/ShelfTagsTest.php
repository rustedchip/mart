<?php

namespace Tests\Feature;

use App\Models\TagBatch;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Feature\Support\Fixtures;
use Tests\TestCase;

class ShelfTagsTest extends TestCase
{
    use Fixtures;
    use RefreshDatabase;

    public function test_scanning_same_barcode_increments_tag_count(): void
    {
        $user = $this->makeUser('user');
        $product = $this->makeProduct('unit', 12.5, '5901234123457');
        $batch = $this->actingAs($user, 'sanctum')->getJson('/api/v1/tag-batches/current')->json('data.batch');

        $this->actingAs($user, 'sanctum')->postJson("/api/v1/tag-batches/{$batch['id']}/scan", ['barcode' => '5901234123457'])->assertOk();
        $response = $this->actingAs($user, 'sanctum')->postJson("/api/v1/tag-batches/{$batch['id']}/scan", ['barcode' => '5901234123457']);

        $response->assertOk()->assertJsonPath('data.items.0.tag_count', 2);
    }

    public function test_unknown_barcode_is_reported(): void
    {
        $user = $this->makeUser('user');
        $batch = $this->actingAs($user, 'sanctum')->getJson('/api/v1/tag-batches/current')->json('data.batch');

        $this->actingAs($user, 'sanctum')
            ->postJson("/api/v1/tag-batches/{$batch['id']}/scan", ['barcode' => 'NOPE'])
            ->assertJsonPath('data.response', 'barcode-not-found');
    }

    public function test_printing_closes_batch_and_blocks_further_scans(): void
    {
        $user = $this->makeUser('user');
        $this->makeProduct('unit', 12.5, '5901234123457');
        $batch = $this->actingAs($user, 'sanctum')->getJson('/api/v1/tag-batches/current')->json('data.batch');
        $this->actingAs($user, 'sanctum')->postJson("/api/v1/tag-batches/{$batch['id']}/scan", ['barcode' => '5901234123457']);

        $this->actingAs($user, 'sanctum')->get("/api/v1/tag-batches/{$batch['id']}/print?paper=a4")->assertOk();

        $this->assertSame(TagBatch::PRINTED, TagBatch::find($batch['id'])->status);

        $this->actingAs($user, 'sanctum')
            ->postJson("/api/v1/tag-batches/{$batch['id']}/scan", ['barcode' => '5901234123457'])
            ->assertStatus(422);
    }

    public function test_user_cannot_open_another_users_batch(): void
    {
        $owner = $this->makeUser('user');
        $other = $this->makeUser('user');
        $batch = $this->actingAs($owner, 'sanctum')->getJson('/api/v1/tag-batches/current')->json('data.batch');

        $this->actingAs($other, 'sanctum')->getJson("/api/v1/tag-batches/{$batch['id']}")->assertStatus(404);
    }

    public function test_empty_batch_cannot_be_printed(): void
    {
        $user = $this->makeUser('user');
        $batch = $this->actingAs($user, 'sanctum')->getJson('/api/v1/tag-batches/current')->json('data.batch');

        $this->actingAs($user, 'sanctum')->get("/api/v1/tag-batches/{$batch['id']}/print")->assertStatus(422);
    }
}
