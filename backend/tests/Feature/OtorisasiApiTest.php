<?php

namespace Tests\Feature;

use App\Models\data_tugas;
use App\Models\User;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use Laravel\Passport\Passport;
use Tests\TestCase;

/**
 * Regresi otorisasi API: role middleware, kepemilikan data, dan sanitasi essay.
 * Memakai sqlite in-memory seperti test unit lain, tidak butuh MySQL.
 */
class OtorisasiApiTest extends TestCase
{
    private const KONEKSI = 'otorisasi_test';

    private User $admin;
    private User $laboran;
    private User $guruA;
    private User $guruB;
    private User $siswa;

    protected function setUp(): void
    {
        parent::setUp();

        config([
            'database.default' => self::KONEKSI,
            'database.connections.' . self::KONEKSI => [
                'driver' => 'sqlite',
                'database' => ':memory:',
                'prefix' => '',
                'foreign_key_constraints' => false,
            ],
        ]);
        DB::purge(self::KONEKSI);

        $schema = Schema::connection(self::KONEKSI);
        $schema->create('users', function (Blueprint $t) {
            $t->id();
            $t->string('name');
            $t->string('username')->nullable();
            $t->string('email')->nullable();
            $t->string('password');
            $t->unsignedBigInteger('role_id');
            $t->rememberToken();
            $t->timestamps();
        });
        $schema->create('roles', function (Blueprint $t) {
            $t->id();
            $t->string('role');
            $t->timestamps();
        });
        $schema->create('kelas_siswas', function (Blueprint $t) {
            $t->id();
            $t->unsignedBigInteger('user_id');
            $t->unsignedBigInteger('kelas_id');
            $t->timestamps();
        });
        $schema->create('kelas', function (Blueprint $t) {
            $t->id();
            $t->string('kelas');
            $t->timestamps();
        });
        $schema->create('classrooms', function (Blueprint $t) {
            $t->id();
            $t->unsignedBigInteger('user_id');
            $t->unsignedBigInteger('kelas_id')->nullable();
            $t->unsignedBigInteger('katalog_id')->nullable();
            $t->timestamps();
        });
        $schema->create('penugasans', function (Blueprint $t) {
            $t->id();
            $t->unsignedBigInteger('classroom_id');
            $t->string('jt')->nullable();
            $t->text('soal')->nullable();
            $t->boolean('tipe_esay')->default(true);
            $t->boolean('tipe_upload')->default(true);
            $t->boolean('tipe_link')->default(true);
            $t->timestamps();
        });
        $schema->create('data_tugas', function (Blueprint $t) {
            $t->id();
            $t->unsignedBigInteger('penugasan_id');
            $t->unsignedBigInteger('user_id');
            $t->integer('nilai')->nullable();
            $t->string('file')->nullable();
            $t->string('file_name')->nullable();
            $t->integer('file_size')->nullable();
            $t->text('esay')->nullable();
            $t->string('tautan')->nullable();
            $t->timestamps();
        });
        $schema->create('pinjam_lains', function (Blueprint $t) {
            $t->id();
            $t->unsignedBigInteger('user_id');
            $t->date('tgl');
            $t->time('mulai');
            $t->time('selesai');
            $t->string('kegiatan');
            $t->string('status')->nullable();
            $t->text('alasan_penolakan')->nullable();
            $t->timestamps();
        });

        $this->admin = $this->buatUser('Admin', 1);
        $this->laboran = $this->buatUser('Laboran', 2);
        $this->guruA = $this->buatUser('Guru A', 3);
        $this->guruB = $this->buatUser('Guru B', 3);
        $this->siswa = $this->buatUser('Siswa', 4);
    }

    protected function tearDown(): void
    {
        DB::disconnect(self::KONEKSI);
        parent::tearDown();
    }

    private function buatUser(string $nama, int $role): User
    {
        $user = new User();
        $user->forceFill([
            'name' => $nama,
            'username' => strtolower(str_replace(' ', '', $nama)),
            'email' => strtolower(str_replace(' ', '', $nama)) . '@contoh.test',
            'password' => Hash::make('rahasia-awal'),
            'role_id' => $role,
        ])->save();

        return $user;
    }

    public function test_siswa_tidak_bisa_reset_password_admin(): void
    {
        Passport::actingAs($this->siswa);

        $this->postJson('/api/resetPasswordLaboran', ['id' => $this->admin->id])->assertStatus(403);

        $this->assertTrue(Hash::check('rahasia-awal', $this->admin->fresh()->password));
    }

    public function test_siswa_dan_guru_tidak_bisa_membuat_super_admin(): void
    {
        foreach ([$this->siswa, $this->guruA, $this->laboran] as $user) {
            Passport::actingAs($user);
            $this->postJson('/api/user/super', [
                'name' => 'Penyusup', 'username' => 'x', 'email' => 'x@x.test',
                'role_id' => 1, 'password' => 'x',
            ])->assertStatus(403);
        }

        $this->assertSame(0, User::where('username', 'x')->count());
    }

    public function test_endpoint_guru_tidak_bisa_menimpa_akun_admin(): void
    {
        Passport::actingAs($this->laboran);

        $this->postJson('/api/user/guru', [
            'id' => $this->admin->id,
            'name' => 'Diambil alih', 'username' => 'admin2', 'email' => 'a@a.test', 'password' => 'baru',
        ])->assertStatus(404);

        $admin = $this->admin->fresh();
        $this->assertSame(1, (int) $admin->role_id);
        $this->assertTrue(Hash::check('rahasia-awal', $admin->password));
    }

    public function test_daftar_user_tidak_mengirim_hash_password(): void
    {
        Passport::actingAs($this->laboran);

        $response = $this->getJson('/api/user/guru')->assertOk();

        $this->assertNotEmpty($response->json());
        foreach ($response->json() as $row) {
            $this->assertArrayNotHasKey('password', $row);
            $this->assertArrayNotHasKey('remember_token', $row);
        }
    }

    public function test_update_profile_mengabaikan_id_dari_request(): void
    {
        Passport::actingAs($this->siswa);

        $this->postJson('/api/profiles/update', [
            'id' => $this->admin->id,
            'name' => 'Nama Baru',
        ])->assertOk();

        $this->assertSame('Admin', $this->admin->fresh()->name);
        $this->assertSame('Nama Baru', $this->siswa->fresh()->name);
    }

    public function test_nilai_tugas_hanya_bisa_diisi_guru_pemilik_kelas(): void
    {
        $kelas = DB::table('classrooms')->insertGetId(['user_id' => $this->guruA->id]);
        $tugas = DB::table('penugasans')->insertGetId(['classroom_id' => $kelas, 'jt' => 'Tugas 1']);
        $jawaban = DB::table('data_tugas')->insertGetId([
            'penugasan_id' => $tugas, 'user_id' => $this->siswa->id,
        ]);

        Passport::actingAs($this->siswa);
        $this->putJson("/api/dataTugas/nilai/{$jawaban}/100")->assertStatus(403);

        Passport::actingAs($this->guruB);
        $this->putJson("/api/dataTugas/nilai/{$jawaban}/100")->assertStatus(403);

        Passport::actingAs($this->guruA);
        $this->putJson("/api/dataTugas/nilai/{$jawaban}/150")->assertStatus(422);
        $this->putJson("/api/dataTugas/nilai/{$jawaban}/85")->assertOk();

        $this->assertSame(85, (int) DB::table('data_tugas')->where('id', $jawaban)->value('nilai'));
    }

    public function test_guru_tidak_bisa_menimpa_atau_menghapus_peminjaman_guru_lain(): void
    {
        $milikA = DB::table('pinjam_lains')->insertGetId([
            'user_id' => $this->guruA->id, 'tgl' => '2026-12-10',
            'mulai' => '08:00', 'selesai' => '09:00', 'kegiatan' => 'Rapat', 'status' => 'diajukan',
        ]);

        Passport::actingAs($this->guruB);
        $this->postJson('/api/pinjamLain', [
            'id' => $milikA, 'tgl' => '2026-12-10', 'mulai' => '10:00', 'selesai' => '11:00', 'kegiatan' => 'Ambil alih',
        ])->assertStatus(403);
        $this->deleteJson("/api/pinjamLain/{$milikA}")->assertStatus(403);
        $this->getJson("/api/pinjamLain/{$milikA}")->assertStatus(403);

        $row = DB::table('pinjam_lains')->find($milikA);
        $this->assertSame('Rapat', $row->kegiatan);
        $this->assertSame((int) $this->guruA->id, (int) $row->user_id);
    }

    public function test_peminjaman_yang_sudah_disetujui_tidak_bisa_diubah_pemiliknya(): void
    {
        $disetujui = DB::table('pinjam_lains')->insertGetId([
            'user_id' => $this->guruA->id, 'tgl' => '2026-12-11',
            'mulai' => '08:00', 'selesai' => '09:00', 'kegiatan' => 'Praktikum', 'status' => 'disetujui',
        ]);

        Passport::actingAs($this->guruA);
        $this->postJson('/api/pinjamLain', [
            'id' => $disetujui, 'tgl' => '2026-12-11', 'mulai' => '13:00', 'selesai' => '14:00', 'kegiatan' => 'Ubah',
        ])->assertStatus(422);

        $this->assertSame('disetujui', DB::table('pinjam_lains')->where('id', $disetujui)->value('status'));
    }

    public function test_siswa_tidak_bisa_mengakses_endpoint_peminjaman(): void
    {
        Passport::actingAs($this->siswa);

        $this->getJson('/api/pinjamLain')->assertStatus(403);
        $this->getJson('/api/classroom')->assertStatus(403);
    }

    public function test_jawaban_essay_dibersihkan_dari_script(): void
    {
        $tugas = data_tugas::create([
            'penugasan_id' => 1,
            'user_id' => $this->siswa->id,
            'esay' => '<b>jawaban</b><img src=x onerror="alert(1)"><script>alert(2)</script><a href="javascript:alert(3)">x</a>',
        ]);

        $esay = $tugas->fresh()->esay;
        $this->assertStringContainsString('<b>jawaban</b>', $esay);
        $this->assertStringNotContainsString('onerror', $esay);
        $this->assertStringNotContainsString('<script', $esay);
        $this->assertStringNotContainsString('javascript:', $esay);

        // Data lama yang tersimpan mentah tetap dibersihkan saat dibaca.
        $lama = DB::table('data_tugas')->insertGetId([
            'penugasan_id' => 1, 'user_id' => $this->siswa->id, 'esay' => '<img src=x onerror=alert(1)>ok',
        ]);
        $this->assertStringNotContainsString('onerror', data_tugas::find($lama)->esay);
    }
}
