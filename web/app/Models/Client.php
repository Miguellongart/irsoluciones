<?php

namespace App\Models;

use App\Enums\RequestStatus;
use App\Enums\Segment;
use Database\Factories\ClientFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Cliente identificado por su teléfono (formato +549…).
 * Se crea solo con la primera solicitud y agrupa todas las siguientes.
 */
class Client extends Model
{
    /** @use HasFactory<ClientFactory> */
    use HasFactory;

    protected $fillable = ['name', 'phone', 'email', 'company_name', 'segment', 'notes'];

    protected function casts(): array
    {
        return ['segment' => Segment::class];
    }

    public function serviceRequests(): HasMany
    {
        return $this->hasMany(ServiceRequest::class)->latest();
    }

    /**
     * Busca el cliente por teléfono o lo crea, completando datos que falten.
     */
    public static function fromRequest(ServiceRequest $request): self
    {
        $client = static::firstOrNew(['phone' => $request->phone]);

        $client->name = $client->exists ? $client->name : $request->contact_name;
        $client->email ??= $request->email;
        $client->company_name ??= $request->company_name;

        if (! $client->exists || $request->segment !== Segment::Hogar) {
            $client->segment = $request->segment;
        }

        $client->save();

        return $client;
    }

    public function closedRevenue(): float
    {
        return (float) $this->serviceRequests()->where('status', RequestStatus::Cerrado)->sum('final_amount');
    }
}
