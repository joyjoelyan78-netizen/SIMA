<?php

namespace Tests\Feature;

use App\Models\AcademicYear;
use App\Models\ClassMembership;
use App\Models\Major;
use App\Models\Role;
use App\Models\SchoolClass;
use App\Models\Student;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AccessControlTest extends TestCase
{
    use RefreshDatabase;

    private function makeStudent(string $nis, ?User $user = null): Student
    {
        $user ??= User::factory()->role('siswa')->create(['username' => $nis]);

        return Student::create(['user_id' => $user->id, 'nis' => $nis, 'name' => 'Siswa '.$nis, 'gender' => 'L']);
    }

    public function test_guest_is_redirected_to_login(): void
    {
        $this->get('/dashboard')->assertRedirect('/login');
        $this->get('/master/guru')->assertRedirect('/login');
    }

    public function test_login_with_valid_credentials(): void
    {
        $u = User::factory()->role('admin')->create(['username' => 'admin1']);
        $this->post('/login', ['username' => 'admin1', 'password' => 'password'])->assertRedirect('/dashboard');
        $this->assertAuthenticatedAs($u);
    }

    public function test_login_with_wrong_password_fails(): void
    {
        User::factory()->role('admin')->create(['username' => 'admin1']);
        $this->post('/login', ['username' => 'admin1', 'password' => 'salah'])->assertSessionHasErrors('username');
        $this->assertGuest();
    }

    public function test_inactive_user_cannot_login(): void
    {
        User::factory()->role('admin')->create(['username' => 'nonaktif', 'is_active' => false]);
        $this->post('/login', ['username' => 'nonaktif', 'password' => 'password'])->assertSessionHasErrors('username');
        $this->assertGuest();
    }

    public function test_non_admin_cannot_open_master_data(): void
    {
        $this->actingAs(User::factory()->role('guru')->create())->get('/master/guru')->assertForbidden();
        $this->actingAs(User::factory()->role('siswa')->create())->get('/master/siswa')->assertForbidden();
    }

    public function test_student_cannot_view_other_students_grades_by_changing_url(): void
    {
        $a = $this->makeStudent('1001');
        $b = $this->makeStudent('1002');
        // siswa tidak punya route dengan {student}; route guru/wali/BK ditolak oleh middleware role
        $this->actingAs($a->user)->get('/nilai/siswa/'.$b->id)->assertForbidden();
        $this->actingAs($a->user)->get('/pelanggaran/siswa/'.$b->id)->assertForbidden();
    }

    public function test_teacher_without_class_relation_cannot_view_student(): void
    {
        $this->seedAcademicBasics();
        $student = $this->makeStudent('2001');
        $teacherUser = User::factory()->role('guru')->create();
        \App\Models\Teacher::create(['user_id' => $teacherUser->id, 'nip' => '1', 'name' => 'Guru', 'gender' => 'L']);
        $this->actingAs($teacherUser)->get('/nilai/siswa/'.$student->id)->assertForbidden();
    }

    public function test_only_bk_and_admin_can_open_counseling_create(): void
    {
        $this->actingAs(User::factory()->role('guru')->create())->get('/konseling')->assertForbidden();
        $this->actingAs(User::factory()->role('wali_kelas')->create())->get('/konseling/create')->assertForbidden();
        $this->actingAs(User::factory()->role('admin')->create())->get('/konseling')->assertOk();
    }

    public function test_student_cannot_open_reports(): void
    {
        $this->actingAs(User::factory()->role('siswa')->create())->get('/laporan')->assertForbidden();
    }

    private function seedAcademicBasics(): void
    {
        $ay = AcademicYear::create(['name' => '2026/2027', 'start_date' => '2026-07-13', 'end_date' => '2027-06-19', 'is_active' => true]);
        $major = Major::create(['code' => 'RPL', 'name' => 'RPL']);
        SchoolClass::create(['major_id' => $major->id, 'name' => 'X RPL 1', 'grade_level' => 10]);
    }
}
