<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
class School extends Model {
    protected $guarded = ['id'];
    public function berlaku(): bool { return $this->aktif && $this->berakhir >= today()->toDateString(); }
}
