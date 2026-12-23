<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;

class School extends Model {
    protected $guarded = ['id'];

    public function berlaku(): bool {
        $hari = today()->toDateString();
        return $this->aktif && (!$this->mulai || $this->mulai <= $hari) && $this->berakhir >= $hari;
    }
}
