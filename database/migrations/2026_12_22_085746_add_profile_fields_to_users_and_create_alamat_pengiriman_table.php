
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Menambahkan informasi profil ke tabel users
        Schema::table('users', function (Blueprint $table) {
            $table->string('foto_profil')->nullable();
            $table->enum('jenis_kelamin', ['Laki-laki', 'Perempuan'])->nullable();
            $table->date('tanggal_lahir')->nullable();
        });

        // Membuat tabel alamat pengiriman
        Schema::create('alamat_pengiriman', function (Blueprint $table) {
            $table->bigIncrements('id_alamat');

            $table->unsignedBigInteger('id_user');

            $table->string('nama_penerima', 255);
            $table->string('no_hp', 20);
            $table->text('alamat_lengkap');
            $table->string('kota', 100);
            $table->string('provinsi', 100);
            $table->string('kode_pos', 10);

            $table->boolean('is_utama')->default(false);

            $table->timestamps();

            $table->foreign('id_user')
                ->references('id_user')
                ->on('users')
                ->onDelete('cascade');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('alamat_pengiriman');

        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn([
                'foto_profil',
                'jenis_kelamin',
                'tanggal_lahir',
            ]);
        });
    }
};
