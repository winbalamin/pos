<?php

namespace App\Exceptions;

use App\Models\ProductBatch;
use App\Support\Quantity;
use DomainException;

class InsufficientStockException extends DomainException
{
    public static function forSale(ProductBatch $batch, string $requested): self
    {
        $product = $batch->product;
        $label = $product !== null
            ? trim($product->inventory_code.' '.$product->name)
            : 'batch #'.$batch->id;

        return new self(sprintf(
            'Insufficient stock for %s (batch %s): requested %s, available %s.',
            $label,
            $batch->displayName(),
            Quantity::format($requested),
            Quantity::format($batch->current_balance),
        ));
    }

    public static function forAdjustment(ProductBatch $batch, string $adjustment): self
    {
        return new self(sprintf(
            'Adjustment of %s would make the balance of batch %s negative (current balance %s).',
            Quantity::formatSigned($adjustment),
            $batch->displayName(),
            Quantity::format($batch->current_balance),
        ));
    }

    public static function forInvoiceEdit(ProductBatch $batch, string $requested, string $available): self
    {
        $product = $batch->product;
        $label = $product !== null
            ? trim($product->inventory_code.' '.$product->name)
            : 'batch #'.$batch->id;

        return new self(sprintf(
            'Insufficient stock for %s (batch %s): invoice quantity %s exceeds the available %s (current balance plus the quantity already on this invoice).',
            $label,
            $batch->displayName(),
            Quantity::format($requested),
            Quantity::format($available),
        ));
    }
}
