<?php

namespace Tests\Feature;

use App\Models\PopupQuestion;
use App\Models\User;
use Database\Seeders\PermissionSeeder;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PopupQuestionTest extends TestCase
{
    use RefreshDatabase;

    protected User $admin;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(RoleSeeder::class);
        $this->seed(PermissionSeeder::class);

        $this->admin = User::factory()->admin()->create();
    }

    public function test_the_admin_screens_render(): void
    {
        $this->actingAs($this->admin)->get(route('popup-questions.index'))->assertOk()->assertSee('No questions yet');
        $this->actingAs($this->admin)->get(route('popup-questions.create'))->assertOk();

        $popupQuestion = PopupQuestion::create(['question' => 'How do I deposit?', 'correct_answer' => 'No']);

        $this->actingAs($this->admin)->get(route('popup-questions.index'))->assertOk()->assertSee('How do I deposit?');
        $this->actingAs($this->admin)->get(route('popup-questions.edit', $popupQuestion))->assertOk()->assertSee('How do I deposit?')->assertSee('Yes')->assertSee('No');
    }

    public function test_an_admin_can_create_update_hide_and_delete_a_question(): void
    {
        $this->actingAs($this->admin)
            ->post(route('popup-questions.store'), [
                'question' => 'How do I deposit?',
                'correct_answer' => 'Yes',
                'sort_order' => 2,
                'is_active' => '1',
            ])
            ->assertRedirect(route('popup-questions.index'));

        $popupQuestion = PopupQuestion::firstOrFail();

        $this->assertSame('How do I deposit?', $popupQuestion->question);
        $this->assertSame($this->admin->id, $popupQuestion->created_by);
        $this->assertTrue($popupQuestion->is_active);
        $this->assertSame('Yes', $popupQuestion->correct_answer);

        $this->actingAs($this->admin)
            ->put(route('popup-questions.update', $popupQuestion), [
                'question' => 'How do I add money?',
                'correct_answer' => 'No',
                'sort_order' => 1,
                'is_active' => '1',
            ])
            ->assertRedirect(route('popup-questions.index'));

        $this->assertSame('How do I add money?', $popupQuestion->refresh()->question);
        $this->assertSame('No', $popupQuestion->correct_answer);

        $this->actingAs($this->admin)->post(route('popup-questions.toggle', $popupQuestion))->assertRedirect(route('popup-questions.index'));
        $this->assertFalse($popupQuestion->refresh()->is_active);

        $this->actingAs($this->admin)->delete(route('popup-questions.destroy', $popupQuestion))->assertRedirect(route('popup-questions.index'));
        $this->assertModelMissing($popupQuestion);
    }

    public function test_a_non_numeric_id_is_a_404_not_a_database_error(): void
    {
        // Postgres refuses to compare a bigint column with 'abc', so without a
        // route constraint this reaches the database and comes back as a 500.
        $this->actingAs($this->admin)->get('/admin/popup-questions/abc/edit')->assertNotFound();
    }

    public function test_a_question_and_its_correct_answer_are_required(): void
    {
        $this->actingAs($this->admin)
            ->post(route('popup-questions.store'), [])
            ->assertSessionHasErrors(['question', 'correct_answer']);
    }

    public function test_the_correct_answer_must_be_yes_or_no(): void
    {
        $this->actingAs($this->admin)
            ->post(route('popup-questions.store'), ['question' => 'Q', 'correct_answer' => 'Maybe'])
            ->assertSessionHasErrors(['correct_answer']);

        $this->assertSame(0, PopupQuestion::count());
    }

    public function test_staff_without_the_permission_cannot_manage_questions(): void
    {
        $manager = User::factory()->manager()->create();

        $this->actingAs($manager)->get(route('popup-questions.index'))->assertForbidden();
        $this->actingAs($manager)->post(route('popup-questions.store'), ['question' => 'Q', 'correct_answer' => 'Yes'])->assertForbidden();
    }

    public function test_the_api_lists_only_visible_questions_in_order_without_a_token(): void
    {
        PopupQuestion::create(['question' => 'Second', 'correct_answer' => 'No', 'sort_order' => 2]);
        PopupQuestion::create(['question' => 'First', 'correct_answer' => 'Yes', 'sort_order' => 1]);
        PopupQuestion::create(['question' => 'Hidden', 'correct_answer' => 'Yes', 'sort_order' => 0, 'is_active' => false]);

        $this->getJson('/api/popup-questions')
            ->assertOk()
            ->assertJsonCount(3, 'data')
            ->assertJsonPath('data.0.question', 'First')
            ->assertJsonPath('data.0.answers', ['Yes', 'No'])
            ->assertJsonPath('data.0.correct_answer', 'Yes')
            ->assertJsonPath('data.0.is_fixed', false)
            ->assertJsonPath('data.1.question', 'Second')
            ->assertJsonPath('data.1.correct_answer', 'No')
            ->assertJsonPath('data.2.question', 'Are you ready for AI trading?')
            ->assertJsonStructure(['data' => [['id', 'question', 'answers', 'correct_answer', 'sort_order', 'is_fixed']]]);
    }

    public function test_the_fixed_closing_question_is_always_last_even_with_nothing_published(): void
    {
        $this->getJson('/api/popup-questions')
            ->assertOk()
            ->assertExactJson(['data' => [[
                'id' => null,
                'question' => 'Are you ready for AI trading?',
                'answers' => ['Yes', 'No'],
                'correct_answer' => 'Yes',
                'sort_order' => null,
                'is_fixed' => true,
            ]]]);

        // A high sort_order still lands before it.
        PopupQuestion::create(['question' => 'Late', 'correct_answer' => 'No', 'sort_order' => 999]);

        $this->getJson('/api/popup-questions')
            ->assertJsonCount(2, 'data')
            ->assertJsonPath('data.0.question', 'Late')
            ->assertJsonPath('data.1.is_fixed', true);

        // And it is shown, locked, in the panel without ever being a row.
        $this->actingAs($this->admin)
            ->get(route('popup-questions.index'))
            ->assertOk()
            ->assertSee('Are you ready for AI trading?')
            ->assertSee('Fixed · always last');

        $this->assertSame(1, PopupQuestion::count());
    }
}
