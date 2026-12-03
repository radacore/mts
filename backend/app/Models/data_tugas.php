<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use App\Support\HtmlBersih;

class data_tugas extends Model
{
    protected $table ="data_tugas";
    // ✅ Tambah 'file_name' dan 'file_size' ke fillable
    public $fillable = ['penugasan_id','user_id','nilai','file','file_name','file_size','esay','tautan'];

    // Jawaban essay ditampilkan dengan v-html: bersihkan saat disimpan dan saat dibaca
    // (dibaca juga, supaya data lama yang sudah tersimpan ikut aman).
    public function setEsayAttribute($value)
    {
        $this->attributes['esay'] = HtmlBersih::bersihkan($value);
    }

    public function getEsayAttribute($value)
    {
        return HtmlBersih::bersihkan($value);
    }

    public function penugasan()
    {
    	return $this->belongsTo(penugasan::class,'penugasan_id','id');
    }
    public function User()
    {
    	return $this->belongsTo(User::class,'user_id','id');
    }
}
