<?php

namespace Tests\Feature;

use App\Models\Complaint;
use App\Models\User;
use App\Notifications\ComplaintNotification;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

/**
 * TC01-TC15 are the test cases from the SDD; TC16 onwards cover the rest of
 * the SRS and proposal. They run on an in-memory database (see phpunit.xml).
 */
class PortalTest extends TestCase
{
    use RefreshDatabase;

    private function user(string $role = 'student', array $extra = []): User
    {
        return User::factory()->create(['role' => $role] + $extra);
    }

    private function form(array $extra = []): array
    {
        return $extra + [
            'title' => 'Projector not working',
            'category' => 'infrastructure',
            'description' => 'The projector in room 12 has not worked for a week.',
            'priority' => 'medium',
        ];
    }

    private function complaint(?User $owner = null, array $extra = []): Complaint
    {
        return Complaint::create($this->form($extra) + [
            'complaint_code' => Complaint::generateComplaintCode(),
            'user_id' => $owner?->id,
            'is_anonymous' => $owner === null,
            'status' => 'pending',
        ]);
    }

    public function test_tc01_valid_complaint_is_saved_with_success_message(): void
    {
        $this->actingAs($this->user())->post('/complaints', $this->form())
            ->assertRedirect()->assertSessionHas('status');
        $this->assertSame('pending', Complaint::sole()->status);
    }

    public function test_tc02_empty_required_fields_are_rejected(): void
    {
        $this->actingAs($this->user())->post('/complaints', [])
            ->assertSessionHasErrors(['title', 'category', 'description', 'priority']);
        $this->assertDatabaseCount('complaints', 0);
    }

    public function test_tc03_five_character_description_is_rejected(): void
    {
        $this->actingAs($this->user())->post('/complaints', $this->form(['description' => 'Short']))
            ->assertSessionHasErrors('description');
    }

    public function test_tc04_stored_record_matches_the_form(): void
    {
        $student = $this->user();
        $this->actingAs($student)->post('/complaints', $this->form(['department' => 'Library']));
        $this->assertDatabaseHas('complaints', $this->form([
            'department' => 'Library', 'user_id' => $student->id, 'status' => 'pending',
        ]));
        $this->assertMatchesRegularExpression('/^CMP-\d{4}-[A-Z0-9]{6}$/', Complaint::sole()->complaint_code);
    }

    public function test_tc05_admin_list_shows_student_category_and_status(): void
    {
        $this->complaint($this->user('student', ['name' => 'Demo Student']));
        $this->actingAs($this->user('admin'))->get('/admin/complaints')
            ->assertOk()->assertSee('Demo Student')->assertSee('Infrastructure')->assertSee('Pending');
    }

    public function test_tc06_status_change_to_in_progress_reaches_the_student(): void
    {
        $student = $this->user();
        $c = $this->complaint($student);
        $this->actingAs($this->user('admin'))->patch("/admin/complaints/{$c->id}/status", ['status' => 'in_progress', 'admin_remarks' => 'Technician booked']);
        $this->actingAs($student)->get("/complaints/{$c->id}")->assertSee('In Progress')->assertSee('Technician booked');
    }

    public function test_tc07_resolving_records_the_time_and_reopening_clears_it(): void
    {
        $c = $this->complaint($this->user());
        $this->actingAs($this->user('admin'))->patch("/admin/complaints/{$c->id}/status", ['status' => 'resolved']);
        $this->assertNotNull($c->fresh()->resolved_at);
        $this->assertSame('bg-success', $c->fresh()->statusBadgeClass());
        $this->patch("/admin/complaints/{$c->id}/status", ['status' => 'in_progress']);
        $this->assertNull($c->fresh()->resolved_at);
    }

    public function test_tc08_student_list_and_public_tracking_show_the_status(): void
    {
        $student = $this->user();
        $c = $this->complaint($student);
        $this->actingAs($student)->get('/complaints')->assertSee($c->complaint_code)->assertSee('Pending');
        $this->get("/track?code={$c->complaint_code}")->assertSee($c->title)->assertSee('Pending');
        $this->get('/track?code=CMP-0000-XXXXXX')->assertSee('No complaint found');
    }

    public function test_tc09_duplicate_complaints_are_both_stored_with_different_ids(): void
    {
        $this->actingAs($this->user());
        $this->post('/complaints', $this->form());
        $this->post('/complaints', $this->form());
        $this->assertCount(2, Complaint::pluck('complaint_code')->unique());
    }

    public function test_tc10_sql_injection_text_is_stored_as_plain_text(): void
    {
        $this->actingAs($this->user())->post('/complaints', $this->form(['title' => "' OR 1=1 --"]));
        $this->assertSame("' OR 1=1 --", Complaint::sole()->title);
        $this->post('/logout');
        $this->post('/login', ['login' => "' OR 1=1 --", 'password' => 'x'])->assertSessionHasErrors('login');
        $this->assertGuest();
    }

    public function test_tc11_tc12_tc13_description_length_limits(): void
    {
        $this->actingAs($this->user());
        foreach ([19 => false, 20 => true, 2000 => true, 2001 => false] as $length => $accepted) {
            $before = Complaint::count();
            $this->post('/complaints', $this->form(['description' => str_repeat('a', $length)]));
            $this->assertSame($accepted, Complaint::count() > $before, "Length $length");
        }
    }

    public function test_tc14_invalid_category_is_rejected(): void
    {
        $this->actingAs($this->user())->post('/complaints', $this->form(['category' => 'Hacked']))
            ->assertSessionHasErrors('category');
    }

    public function test_tc15_script_in_the_title_is_escaped(): void
    {
        $student = $this->user();
        $c = $this->complaint($student, ['title' => "<script>alert('xss')</script>"]);
        $this->actingAs($student)->get("/complaints/{$c->id}")
            ->assertDontSee("<script>alert('xss')</script>", false)->assertSee("<script>alert('xss')</script>");
    }

    public function test_tc16_student_can_register_but_not_twice(): void
    {
        $data = ['name' => 'Demo', 'roll_number' => 'D-1', 'department' => 'Physics', 'email' => 'demo@example.test',
            'password' => 'password1', 'password_confirmation' => 'password1', 'role' => 'admin'];
        $this->post('/register', $data)->assertRedirect('/complaints');
        $this->assertSame('student', User::sole()->role, 'Role must not come from the form');
        $this->post('/logout');
        $this->post('/register', $data)->assertSessionHasErrors(['email', 'roll_number']);
    }

    public function test_tc17_login_with_email_or_roll_number(): void
    {
        $student = $this->user('student', ['roll_number' => 'D-1']);
        foreach ([$student->email, 'D-1'] as $login) {
            $this->post('/login', ['login' => $login, 'password' => 'password'])->assertRedirect('/complaints');
            $this->post('/logout');
        }
        $this->post('/login', ['login' => 'D-1', 'password' => 'wrong'])->assertSessionHasErrors('login');
        $this->post('/login', ['login' => $this->user('admin')->email, 'password' => 'password'])->assertRedirect('/admin/dashboard');
    }

    public function test_tc18_anonymous_complaint_hides_identity_and_shows_tracking_id(): void
    {
        $response = $this->actingAs($this->user())->post('/complaints', $this->form(['is_anonymous' => '1']));
        $c = Complaint::sole();
        $this->assertNull($c->user_id);
        $this->assertNull($c->statusLogs()->sole()->changed_by);
        $response->assertRedirect("/track?code={$c->complaint_code}");
        $this->followRedirects($response)->assertOk()->assertSee($c->complaint_code);
    }

    public function test_tc19_only_anonymous_replies_appear_on_public_tracking(): void
    {
        $anonymous = $this->complaint(null, ['admin_remarks' => 'Reply A']);
        $named = $this->complaint($this->user(), ['admin_remarks' => 'Reply B']);
        $this->get("/track?code={$anonymous->complaint_code}")->assertSee('Reply A');
        $this->get("/track?code={$named->complaint_code}")->assertDontSee('Reply B');
    }

    public function test_tc20_notifications_go_to_the_right_people(): void
    {
        Notification::fake();
        $admin = $this->user('admin');
        $student = $this->user();
        $other = $this->user();
        $this->actingAs($student)->post('/complaints', $this->form());
        Notification::assertSentTo($admin, ComplaintNotification::class);
        $this->actingAs($admin)->patch('/admin/complaints/' . Complaint::sole()->id . '/status', ['status' => 'in_progress']);
        Notification::assertSentTo($student, ComplaintNotification::class, fn ($n, $channels) => $channels === ['database', 'mail']);
        Notification::assertNotSentTo($other, ComplaintNotification::class);
    }

    public function test_tc21_roles_are_enforced(): void
    {
        $c = $this->complaint($this->user());
        $this->get('/admin/complaints')->assertRedirect('/login');
        $this->actingAs($this->user());
        foreach (['dashboard', 'complaints', 'reports', 'reports/export', 'staff'] as $page) {
            $this->get("/admin/$page")->assertForbidden();
        }
        $this->get("/complaints/{$c->id}")->assertForbidden();
        $this->actingAs($this->user('officer'));
        $this->get('/admin/complaints')->assertOk();
        $this->get('/admin/staff')->assertForbidden();
        $this->delete("/admin/complaints/{$c->id}")->assertForbidden();
    }

    public function test_tc22_department_head_only_reaches_own_department(): void
    {
        $own = $this->complaint($this->user(), ['department' => 'Physics', 'title' => 'Own one']);
        $foreign = $this->complaint($this->user(), ['department' => 'Library', 'title' => 'Foreign one']);
        $this->actingAs($this->user('department_head', ['department' => 'Physics']));
        $this->get('/admin/complaints')->assertSee('Own one')->assertDontSee('Foreign one');
        $this->get("/admin/complaints/{$own->id}")->assertOk();
        $this->get("/admin/complaints/{$foreign->id}")->assertForbidden();
        $this->patch("/admin/complaints/{$foreign->id}/status", ['status' => 'resolved'])->assertForbidden();
    }

    public function test_tc23_attachments_are_checked_and_private(): void
    {
        Storage::fake('local');
        $student = $this->user();
        $this->actingAs($student);
        $send = fn ($file) => $this->post('/complaints', $this->form(['attachment' => $file]));
        $send(UploadedFile::fake()->create('notes.txt', 1, 'text/plain'))->assertSessionHasErrors('attachment');
        $send(UploadedFile::fake()->create('big.pdf', 5121, 'application/pdf'))->assertSessionHasErrors('attachment');
        $send(UploadedFile::fake()->create('proof.pdf', 5120, 'application/pdf'))->assertSessionHasNoErrors();
        $url = '/complaints/' . Complaint::sole()->id . '/attachment';
        $this->get($url)->assertOk();
        $this->actingAs($this->user())->get($url)->assertForbidden();
        $this->post('/logout');
        $this->get($url)->assertRedirect('/login');
    }

    public function test_tc24_report_and_csv(): void
    {
        $this->travelTo(now()->subHours(6), fn () => $this->complaint($this->user(), ['title' => '=1+1', 'department' => 'Library']));
        Complaint::sole()->update(['status' => 'resolved', 'resolved_at' => now()]);
        $this->actingAs($this->user('admin'));
        $this->get('/admin/reports')->assertOk()->assertSee('6 hrs')->assertSee('Library');
        $csv = $this->get('/admin/reports/export')->assertOk()->streamedContent();
        $this->assertStringContainsString(Complaint::sole()->complaint_code, $csv);
        $this->assertStringContainsString("'=1+1", $csv);
        $this->get('/admin/reports?department=Physics')->assertOk()->assertDontSee('6 hrs');
    }

    public function test_tc25_password_reset(): void
    {
        Notification::fake();
        $student = $this->user('student', ['roll_number' => 'D-1']);
        $this->post('/forgot-password', ['email' => $student->email])->assertSessionHas('status');
        $token = null;
        Notification::assertSentTo($student, ResetPassword::class, function ($n) use (&$token) {
            return (bool) $token = $n->token;
        });
        $data = ['email' => $student->email, 'password' => 'newpassword', 'password_confirmation' => 'newpassword'];
        $this->post('/reset-password', $data + ['token' => 'wrong'])->assertSessionHasErrors('email');
        $this->post('/reset-password', $data + ['token' => $token])->assertRedirect('/login');
        $this->post('/login', ['login' => 'D-1', 'password' => 'newpassword'])->assertRedirect('/complaints');
    }

    public function test_tc26_assign_to_staff_or_department_but_not_to_a_student(): void
    {
        $student = $this->user();
        $officer = $this->user('officer');
        $c = $this->complaint($student);
        $this->actingAs($this->user('admin'));
        $this->patch("/admin/complaints/{$c->id}/assign", ['assigned_to' => $student->id])->assertSessionHasErrors('assigned_to');
        $this->patch("/admin/complaints/{$c->id}/assign", ['assigned_to' => $officer->id, 'department' => 'Library'])->assertSessionHasNoErrors();
        $this->assertDatabaseHas('complaints', ['id' => $c->id, 'assigned_to' => $officer->id, 'department' => 'Library']);
    }

    public function test_tc27_admin_filters(): void
    {
        $this->complaint($this->user(), ['title' => 'Alpha', 'category' => 'fees', 'department' => 'Library']);
        $this->complaint($this->user(), ['title' => 'Beta', 'category' => 'hostel']);
        $this->actingAs($this->user('admin'));
        foreach (['category=fees', 'department=Library', 'search=Alph'] as $filter) {
            $this->get("/admin/complaints?$filter")->assertSee('Alpha')->assertDontSee('Beta');
        }
        $this->get('/admin/complaints?status=resolved')->assertDontSee('Alpha');
        $this->get('/admin/complaints?from=' . now()->addDay()->toDateString())->assertDontSee('Alpha');
    }

    public function test_tc28_admin_can_delete_an_invalid_complaint(): void
    {
        $c = $this->complaint($this->user());
        $this->actingAs($this->user('admin'))->delete("/admin/complaints/{$c->id}")->assertRedirect('/admin/complaints');
        $this->assertDatabaseCount('complaints', 0);
    }

    public function test_tc29_student_can_edit_only_while_pending(): void
    {
        $student = $this->user();
        $c = $this->complaint($student);
        $this->actingAs($student)->put("/complaints/{$c->id}", $this->form(['title' => 'Edited']))->assertSessionHasNoErrors();
        $this->assertSame('Edited', $c->fresh()->title);
        $c->update(['status' => 'in_progress']);
        $this->put("/complaints/{$c->id}", $this->form(['title' => 'Too late']))->assertForbidden();
    }

    public function test_tc30_rejection_needs_a_reason(): void
    {
        $c = $this->complaint($this->user());
        $this->actingAs($this->user('admin'));
        $this->patch("/admin/complaints/{$c->id}/status", ['status' => 'rejected'])->assertSessionHasErrors('rejection_reason');
        $this->patch("/admin/complaints/{$c->id}/status", ['status' => 'rejected', 'rejection_reason' => 'Duplicate'])->assertSessionHasNoErrors();
        $this->assertSame('rejected', $c->fresh()->status);
    }
}
