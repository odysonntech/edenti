<?php

namespace App\Models;

use Exception;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class Wallet extends Model
{
    use HasFactory;

    protected $fillable = [
        'user_id',
        'balance',
        'earnings_balance',
    ];

    protected function casts(): array
    {
        return [
            'balance' => 'decimal:2',
            'earnings_balance' => 'decimal:2',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function transactions(): HasMany
    {
        return $this->hasMany(WalletTransaction::class)->latest();
    }

    /**
     * Depositar fondos en la billetera
     */
    public function credit(float $amount, string $type, string $description, ?string $referenceId = null, ?array $metadata = null): WalletTransaction
    {
        if ($amount <= 0) {
            throw new Exception('El monto a acreditar debe ser mayor a 0.');
        }

        return DB::transaction(function () use ($amount, $type, $description, $referenceId, $metadata) {
            // Bloqueo de fila para concurrencia
            $wallet = Wallet::where('id', $this->id)->lockForUpdate()->first();
            $wallet->balance += $amount;
            $wallet->save();

            $this->balance = $wallet->balance;

            return $wallet->transactions()->create([
                'user_id' => $wallet->user_id,
                'type' => $type,
                'amount' => $amount,
                'balance_after' => $wallet->balance,
                'status' => 'completed',
                'reference_id' => $referenceId,
                'description' => $description,
                'metadata' => $metadata,
            ]);
        });
    }

    /**
     * Debitar fondos de la billetera
     */
    public function debit(float $amount, string $type, string $description, ?string $referenceId = null, ?array $metadata = null): WalletTransaction
    {
        if ($amount <= 0) {
            throw new Exception('El monto a debitar debe ser mayor a 0.');
        }

        return DB::transaction(function () use ($amount, $type, $description, $referenceId, $metadata) {
            $wallet = Wallet::where('id', $this->id)->lockForUpdate()->first();

            if ($wallet->balance < $amount) {
                throw new Exception('Saldo insuficiente en la billetera.');
            }

            $wallet->balance -= $amount;
            $wallet->save();

            $this->balance = $wallet->balance;

            return $wallet->transactions()->create([
                'user_id' => $wallet->user_id,
                'type' => $type,
                'amount' => -$amount,
                'balance_after' => $wallet->balance,
                'status' => 'completed',
                'reference_id' => $referenceId,
                'description' => $description,
                'metadata' => $metadata,
            ]);
        });
    }

    /**
     * Acreditar ganancias de venta al creador (separado de los créditos)
     */
    public function creditEarnings(float $amount, string $type, string $description, ?string $referenceId = null, ?array $metadata = null): WalletTransaction
    {
        if ($amount <= 0) {
            throw new Exception('El monto a acreditar debe ser mayor a 0.');
        }

        return DB::transaction(function () use ($amount, $type, $description, $referenceId, $metadata) {
            $wallet = Wallet::where('id', $this->id)->lockForUpdate()->first();
            $wallet->earnings_balance = (float) ($wallet->earnings_balance ?? 0) + $amount;
            $wallet->save();

            $this->earnings_balance = $wallet->earnings_balance;

            return $wallet->transactions()->create([
                'user_id' => $wallet->user_id,
                'type' => $type,
                'amount' => $amount,
                'balance_after' => $wallet->earnings_balance,
                'status' => 'completed',
                'reference_id' => $referenceId,
                'description' => $description,
                'metadata' => array_merge($metadata ?? [], ['target' => 'earnings']),
            ]);
        });
    }

    /**
     * Debitar ganancias del creador (por ejemplo, al solicitar un retiro de dinero)
     */
    public function debitEarnings(float $amount, string $type, string $description, ?string $referenceId = null, ?array $metadata = null): WalletTransaction
    {
        if ($amount <= 0) {
            throw new Exception('El monto a retirar debe ser mayor a $0.00.');
        }

        return DB::transaction(function () use ($amount, $type, $description, $referenceId, $metadata) {
            $wallet = Wallet::where('id', $this->id)->lockForUpdate()->first();
            $currentEarnings = (float) ($wallet->earnings_balance ?? 0);

            if ($currentEarnings < $amount) {
                throw new Exception("Saldo de ganancias insuficiente (\${$currentEarnings}) para retirar \${$amount}.");
            }

            $wallet->earnings_balance = round($currentEarnings - $amount, 2);
            $wallet->save();

            $this->earnings_balance = $wallet->earnings_balance;

            return $wallet->transactions()->create([
                'user_id' => $wallet->user_id,
                'type' => $type,
                'amount' => -$amount,
                'balance_after' => $wallet->earnings_balance,
                'status' => 'completed',
                'reference_id' => $referenceId,
                'description' => $description,
                'metadata' => array_merge($metadata ?? [], ['target' => 'earnings']),
            ]);
        });
    }

    /**
     * Transferir saldo de Ganancias a Créditos para Compras
     */
    public function transferEarningsToCredits(float $amount): array
    {
        if ($amount <= 0) {
            throw new Exception('El monto a transferir debe ser mayor a $0.00.');
        }

        return DB::transaction(function () use ($amount) {
            $wallet = Wallet::where('id', $this->id)->lockForUpdate()->first();

            $currentEarnings = (float) ($wallet->earnings_balance ?? 0);
            if ($currentEarnings < $amount) {
                throw new Exception("No tienes suficientes ganancias disponibles (\${$currentEarnings}) para transferir \${$amount}.");
            }

            // Descontar de ganancias
            $wallet->earnings_balance = $currentEarnings - $amount;
            // Acreditar a créditos de compra
            $wallet->balance = (float) $wallet->balance + $amount;
            $wallet->save();

            $this->earnings_balance = $wallet->earnings_balance;
            $this->balance = $wallet->balance;

            $reference = 'CONV-'.strtoupper(Str::random(10));

            // Transacción de débito de ganancias
            $wallet->transactions()->create([
                'user_id' => $wallet->user_id,
                'type' => 'withdrawal',
                'amount' => -$amount,
                'balance_after' => $wallet->earnings_balance,
                'status' => 'completed',
                'reference_id' => $reference,
                'description' => "Transferencia de Ganancias a Créditos (-\${$amount})",
                'metadata' => ['target' => 'earnings', 'to' => 'credits'],
            ]);

            // Transacción de crédito al saldo de compras
            $wallet->transactions()->create([
                'user_id' => $wallet->user_id,
                'type' => 'deposit',
                'amount' => $amount,
                'balance_after' => $wallet->balance,
                'status' => 'completed',
                'reference_id' => $reference,
                'description' => "Recarga de Créditos desde Ganancias (+\${$amount})",
                'metadata' => ['target' => 'credits', 'from' => 'earnings'],
            ]);

            return [
                'amount' => $amount,
                'new_earnings' => $wallet->earnings_balance,
                'new_balance' => $wallet->balance,
            ];
        });
    }
}
